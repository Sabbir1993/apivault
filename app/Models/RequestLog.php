<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RequestLog extends Model
{
    use HasFactory;

    protected $fillable = [
        'request_id', 'user_id', 'workspace_id',
        'method', 'url', 'status_code', 'duration_ms', 'size_bytes',
        'request_headers', 'request_body', 'response_headers', 'response_body',
        'error_message'
    ];

    protected $casts = [
        'request_headers' => 'array',
        'response_headers' => 'array',
    ];

    public function request(): BelongsTo
    {
        return $this->belongsTo(Request::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function workspace(): BelongsTo
    {
        return $this->belongsTo(Workspace::class);
    }
}
