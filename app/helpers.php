<?php

if (!function_exists('env_decrypt')) {
    /**
     * Get an encrypted environment value and decrypt it transparently.
     *
     * Values prefixed with "ENC:" are decrypted using a separate secret key.
     * Non-prefixed values are returned as-is (backward compatible).
     *
     * @param  string  $key
     * @param  mixed   $default
     * @return mixed
     */
    function env_decrypt(string $key, mixed $default = null): mixed
    {
        $value = env($key, $default);

        if (!is_string($value) || !str_starts_with($value, 'ENC:')) {
            return $value;
        }

        $encrypted = substr($value, 4); // Strip "ENC:" prefix

        $secretKey = env_decrypt_get_key();
        if (!$secretKey) {
            throw new RuntimeException(
                "ENV_SECRET_KEY not found. Create the secret key file or set ENV_SECRET_KEY_PATH in .env"
            );
        }

        return env_decrypt_value($encrypted, $secretKey);
    }
}

if (!function_exists('env_decrypt_get_key')) {
    /**
     * Get the secret key used for env encryption/decryption.
     *
     * Priority:
     * 1. config('app.env_secret_key') / ENV_SECRET_KEY directly in .env
     * 2. External file at config('app.env_secret_key_path') / ENV_SECRET_KEY_PATH
     *
     * Uses config() when available, falls back to env() during bootstrap.
     */
    function env_decrypt_get_key(): ?string
    {
        // 1. Direct key (config first, env fallback for bootstrap phase)
        $directKey = config('app.env_secret_key');

        if ($directKey) {
            return $directKey;
        }

        // 2. Read from external file
        $keyPath = config('app.env_secret_key_path');

        if ($keyPath) {
            if (file_exists($keyPath) && is_readable($keyPath)) {
                $contents = trim(file_get_contents($keyPath));
                // Support "ENV_SECRET_KEY=value" format in the file
                if (str_contains($contents, '=')) {
                    $contents = trim(substr($contents, strpos($contents, '=') + 1));
                }
                return $contents ?: null;
            }

            // File not found or not readable — log for debugging
            error_log("env_decrypt: Key file not found or not readable at: {$keyPath}");
        }

        return null;
    }
}

if (!function_exists('env_decrypt_value')) {
    /**
     * Decrypt a value using AES-256-CBC.
     */
    function env_decrypt_value(string $payload, string $key): string
    {
        // Decode the base64 key if it has the "base64:" prefix
        if (str_starts_with($key, 'base64:')) {
            $key = base64_decode(substr($key, 7));
        }

        $data = json_decode(base64_decode($payload), true);

        if (!$data || !isset($data['iv'], $data['value'])) {
            throw new RuntimeException("Invalid encrypted env value format.");
        }

        $iv = base64_decode($data['iv']);
        $decrypted = openssl_decrypt($data['value'], 'AES-256-CBC', $key, 0, $iv);

        if ($decrypted === false) {
            throw new RuntimeException("Failed to decrypt env value. Check your ENV_SECRET_KEY.");
        }

        return $decrypted;
    }
}

if (!function_exists('env_encrypt_value')) {
    /**
     * Encrypt a value using AES-256-CBC. Returns base64-encoded JSON payload.
     */
    function env_encrypt_value(string $value, string $key): string
    {
        if (str_starts_with($key, 'base64:')) {
            $key = base64_decode(substr($key, 7));
        }

        $iv = random_bytes(16);
        $encrypted = openssl_encrypt($value, 'AES-256-CBC', $key, 0, $iv);

        return base64_encode(json_encode([
            'iv' => base64_encode($iv),
            'value' => $encrypted,
        ]));
    }
}
