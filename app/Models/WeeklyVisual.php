<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class WeeklyVisual extends Model
{
    protected $fillable = [
        'weekly_report_id',
        'image_path',
        'original_path',
        'crop_data',
        'title',
        'position',
    ];

    protected $casts = [
        'crop_data' => 'array',
    ];

    public function report()
    {
        return $this->belongsTo(WeeklyReport::class, 'weekly_report_id');
    }
}
