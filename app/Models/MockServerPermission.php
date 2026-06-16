<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class MockServerPermission extends Model
{
    use HasFactory;

    protected $fillable = [
        'mock_server_id',
        'user_id',
        'permission'
    ];

    public function server()
    {
        return $this->belongsTo(MockServer::class, 'mock_server_id');
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
