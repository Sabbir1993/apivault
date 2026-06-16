<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Request extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'collection_id', 'user_id', 'name', 'method', 'url', 'description',
        'headers', 'params', 'path_variables', 'body_type', 'body',
        'auth_type', 'auth_data', 'order', 'saved_responses',
        'pre_script', 'post_script', 'tls_verify', 'use_proxy'
    ];

    protected $casts = [
        'headers' => 'array',
        'params' => 'array',
        'path_variables' => 'array',
        'auth_data' => 'array',
        'saved_responses' => 'array',
        'body' => 'array',
        'tls_verify' => 'boolean',
        'use_proxy' => 'boolean',
    ];

    public function collection(): BelongsTo
    {
        return $this->belongsTo(Collection::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class); // Last editor
    }
    
    public function variables(): HasMany
    {
        return $this->hasMany(Variable::class);
    }
    
    public function logs(): HasMany
    {
        return $this->hasMany(RequestLog::class);
    }

    public function comments(): HasMany
    {
        return $this->hasMany(Comment::class);
    }
}
