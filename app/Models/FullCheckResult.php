<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class FullCheckResult extends Model
{
    protected $fillable = [
        'user_id',
        'url',
        'status',
        'performance_score',
        'seo_score',
        'orientation_score',
        'network_score',
        'accessibility_score',
        'best_practices_score',
        'overall_score',
        'report_data',
    ];

    protected $casts = [
        'report_data' => 'array',
    ];
}
