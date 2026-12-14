<?php

namespace App\Services;

use App\Models\Sale;
use App\Models\SaleWorkLog;
use App\Models\SaleWorkOrder;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;

class SaleWorkOrderService
{
    public function ensureOrder(Sale $sale): SaleWorkOrder
    {
        return SaleWorkOrder::firstOrCreate(
            ['sale_id' => $sale->id],
            ['current_stage' => SaleWorkOrder::STAGE_PENDING]
        );
    }

    public function assignCutter(Sale $sale, int $cutterId): SaleWorkOrder
    {
        return $this->assignStage($sale, SaleWorkOrder::STAGE_CUTTER, $cutterId);
    }

    public function assignStage(Sale $sale, string $stage, int $userId): SaleWorkOrder
    {
        if (!in_array($stage, [
            SaleWorkOrder::STAGE_CUTTER,
            SaleWorkOrder::STAGE_STITCHER,
            SaleWorkOrder::STAGE_CHECKER,
        ], true)) {
            abort(422, 'Unknown work stage.');
        }

        $assignee = User::findOrFail($userId);
        if (!$assignee->canPerformStage($stage)) {
            abort(422, 'Selected user cannot perform this stage.');
        }

        $order = $this->ensureOrder($sale);
        $returnedStages = [
            SaleWorkOrder::STAGE_CUTTER_RETURNED,
            SaleWorkOrder::STAGE_STITCHER_RETURNED,
            SaleWorkOrder::STAGE_CHECKER_RETURNED,
        ];
        $allowedFrom = match ($stage) {
            SaleWorkOrder::STAGE_CUTTER => array_merge([
                SaleWorkOrder::STAGE_PENDING,
                SaleWorkOrder::STAGE_CUTTER,
            ], $returnedStages),
            SaleWorkOrder::STAGE_STITCHER => array_merge([
                SaleWorkOrder::STAGE_CUTTER,
                SaleWorkOrder::STAGE_STITCHER,
            ], $returnedStages),
            SaleWorkOrder::STAGE_CHECKER => array_merge([
                SaleWorkOrder::STAGE_STITCHER,
                SaleWorkOrder::STAGE_CHECKER,
            ], $returnedStages),
        };

        if (!in_array($order->current_stage, $allowedFrom, true)) {
            abort(422, 'This job cannot be assigned to that stage right now.');
        }

        return DB::transaction(function () use ($order, $stage, $userId) {
            if (in_array($order->current_stage, [
                SaleWorkOrder::STAGE_CUTTER,
                SaleWorkOrder::STAGE_STITCHER,
                SaleWorkOrder::STAGE_CHECKER,
            ], true) && $order->current_stage !== $stage) {
                $this->cancelOpenAssignments($order, $order->current_stage, 'Reassigned by admin');
            }

            $column = match ($stage) {
                SaleWorkOrder::STAGE_CUTTER => 'cutter_id',
                SaleWorkOrder::STAGE_STITCHER => 'stitcher_id',
                SaleWorkOrder::STAGE_CHECKER => 'checker_id',
            };
            $sameStage = $order->current_stage === $stage;

            $order->update([
                $column => $userId,
                'current_stage' => $stage,
            ]);

            $this->openAssignment($order, $stage, $userId, !$sameStage);

            return $order->fresh(['cutter', 'stitcher', 'checker', 'logs.user']);
        });
    }

