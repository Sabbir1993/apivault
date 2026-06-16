<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MonitorAlert extends Model
{
    protected $fillable = [
        'monitor_id',
        'monitor_check_id',
        'alert_type',
        'payload',
        'status',
        'error_message',
    ];

    protected $casts = [
        'payload' => 'array',
    ];

    public function monitor()
    {
        return $this->belongsTo(Monitor::class);
    }

    public function check()
    {
        return $this->belongsTo(MonitorCheck::class, 'monitor_check_id');
    }
}
