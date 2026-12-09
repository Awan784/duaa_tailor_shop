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
            $stage = $user->workerStage();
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
                $order->update([
                    'stitcher_id' => $nextUserId,
                    'current_stage' => SaleWorkOrder::STAGE_STITCHER,
                ]);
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