    public function completeStage(
        SaleWorkOrder $order,
        User $user,
        float $price,
        array $imageFiles = [],
        ?string $notes = null,
        ?int $nextUserId = null
    ): SaleWorkOrder {
        return DB::transaction(function () use ($order, $user, $price, $imageFiles, $notes, $nextUserId) {
            $stage = $user->workerStage($order);
            if (!$stage || $order->current_stage !== $stage) {
                abort(403, 'This job is not assigned to your current stage.');
            }

            $assignedUserId = match ($stage) {
                SaleWorkOrder::STAGE_CUTTER => $order->cutter_id,
                SaleWorkOrder::STAGE_STITCHER => $order->stitcher_id,
                SaleWorkOrder::STAGE_CHECKER => $order->checker_id,
                default => null,
            };

            if ((int) $assignedUserId !== (int) $user->id) {
                abort(403, 'This job is not assigned to you.');
            }

            $images = $this->storeImages($imageFiles);

            $log = SaleWorkLog::where('work_order_id', $order->id)
                ->where('stage', $stage)
                ->where('user_id', $user->id)
                ->where('status', 'assigned')
                ->latest('id')
                ->first();

            if (!$log) {
                $log = SaleWorkLog::create([
                    'sale_id' => $order->sale_id,
                    'work_order_id' => $order->id,
                    'stage' => $stage,
                    'user_id' => $user->id,
                    'status' => 'assigned',
                ]);
            }

            $log->update([
                'price' => $price,
                'images' => json_encode($images),
                'notes' => $notes,
                'status' => 'completed',
                'completed_at' => now(),
            ]);

            if ($stage === SaleWorkOrder::STAGE_CUTTER) {
                if (!$nextUserId) {
                    abort(422, 'Please select a stitcher.');
                }
                $nextUser = User::findOrFail($nextUserId);
                if (!$nextUser->canPerformStage(SaleWorkOrder::STAGE_STITCHER)) {
                    abort(422, 'Selected user cannot perform stitching.');
                }
                $order->update([
                    'stitcher_id' => $nextUserId,
                    'current_stage' => SaleWorkOrder::STAGE_STITCHER,
                ]);
                // Close any old open stitcher assignment, then open a fresh one
                SaleWorkLog::where('work_order_id', $order->id)
                    ->where('stage', SaleWorkOrder::STAGE_STITCHER)
                    ->where('status', 'assigned')
                    ->update(['status' => 'cancelled']);

                SaleWorkLog::create([
                    'sale_id' => $order->sale_id,
                    'work_order_id' => $order->id,
                    'stage' => SaleWorkOrder::STAGE_STITCHER,
                    'user_id' => $nextUserId,
                    'status' => 'assigned',
                ]);
            } elseif ($stage === SaleWorkOrder::STAGE_STITCHER) {
                if (!$nextUserId) {
                    abort(422, 'Please select a checker.');
                }
                $nextUser = User::findOrFail($nextUserId);
                if (!$nextUser->canPerformStage(SaleWorkOrder::STAGE_CHECKER)) {
                    abort(422, 'Selected user cannot perform checking.');
                }
                $order->update([
                    'checker_id' => $nextUserId,
                    'current_stage' => SaleWorkOrder::STAGE_CHECKER,
                ]);
                SaleWorkLog::create([
                    'sale_id' => $order->sale_id,
                    'work_order_id' => $order->id,
                    'stage' => SaleWorkOrder::STAGE_CHECKER,
                    'user_id' => $nextUserId,
                    'status' => 'assigned',
                ]);
            } else {
                $order->update([
                    'current_stage' => SaleWorkOrder::STAGE_COMPLETED,
                ]);
            }

            return $order->fresh(['cutter', 'stitcher', 'checker', 'logs.user']);
        });
    }

