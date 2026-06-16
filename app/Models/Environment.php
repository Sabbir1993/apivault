<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Environment extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id', 
        'workspace_id', 
        'name',
        'tls_cert_path',
        'tls_key_path',
        'tls_passphrase',
        'tls_ca_bundle_path',
        'tls_verify',
        'proxy_url',
        'proxy_type',
        'proxy_username',
        'proxy_password',
        'proxy_bypass',
    ];
    protected $casts = [
        'tls_verify' => 'boolean',
        'proxy_bypass' => 'array',
    ];

    protected $appends = ['tls_cert_full_path', 'tls_key_full_path', 'tls_ca_bundle_full_path'];

    /**
     * Get the proxy URL with authentication credentials included.
     * e.g. http://user:pass@proxy.corp.com:8080
     */
    public function getProxyUrlFormattedAttribute(): ?string
    {
        if (!$this->proxy_url) {
            return null;
        }

        $url = $this->proxy_url;

        if ($this->proxy_username) {
            $parsed = parse_url($url);
            $scheme = ($parsed['scheme'] ?? $this->proxy_type ?? 'http') . '://';
            $auth = $this->proxy_username . ':' . ($this->proxy_password ?? '') . '@';
            $host = $parsed['host'] ?? '';
            $port = isset($parsed['port']) ? ':' . $parsed['port'] : '';
            $path = $parsed['path'] ?? '';

            $url = $scheme . $auth . $host . $port . $path;
        }

        return $url;
    }

    public function getTlsCertFullPathAttribute()
    {
        return $this->tls_cert_path ? storage_path('app/private/' . $this->tls_cert_path) : null;
    }

    public function getTlsKeyFullPathAttribute()
    {
        return $this->tls_key_path ? storage_path('app/private/' . $this->tls_key_path) : null;
    }

    public function getTlsCaBundleFullPathAttribute()
    {
        return $this->tls_ca_bundle_path ? storage_path('app/private/' . $this->tls_ca_bundle_path) : null;
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function workspace(): BelongsTo
    {
        return $this->belongsTo(Workspace::class);
    }

    public function variables(): HasMany
    {
        return $this->hasMany(Variable::class);
    }
}
