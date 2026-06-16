<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ScheduledRun extends Model
{
    use HasFactory;

    protected $fillable = [
        'collection_id', 'environment_id', 'user_id', 'name', 'cron_expression', 'timezone', 'is_active', 'last_run_at', 'last_run_status'
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'last_run_at' => 'datetime',
    ];
}
