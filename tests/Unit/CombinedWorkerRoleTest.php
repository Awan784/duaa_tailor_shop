<?php

namespace Tests\Unit;

use App\Models\SaleWorkOrder;
use App\Models\User;
use PHPUnit\Framework\TestCase;

class CombinedWorkerRoleTest extends TestCase
{
    public function test_combined_role_can_perform_each_work_stage(): void
    {
        $user = (new User())->forceFill([
            'id' => 42,
            'user_type' => User::TYPE_ALL_WORKER,
        ]);

        $this->assertTrue($user->isWorker());
        $this->assertSame([
            SaleWorkOrder::STAGE_CUTTER,
            SaleWorkOrder::STAGE_STITCHER,
            SaleWorkOrder::STAGE_CHECKER,
        ], $user->workerStages());
    }

    public function test_combined_role_resolves_only_the_assigned_current_stage(): void
    {
        $user = (new User())->forceFill([
            'id' => 42,
            'user_type' => User::TYPE_ALL_WORKER,
        ]);
        $order = (new SaleWorkOrder())->forceFill([
            'current_stage' => SaleWorkOrder::STAGE_STITCHER,
            'stitcher_id' => 42,
        ]);

        $this->assertSame(SaleWorkOrder::STAGE_STITCHER, $user->workerStage($order));

        $order->stitcher_id = 43;
        $this->assertNull($user->workerStage($order));
    }
}
