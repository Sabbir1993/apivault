<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RunItem extends Model
{
    use HasFactory;

    protected $fillable = [
        'run_id', 'request_id', 'status', 'status_code', 'duration_ms', 'error_message'
    ];

    public function run(): BelongsTo
    {
        return $this->belongsTo(Run::class);
    }

    public function request(): BelongsTo
    {
        return $this->belongsTo(Request::class);
    }
}
