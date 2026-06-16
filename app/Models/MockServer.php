<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class MockServer extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'uuid',
        'workspace_id',
        'user_id',
        'name',
        'description',
        'is_public'
    ];

    protected $casts = [
        'is_public' => 'boolean',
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

    public function workspace()
    {
        return $this->belongsTo(Workspace::class);
    }

    public function owner()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function endpoints()
    {
        return $this->hasMany(MockEndpoint::class);
    }

    public function permissions()
    {
        return $this->hasMany(MockServerPermission::class);
    }

    public function permittedUsers()
    {
        return $this->belongsToMany(User::class, 'mock_server_permissions')
            ->withPivot('permission')
            ->withTimestamps();
    }

    /**
     * Check if user can access (view) this mock server
     */
    public function canAccess($user = null)
    {
        // Public servers are accessible to everyone (including unauthenticated users)
        if ($this->is_public) {
            return true;
        }

        // If no user, only public servers are accessible
        if (!$user) {
            return false;
        }

        // Owner always has access
        if ($this->user_id === $user->id) {
            return true;
        }

        // Check if user is in the workspace team
        $teamIds = $user->teams()->pluck('teams.id');
        if ($teamIds->contains($this->workspace->team_id)) {
            return true;
        }

        // Check if user has explicit permission
        if ($this->permissions()->where('user_id', $user->id)->exists()) {
            return true;
        }

        return false;
    }

    /**
     * Check if user can edit this mock server
     */
    public function canEdit($user)
    {
        // Owner always can edit
        if ($this->user_id === $user->id) {
            return true;
        }

        // Check if user has edit permission
        $permission = $this->permissions()->where('user_id', $user->id)->first();
        if ($permission && $permission->permission === 'edit') {
            return true;
        }

        // Check if user is in the workspace team (team members can edit)
        $teamIds = $user->teams()->pluck('teams.id');
        if ($teamIds->contains($this->workspace->team_id)) {
            return true;
        }

        return false;
    }
}
