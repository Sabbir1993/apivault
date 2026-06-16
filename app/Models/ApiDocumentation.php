<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ApiDocumentation extends Model
{
    use HasFactory;

    protected $fillable = [
        'uuid',
        'collection_id',
        'user_id',
        'title',
        'description',
        'request_ids',
        'content',
        'settings',
        'is_active',
    ];

    protected $casts = [
        'request_ids' => 'array',
        'content' => 'array',
        'settings' => 'array',
        'is_active' => 'boolean',
    ];

    public function collection(): BelongsTo
    {
        return $this->belongsTo(Collection::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Get the requests for this documentation, ordered nicely.
     * This logic might need to be more complex to handle folders structure.
     * For now, we fetch them and let the controller/view handle grouping.
     */
    public function getRequestsAttribute()
    {
        if (empty($this->request_ids)) {
            return collect([]);
        }

        // Fetch requests that are in the list.
        // We might want to preserve the order relative to the collection/folders eventually.
        return Request::whereIn('id', $this->request_ids)
            ->with('collection') // Eager load parent collection/folder
            ->get()
            ->sortBy(function ($request) {
                // Sort by Folder Order then Request Order?
                // Or just trust the ID order for now (if they were selected in order).
                // Better: Sort by parent collection order, then request order.
                return [$request->collection->order ?? 0, $request->order];
            });
    }
}
