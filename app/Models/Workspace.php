<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Workspace extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = ['team_id', 'name', 'description', 'visibility'];

    public function team(): BelongsTo
    {
        return $this->belongsTo(Team::class);
    }

    public function collections(): HasMany
    {
        return $this->hasMany(Collection::class);
    }

    public function environments(): HasMany
    {
        return $this->hasMany(Environment::class);
    }
    
    public function variables(): HasMany
    {
        return $this->hasMany(Variable::class);
    }

    public function mockServers(): HasMany
    {
        return $this->hasMany(MockServer::class);
    }
}
