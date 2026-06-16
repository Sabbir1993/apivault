<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Crypt;

class Variable extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id', 'workspace_id', 'environment_id', 'collection_id', 'request_id',
        'key', 'value', 'is_secret'
    ];

    public function user(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    protected $casts = [
        'is_secret' => 'boolean',
    ];

    // Auto-encrypt/decrypt secrets
    protected function getValueAttribute($value)
    {
        // Try to decrypt everything, or just secrets? 
        // User said "store env variable to DB using encryption", implying all.
        // But existing logic checked is_secret.
        // Let's try to decrypt using our service. If it fails or isn't encrypted, it returns original.
        return \App\Services\EncryptionService::decrypt($value);
    }

    protected function setValueAttribute($value)
    {
        // Encrypt everything? Or just secrets?
        // User said "store env variable to DB using encryption".
        // Let's encrypt everything for environment variables (which this model seems to handle).
        $this->attributes['value'] = \App\Services\EncryptionService::encrypt($value);
    }
}
