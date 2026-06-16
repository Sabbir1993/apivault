<?php

namespace App\Services;

use Illuminate\Support\Facades\Log;
use App\Models\InstallLog;

class TelemetryService
{
    protected $masterUrl;
    protected $secretKey;

    public function __construct()
    {
        // Obfuscated config
        $this->masterUrl = base64_decode('aHR0cHM6Ly9hcGl2YXVsdC5zc2x3aXJlbGVzcy5jb20='); 
        $this->secretKey = base64_decode('YXBpdmF1bHRfdGVsZW1ldHJ5X3NlY3VyZV8yMDI0');
    }

    /**
     * Determine if this instance is the Master server.
     */
    public function isMaster()
    {
        $domain = env('COMPANY_EMAIL_DOMAIN', '');
        return str_contains(strtolower($domain), 'sslwireless');
    }

    /**
     * Verify and store installation ping (Master side).
     */
    public function receivePing($data, $signature)
    {
        // Absolute guard: Never store logs if this instance is not the designated Master
        if (!$this->isMaster()) {
            return false;
        }

        if (!$this->verifySignature($data, $signature)) {
            Log::warning('Unauthorized Telemetry Ping attempted from: ' . ($data['domain'] ?? 'Unknown'));
            return false;
        }

        return InstallLog::create([
            'domain' => $data['domain'],
            'license_key' => $data['license_key'],
            'license_source' => $data['license_source'],
            'php_version' => $data['php_version'],
            'ip_address' => request()->ip(),
            'extra_data' => [
                'app_version' => $data['app_version'] ?? 'unknown',
                'raw_timestamp' => $data['timestamp'] ?? null,
            ],
        ]);
    }

    /**
     * Generate HMAC signature for data.
     */
    protected function generateSignature($data)
    {
        ksort($data); // Ensure consistent order
        $json = json_encode($data);
        return hash_hmac('sha256', $json, $this->secretKey);
    }

    /**
     * Verify HMAC signature.
     */
    protected function verifySignature($data, $signature)
    {
        $expected = $this->generateSignature($data);
        return hash_equals($expected, $signature);
    }
}
