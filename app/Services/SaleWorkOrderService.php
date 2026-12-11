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
        $cutter = User::findOrFail($cutterId);
        if (!$cutter->canPerformStage(SaleWorkOrder::STAGE_CUTTER)) {
            abort(422, 'Selected user cannot perform cutting.');
        }

        $order = $this->ensureOrder($sale);
        $order->update([
            'cutter_id' => $cutterId,
            'current_stage' => SaleWorkOrder::STAGE_CUTTER,
        ]);

        $existing = SaleWorkLog::where('work_order_id', $order->id)
            ->where('stage', SaleWorkOrder::STAGE_CUTTER)
            ->where('status', 'assigned')
            ->first();

        if ($existing) {
            $existing->update(['user_id' => $cutterId]);
        } else {
            SaleWorkLog::create([
                'sale_id' => $sale->id,
                'work_order_id' => $order->id,
                'stage' => SaleWorkOrder::STAGE_CUTTER,
                'user_id' => $cutterId,
                'status' => 'assigned',
            ]);
        }

        return $order->fresh(['cutter', 'stitcher', 'checker', 'logs.user']);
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
            if ($user->workerStage($order) !== SaleWorkOrder::STAGE_CUTTER) {
                abort(403, 'Only cutter can return jobs to admin.');
            }
            if ($order->current_stage !== SaleWorkOrder::STAGE_CUTTER) {
                abort(403, 'This job is not with cutter.');
            }
            if ((int) $order->cutter_id !== (int) $user->id) {
                abort(403, 'This job is not assigned to you.');
            }
            if (trim($notes) === '') {
                abort(422, 'Please add a comment for return.');
            }

            $assigned = SaleWorkLog::where('work_order_id', $order->id)
                ->where('stage', SaleWorkOrder::STAGE_CUTTER)
                ->where('user_id', $user->id)
                ->where('status', 'assigned')
                ->latest('id')
                ->first();

            if ($assigned) {
                $assigned->update([
                    'status' => 'returned',
                    'notes' => $notes,
                    'completed_at' => now(),
                ]);
            } else {
                SaleWorkLog::create([
                    'sale_id' => $order->sale_id,
                    'work_order_id' => $order->id,
                    'stage' => SaleWorkOrder::STAGE_CUTTER,
                    'user_id' => $user->id,
                    'status' => 'returned',
                    'notes' => $notes,
                    'completed_at' => now(),
                ]);
            }

            $order->update(['current_stage' => SaleWorkOrder::STAGE_CUTTER_RETURNED]);

            return $order->fresh(['cutter', 'stitcher', 'checker', 'logs.user']);
        });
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