    /**
     * Stitcher returns job to cutter with photos + comments.
     * Cutter completed price(s) are reset to 0.
     */
    public function returnToCutter(
        SaleWorkOrder $order,
        User $user,
        array $imageFiles = [],
        ?string $notes = null
    ): SaleWorkOrder {
        return DB::transaction(function () use ($order, $user, $imageFiles, $notes) {
            if ($user->workerStage($order) !== SaleWorkOrder::STAGE_STITCHER) {
                abort(403, 'Only stitcher can return jobs.');
            }
            if ($order->current_stage !== SaleWorkOrder::STAGE_STITCHER) {
                abort(403, 'This job is not with stitcher.');
            }
            if ((int) $order->stitcher_id !== (int) $user->id) {
                abort(403, 'This job is not assigned to you.');
            }
            if (!$order->cutter_id) {
                abort(422, 'No cutter assigned on this job.');
            }
            if (trim((string) $notes) === '') {
                abort(422, 'Please add a comment for return.');
            }
            if (empty($imageFiles)) {
                abort(422, 'Please upload at least one photo for return.');
            }

            $images = $this->storeImages($imageFiles);

            // Mark current stitcher assignment as returned
            $assigned = SaleWorkLog::where('work_order_id', $order->id)
                ->where('stage', SaleWorkOrder::STAGE_STITCHER)
                ->where('user_id', $user->id)
                ->where('status', 'assigned')
                ->latest('id')
                ->first();

            if ($assigned) {
                $assigned->update([
                    'status' => 'returned',
                    'price' => 0,
                    'images' => json_encode($images),
                    'notes' => $notes,
                    'completed_at' => now(),
                ]);
            } else {
                SaleWorkLog::create([
                    'sale_id' => $order->sale_id,
                    'work_order_id' => $order->id,
                    'stage' => SaleWorkOrder::STAGE_STITCHER,
                    'user_id' => $user->id,
                    'price' => 0,
                    'images' => json_encode($images),
                    'notes' => $notes,
                    'status' => 'returned',
                    'completed_at' => now(),
                ]);
            }

            // Reset all completed cutter prices to 0
            SaleWorkLog::where('work_order_id', $order->id)
                ->where('stage', SaleWorkOrder::STAGE_CUTTER)
                ->where('status', 'completed')
                ->update(['price' => 0]);

            // Send back to cutter with a fresh assignment
            SaleWorkLog::where('work_order_id', $order->id)
                ->where('stage', SaleWorkOrder::STAGE_CUTTER)
                ->where('status', 'assigned')
                ->update(['status' => 'cancelled']);

            $order->update([
                'current_stage' => SaleWorkOrder::STAGE_CUTTER,
            ]);

            SaleWorkLog::create([
                'sale_id' => $order->sale_id,
                'work_order_id' => $order->id,
                'stage' => SaleWorkOrder::STAGE_CUTTER,
                'user_id' => $order->cutter_id,
                'status' => 'assigned',
            ]);

            return $order->fresh(['cutter', 'stitcher', 'checker', 'logs.user']);
        });
    }

    public function returnToAdmin(SaleWorkOrder $order, User $user, string $notes): SaleWorkOrder
    {
        return DB::transaction(function () use ($order, $user, $notes) {
            $stage = $user->workerStage($order);
            if (!in_array($stage, [
                SaleWorkOrder::STAGE_CUTTER,
                SaleWorkOrder::STAGE_STITCHER,
                SaleWorkOrder::STAGE_CHECKER,
            ], true)) {
                abort(403, 'Only the assigned worker can return this job to admin.');
            }
            if ($order->current_stage !== $stage) {
                abort(403, 'This job is not at your stage.');
            }

            $assignedUserId = match ($stage) {
                SaleWorkOrder::STAGE_CUTTER => $order->cutter_id,
                SaleWorkOrder::STAGE_STITCHER => $order->stitcher_id,
                SaleWorkOrder::STAGE_CHECKER => $order->checker_id,
            };
            if ((int) $assignedUserId !== (int) $user->id) {
                abort(403, 'This job is not assigned to you.');
            }
            if (trim($notes) === '') {
                abort(422, 'Please add a comment for return.');
            }

            $this->markReturned($order, $stage, (int) $user->id, $notes);
            $order->update([
                'current_stage' => match ($stage) {
                    SaleWorkOrder::STAGE_CUTTER => SaleWorkOrder::STAGE_CUTTER_RETURNED,
                    SaleWorkOrder::STAGE_STITCHER => SaleWorkOrder::STAGE_STITCHER_RETURNED,
                    SaleWorkOrder::STAGE_CHECKER => SaleWorkOrder::STAGE_CHECKER_RETURNED,
                },
            ]);

            return $order->fresh(['cutter', 'stitcher', 'checker', 'logs.user']);
        });
    }

