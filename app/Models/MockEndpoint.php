<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class MockEndpoint extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'uuid',
        'mock_server_id',
        'user_id',
        'method',
        'path',
        'name',
        'description'
    ];

    protected static function boot()
    {
        parent::boot();
        static::creating(function ($model) {
            if (empty($model->uuid)) {
                $model->uuid = (string) Str::uuid();
            }
        });
    }

    public function server()
    {
        return $this->belongsTo(MockServer::class, 'mock_server_id');
    }

    public function responses()
    {
        return $this->hasMany(MockResponse::class);
    }

    public function owner()
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
