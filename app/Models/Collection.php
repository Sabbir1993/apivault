<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Collection extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = ['workspace_id', 'user_id', 'parent_id', 'name', 'description', 'order'];
    protected $hidden = ['parent', 'permissions'];

    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function permissions(): HasMany
    {
        return $this->hasMany(CollectionPermission::class)
            ->select('id', 'collection_id', 'user_id', 'permission');
    }

    public function permittedUsers(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'collection_permissions')
            ->withPivot('permission')
            ->withTimestamps();
    }

    public function workspace(): BelongsTo
    {
        return $this->belongsTo(Workspace::class);
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(Collection::class, 'parent_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(Collection::class, 'parent_id')->orderBy('order');
    }

    public function lightChildren(): HasMany
    {
        return $this->hasMany(Collection::class, 'parent_id')
            ->select('id', 'name', 'parent_id', 'workspace_id', 'order')
            ->orderBy('order');
    }

    public function allChildren(): HasMany
    {
        return $this->children()->with('allChildren', 'requests');
    }

    public function allLightChildren(): HasMany
    {
        return $this->lightChildren()->with('allLightChildren', 'lightRequests');
    }

    public function requests(): HasMany
    {
        return $this->hasMany(Request::class)->orderBy('order');
    }

    public function lightRequests(): HasMany
    {
        return $this->hasMany(Request::class)
            ->select('id', 'name', 'url', 'method', 'collection_id', 'order') // Exclude body, params, scripts, headers
            ->orderBy('order');
    }
    
    public function variables(): HasMany
    {
        return $this->hasMany(Variable::class);
    }

    public function runs(): HasMany
    {
        return $this->hasMany(Run::class);
    }

    public function rootAncestor()
    {
        if ($this->parent_id) {
            return $this->parent->rootAncestor();
        }
        return $this;
    }
    protected $appends = ['is_owner', 'can_edit'];

    public function getIsOwnerAttribute()
    {
        return $this->user_id === auth()->id();
    }

    public function getCanEditAttribute()
    {
        if ($this->is_owner) {
            return true;
        }

        // Check permissions on the root ancestor
        $root = $this->rootAncestor();
        
        // Check if the user has explicit edit permission on the root collection
        // We use the relation loaded on the root if possible, otherwise query
        $permission = $root->permissions->where('user_id', auth()->id())->first();
        
        return $permission && $permission->permission === 'edit';
    }
}
