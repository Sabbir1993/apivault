<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

use Illuminate\Database\Eloquent\Factories\HasFactory;

class FlowLog extends Model
{
    use HasFactory;

    protected $fillable = [
        'flow_id',
        'user_id',
        'duration',
        'status',
        'detail_logs',
    ];

    protected $casts = [
        'detail_logs' => 'array',
    ];

    public function flow()
    {
        return $this->belongsTo(Flow::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
