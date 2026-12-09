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
        ], true);
    }

    public function workerStage(): ?string
    {
        return match ((int) $this->user_type) {
            self::TYPE_CUTTER => SaleWorkOrder::STAGE_CUTTER,
            self::TYPE_STITCHER => SaleWorkOrder::STAGE_STITCHER,
            self::TYPE_CHECKER => SaleWorkOrder::STAGE_CHECKER,
            default => null,
        };
    }

    public static function cutters()
    {
        return static::where('user_type', self::TYPE_CUTTER)->orderBy('name')->get();
    }

    public static function stitchers()
    {
        return static::where('user_type', self::TYPE_STITCHER)->orderBy('name')->get();
    }

    public static function checkers()
    {
        return static::where('user_type', self::TYPE_CHECKER)->orderBy('name')->get();
    }
}