    /**
     * Admin sends an active job backward and leaves it ready to assign again.
     */
    public function adminReturn(Sale $sale, string $notes): SaleWorkOrder
    {
        $notes = trim($notes);
        if ($notes === '') {
            abort(422, 'Please add a comment for return.');
        }

        $order = $sale->workOrder;
        if (!$order) {
            abort(422, 'This sale has no work to return.');
        }

        return DB::transaction(function () use ($order, $notes) {
            if ($order->current_stage === SaleWorkOrder::STAGE_CUTTER) {
                if (!$order->cutter_id) {
                    abort(422, 'No cutter is assigned on this job.');
                }
                $this->markReturned($order, SaleWorkOrder::STAGE_CUTTER, (int) $order->cutter_id, $notes);
                $order->update(['current_stage' => SaleWorkOrder::STAGE_CUTTER_RETURNED]);
            } elseif ($order->current_stage === SaleWorkOrder::STAGE_STITCHER) {
                if (!$order->cutter_id) {
                    abort(422, 'No cutter is assigned on this job.');
                }
                if ($order->stitcher_id) {
                    $this->markReturned($order, SaleWorkOrder::STAGE_STITCHER, (int) $order->stitcher_id, $notes);
                }
                $order->update(['current_stage' => SaleWorkOrder::STAGE_CUTTER]);
                $this->openAssignment($order, SaleWorkOrder::STAGE_CUTTER, (int) $order->cutter_id, true);
            } elseif ($order->current_stage === SaleWorkOrder::STAGE_CHECKER) {
                if (!$order->stitcher_id) {
                    abort(422, 'No stitcher is assigned on this job.');
                }
                if ($order->checker_id) {
                    $this->markReturned($order, SaleWorkOrder::STAGE_CHECKER, (int) $order->checker_id, $notes);
                }
                $order->update(['current_stage' => SaleWorkOrder::STAGE_STITCHER]);
                $this->openAssignment($order, SaleWorkOrder::STAGE_STITCHER, (int) $order->stitcher_id, true);
            } else {
                abort(422, 'This job cannot be returned from its current stage.');
            }

            return $order->fresh(['cutter', 'stitcher', 'checker', 'logs.user']);
        });
    }

    protected function markReturned(SaleWorkOrder $order, string $stage, int $userId, string $notes): void
    {
        $assigned = SaleWorkLog::where('work_order_id', $order->id)
            ->where('stage', $stage)
            ->where('user_id', $userId)
            ->where('status', 'assigned')
            ->latest('id')
            ->first();

        if ($assigned) {
            $assigned->update([
                'status' => 'returned',
                'notes' => $notes,
                'completed_at' => now(),
            ]);
            return;
        }

        SaleWorkLog::create([
            'sale_id' => $order->sale_id,
            'work_order_id' => $order->id,
            'stage' => $stage,
            'user_id' => $userId,
            'status' => 'returned',
            'notes' => $notes,
            'completed_at' => now(),
        ]);
    }

    protected function cancelOpenAssignments(SaleWorkOrder $order, string $stage, ?string $notes = null): void
    {
        SaleWorkLog::where('work_order_id', $order->id)
            ->where('stage', $stage)
            ->where('status', 'assigned')
            ->update([
                'status' => 'cancelled',
                'notes' => $notes,
                'completed_at' => now(),
            ]);
    }

    protected function openAssignment(SaleWorkOrder $order, string $stage, int $userId, bool $fresh = false): void
    {
        if ($fresh) {
            SaleWorkLog::where('work_order_id', $order->id)
                ->where('stage', $stage)
                ->where('status', 'assigned')
                ->update(['status' => 'cancelled']);

            SaleWorkLog::create([
                'sale_id' => $order->sale_id,
                'work_order_id' => $order->id,
                'stage' => $stage,
                'user_id' => $userId,
                'status' => 'assigned',
            ]);
            return;
        }

        $existing = SaleWorkLog::where('work_order_id', $order->id)
            ->where('stage', $stage)
            ->where('status', 'assigned')
            ->latest('id')
            ->first();

        if ($existing) {
            $existing->update(['user_id' => $userId]);
            return;
        }

        SaleWorkLog::create([
            'sale_id' => $order->sale_id,
            'work_order_id' => $order->id,
            'stage' => $stage,
            'user_id' => $userId,
            'status' => 'assigned',
        ]);
    }

    protected function storeImages(array $files): array
    {
        $paths = [];
        foreach ($files as $file) {
            if (!$file instanceof UploadedFile) {
                continue;
            }
            $filename = time() . '_' . uniqid() . '.' . $file->getClientOriginalExtension();
            $file->move(public_path('uploads/work'), $filename);
            $paths[] = 'uploads/work/' . $filename;
        }
        return $paths;
    }
}
