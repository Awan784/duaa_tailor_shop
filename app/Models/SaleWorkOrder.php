<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SaleWorkOrder extends Model
{
    protected $fillable = [
        'sale_id',
        'current_stage',
        'cutter_id',
        'stitcher_id',
        'checker_id',
        'sizes',
    ];

    protected $casts = [
        'sizes' => 'array',
    ];

    public const STAGE_PENDING = 'pending_assign';
    public const STAGE_CUTTER = 'cutter';
    public const STAGE_STITCHER = 'stitcher';
    public const STAGE_CHECKER = 'checker';
    public const STAGE_COMPLETED = 'work_completed';
    public const STAGE_CUTTER_RETURNED = 'cutter_returned';
    public const STAGE_STITCHER_RETURNED = 'stitcher_returned';
    public const STAGE_CHECKER_RETURNED = 'checker_returned';

    public const SIZE_FIELDS = [
        'neck' => 'Neck',
        'shoulders' => 'Shoulders',
        'sleeve_length' => 'Sleeve Length',
        'length' => 'Length',
        'sleeve_opening' => 'Sleeve Opening',
        'chest' => 'Chest',
        'waist' => 'Waist',
        'hips' => 'Hips',
        'Asaan' => 'Asaan',
        'Thighs' => 'Thighs',
        'bottom_length' => 'Bottom Length',
        'mori' => 'Mori',
    ];

    public function sale()
    {
        return $this->belongsTo(Sale::class, 'sale_id');
    }

    public function cutter()
    {
        return $this->belongsTo(User::class, 'cutter_id');
    }

    public function stitcher()
    {
        return $this->belongsTo(User::class, 'stitcher_id');
    }

    public function checker()
    {
        return $this->belongsTo(User::class, 'checker_id');
    }

    public function logs()
    {
        return $this->hasMany(SaleWorkLog::class, 'work_order_id')->orderBy('id');
    }

    public function stageLabel(): string
    {
        return match ($this->current_stage) {
            self::STAGE_PENDING => 'Not Assigned',
            self::STAGE_CUTTER => 'Cutting',
            self::STAGE_STITCHER => 'Stitching',
            self::STAGE_CHECKER => 'Checking',
            self::STAGE_COMPLETED => 'Work Done',
            self::STAGE_CUTTER_RETURNED => 'Returned by Cutter',
            self::STAGE_STITCHER_RETURNED => 'Returned by Stitcher',
            self::STAGE_CHECKER_RETURNED => 'Returned by Checker',
            default => ucfirst(str_replace('_', ' ', (string) $this->current_stage)),
        };
    }

    public function stageLabelWithWorker(): string
    {
        $name = match ($this->current_stage) {
            self::STAGE_CUTTER => $this->cutter?->name,
            self::STAGE_STITCHER => $this->stitcher?->name,
            self::STAGE_CHECKER => $this->checker?->name,
            default => null,
        };

        return $name ? $this->stageLabel().' ('.$name.')' : $this->stageLabel();
    }

    public function stageBadgeClass(): string
    {
        return match ($this->current_stage) {
            self::STAGE_PENDING => 'bg-secondary',
            self::STAGE_CUTTER => 'bg-warning text-dark',
            self::STAGE_STITCHER => 'bg-info text-dark',
            self::STAGE_CHECKER => 'bg-primary',
            self::STAGE_COMPLETED => 'bg-success',
            self::STAGE_CUTTER_RETURNED => 'bg-danger',
            self::STAGE_STITCHER_RETURNED => 'bg-danger',
            self::STAGE_CHECKER_RETURNED => 'bg-danger',
            default => 'bg-secondary',
        };
    }
}
