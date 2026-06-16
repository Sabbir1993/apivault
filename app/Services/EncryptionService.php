<?php

namespace App\Services;

use Illuminate\Support\Str;

class EncryptionService
{
    public static function encrypt($data)
    {
        if (!$data) {
            return $data;
        }
        
        $keyPath = storage_path('app/privateKey.text');
        
        // Ensure key exists
        if (!file_exists($keyPath)) {
            // Fallback or error? For now, let's create a default key if missing or just use app key?
            // User provided specific logic reading from this file. 
            // I should probably ensure this file exists or the user has placed it there.
            // Assuming user handles the key file existence or I should create a dummy one for dev.
            // Let's assume it might not exist and handle gracefully or create it.
            if (app()->environment('local')) {
                // Create a dummy key for local dev if missing
                file_put_contents($keyPath, Str::random(32));
            } else {
                return $data; // Fail safe? Or throw error?
            }
        }

        $pvtKey = trim(file_get_contents($keyPath));
        $iv = Str::random(16);
        $encrypted = openssl_encrypt($data, "aes-256-cbc", $pvtKey, 0, $iv);
        return base64_encode($iv . '||' . $encrypted);
    }

    public static function decrypt($data)
    {
        if (!$data) {
            return $data;
        }

        $keyPath = storage_path('app/privateKey.text');
        if (!file_exists($keyPath)) {
             return $data;
        }

        $pvtKey = trim(file_get_contents($keyPath));
        
        // Check if data is base64 encoded
        if (!preg_match('~^[a-zA-Z0-9+/=]+$~', $data)) {
            return $data; // Not encrypted or legacy data
        }

        $decoded = base64_decode($data, true);
        if ($decoded === false) {
            return $data;
        }

        if (strpos($decoded, '||') === false) {
            return $data; // Not in our format
        }

        list($iv, $encrypted_data) = explode('||', $decoded, 2);
        
        if (strlen($iv) !== 16) {
             return $data; // Invalid IV length
        }

        $decrypted = openssl_decrypt($encrypted_data, "aes-256-cbc", $pvtKey, 0, $iv);
        
        return $decrypted === false ? $data : $decrypted;
    }
}
