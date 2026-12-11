<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    public const TYPE_ADMIN = 1;
    public const TYPE_STAFF = 2;
    public const TYPE_CUTTER = 6;
    public const TYPE_STITCHER = 7;
    public const TYPE_CHECKER = 8;
    public const TYPE_ALL_WORKER = 9;

    protected $fillable = [
        'name',
        'email',
        'phone',
        'password',
        'user_type',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    public static function roleOptions(): array
    {
        return [
            self::TYPE_STAFF => 'Staff',
            self::TYPE_CUTTER => 'Cutter',
            self::TYPE_STITCHER => 'Stitcher',
            self::TYPE_CHECKER => 'Checker',
            self::TYPE_ALL_WORKER => 'All-in-One Worker (Cutter + Stitcher + Checker)',
        ];
    }

    public function roleLabel(): string
    {
        if ((int) $this->user_type === self::TYPE_ADMIN) {
            return 'Admin';
        }
        return self::roleOptions()[(int) $this->user_type] ?? 'User';
    }

    public function isWorker(): bool
    {
        return in_array((int) $this->user_type, [
            self::TYPE_CUTTER,
            self::TYPE_STITCHER,
            self::TYPE_CHECKER,
            self::TYPE_ALL_WORKER,
        ], true);
    }

    public function workerStages(): array
    {
        $stages = [
            self::TYPE_CUTTER => [SaleWorkOrder::STAGE_CUTTER],
            self::TYPE_STITCHER => [SaleWorkOrder::STAGE_STITCHER],
            self::TYPE_CHECKER => [SaleWorkOrder::STAGE_CHECKER],
            self::TYPE_ALL_WORKER => [
                SaleWorkOrder::STAGE_CUTTER,
                SaleWorkOrder::STAGE_STITCHER,
                SaleWorkOrder::STAGE_CHECKER,
            ],
        ];

        return $stages[(int) $this->user_type] ?? [];
    }

    public function canPerformStage(string $stage): bool
    {
        return in_array($stage, $this->workerStages(), true);
    }

    public function workerStage(?SaleWorkOrder $order = null): ?string
    {
        if ((int) $this->user_type !== self::TYPE_ALL_WORKER) {
            return $this->workerStages()[0] ?? null;
        }

        if (!$order) {
            return null;
        }

        $assignedUserId = match ($order->current_stage) {
            SaleWorkOrder::STAGE_CUTTER => $order->cutter_id,
            SaleWorkOrder::STAGE_STITCHER => $order->stitcher_id,
            SaleWorkOrder::STAGE_CHECKER => $order->checker_id,
            default => null,
        };

        return (int) $assignedUserId === (int) $this->id ? $order->current_stage : null;
    }

    public static function cutters()
    {
        return static::whereIn('user_type', [self::TYPE_CUTTER, self::TYPE_ALL_WORKER])->orderBy('name')->get();
    }

    public static function stitchers()
    {
        return static::whereIn('user_type', [self::TYPE_STITCHER, self::TYPE_ALL_WORKER])->orderBy('name')->get();
    }

    public static function checkers()
    {
        return static::whereIn('user_type', [self::TYPE_CHECKER, self::TYPE_ALL_WORKER])->orderBy('name')->get();
    }
}
