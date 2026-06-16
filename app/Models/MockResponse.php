<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class MockResponse extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'mock_endpoint_id',
        'name',
        'status_code',
        'headers',
        'body',
        'is_default',
        'conditions',
        'order',
        'delay'
    ];

    protected $casts = [
        'headers' => 'array',
        'conditions' => 'array',
        'is_default' => 'boolean',
        'status_code' => 'integer',
        'order' => 'integer',
        'delay' => 'integer'
    ];

    public function endpoint()
    {
        return $this->belongsTo(MockEndpoint::class, 'mock_endpoint_id');
    }
}
