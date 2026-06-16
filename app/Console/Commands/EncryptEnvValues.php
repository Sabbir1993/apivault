<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;

class EncryptEnvValues extends Command
{
    protected $signature = 'env:encrypt-values
        {--key= : Secret key to use (overrides ENV_SECRET_KEY_PATH)}
        {--generate-key : Generate a new secret key before encrypting}';

    protected $description = 'Encrypt sensitive values in the .env file with ENC: prefix';

    /**
     * Sensitive keys to encrypt.
     */
    protected array $sensitiveKeys = [
        'DB_PASSWORD',
        'MAIL_PASSWORD',
        'REVERB_APP_ID',
        'REVERB_APP_KEY',
        'REVERB_APP_SECRET',
        'LICENSE_SECRET_SALT',
        'LICENSE_SECRET_KEY',
        'OPENROUTER_API_KEY',
        'CODESTER_API_KEY',
    ];

    public function handle(): int
    {
        $this->info('🔐 ENV Encryption Tool');
        $this->line('');

        // Step 1: Get or generate the secret key
        if ($this->option('generate-key')) {
            $key = 'base64:' . base64_encode(random_bytes(32));
            $this->storeSecretKey($key);
            $this->info("✅ Generated new secret key.");
        } elseif ($this->option('key')) {
            $key = $this->option('key');
        } else {
            $key = env_decrypt_get_key();
        }

        if (!$key) {
            $this->error('No secret key found!');
            $this->line('  Run with --generate-key to create one, or set ENV_SECRET_KEY_PATH in .env');
            return self::FAILURE;
        }

        // Step 2: Read .env file
        $envPath = base_path('.env');
        if (!file_exists($envPath)) {
            $this->error('.env file not found!');
            return self::FAILURE;
        }

        $envContent = file_get_contents($envPath);
        $encrypted = 0;
        $skipped = 0;

        foreach ($this->sensitiveKeys as $envKey) {
            // Match the key=value pattern (handles quoted and unquoted values)
            $pattern = '/^(' . preg_quote($envKey, '/') . ')=(.*)$/m';

            if (preg_match($pattern, $envContent, $matches)) {
                $rawValue = $matches[2];

                // Remove surrounding quotes if present
                $value = trim($rawValue, '"\'');

                // Skip if already encrypted or empty
                if (str_starts_with($value, 'ENC:') || $value === '' || $value === 'null') {
                    $this->line("  ⏭️  <comment>{$envKey}</comment> — already encrypted or empty");
                    $skipped++;
                    continue;
                }

                // Encrypt the value
                $encryptedValue = 'ENC:' . env_encrypt_value($value, $key);

                // Replace in content (quote the encrypted value)
                $envContent = preg_replace(
                    $pattern,
                    $envKey . '="' . $encryptedValue . '"',
                    $envContent
                );

                $this->info("  🔒 {$envKey} — encrypted");
                $encrypted++;
            } else {
                $this->line("  ⚠️  <comment>{$envKey}</comment> — not found in .env");
            }
        }

        // Step 3: Write back
        file_put_contents($envPath, $envContent);

        $this->line('');
        $this->info("✅ Done! {$encrypted} values encrypted, {$skipped} skipped.");
        $this->line('');
        $this->warn('⚠️  Make sure the secret key file is secure and NOT in Git!');

        return self::SUCCESS;
    }

    /**
     * Store the generated key to a file.
     */
    protected function storeSecretKey(string $key): void
    {
        $keyPath = env('ENV_SECRET_KEY_PATH');

        if (!$keyPath) {
            // Default location
            $keyPath = $this->defaultKeyPath();

            // Also add ENV_SECRET_KEY_PATH to .env if not present
            $envPath = base_path('.env');
            $envContent = file_get_contents($envPath);
            if (!str_contains($envContent, 'ENV_SECRET_KEY_PATH')) {
                $envContent .= "\n\nENV_SECRET_KEY_PATH=\"{$keyPath}\"\n";
                file_put_contents($envPath, $envContent);
                $this->info("  Added ENV_SECRET_KEY_PATH={$keyPath} to .env");
            }
        }

        // Create directory if needed
        $dir = dirname($keyPath);
        if (!is_dir($dir)) {
            mkdir($dir, 0700, true);
        }

        file_put_contents($keyPath, "ENV_SECRET_KEY={$key}\n");
        $this->info("  Secret key saved to: {$keyPath}");
    }

    protected function defaultKeyPath(): string
    {
        if (PHP_OS_FAMILY === 'Windows') {
            return 'C:/env_keys/apivault.key';
        }
        return '/etc/apivault/.env_secret';
    }
}
