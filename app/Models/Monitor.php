<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Monitor extends Model
{
    use HasFactory;

    protected $fillable = [
        'workspace_id', 'user_id', 'name', 'url', 'method',
        'headers', 'body', 'expected_status', 'interval_minutes',
        'is_active', 'alert_email', 'alert_webhook', 'alert_slack',
        'last_checked_at',
    ];

    protected $casts = [
        'headers' => 'array',
        'is_active' => 'boolean',
        'last_checked_at' => 'datetime',
        'interval_minutes' => 'integer',
        'expected_status' => 'integer',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function workspace()
    {
        return $this->belongsTo(Workspace::class);
    }

    public function checks()
    {
        return $this->hasMany(MonitorCheck::class)->orderByDesc('checked_at');
    }

    public function latestCheck()
    {
        return $this->hasOne(MonitorCheck::class)->latestOfMany('checked_at');
    }

    /**
     * Check if this monitor is due to be checked.
     */
    public function isDue(): bool
    {
        if (!$this->is_active) return false;
        if (!$this->last_checked_at) return true;

        return $this->last_checked_at->addMinutes($this->interval_minutes)->isPast();
    }
}
