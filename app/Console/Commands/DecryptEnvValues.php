<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;

class DecryptEnvValues extends Command
{
    protected $signature = 'env:decrypt-values
        {--key= : Secret key to use (overrides ENV_SECRET_KEY_PATH)}';

    protected $description = 'Decrypt ENC:-prefixed values in the .env file back to plaintext';

    /**
     * Same sensitive keys as the encrypt command.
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
        $this->info('🔓 ENV Decryption Tool');
        $this->line('');

        // Get the secret key
        $key = $this->option('key') ?: env_decrypt_get_key();

        if (!$key) {
            $this->error('No secret key found!');
            $this->line('  Provide --key=<key> or set ENV_SECRET_KEY_PATH in .env');
            return self::FAILURE;
        }

        // Read .env
        $envPath = base_path('.env');
        if (!file_exists($envPath)) {
            $this->error('.env file not found!');
            return self::FAILURE;
        }

        $envContent = file_get_contents($envPath);
        $decrypted = 0;
        $skipped = 0;

        foreach ($this->sensitiveKeys as $envKey) {
            $pattern = '/^(' . preg_quote($envKey, '/') . ')=(.*)$/m';

            if (preg_match($pattern, $envContent, $matches)) {
                $rawValue = trim($matches[2], '"\'');

                if (!str_starts_with($rawValue, 'ENC:')) {
                    $this->line("  ⏭️  <comment>{$envKey}</comment> — not encrypted, skipping");
                    $skipped++;
                    continue;
                }

                // Decrypt
                $encPayload = substr($rawValue, 4);
                try {
                    $plainValue = env_decrypt_value($encPayload, $key);
                } catch (\RuntimeException $e) {
                    $this->error("  ❌ {$envKey} — decryption failed: {$e->getMessage()}");
                    continue;
                }

                // Does the plaintext contain special characters that need quoting?
                $needsQuotes = preg_match('/[\s#"\'\\\\$&!*(){}[\]|;:<>?]/', $plainValue);
                $replacement = $needsQuotes
                    ? $envKey . '="' . $plainValue . '"'
                    : $envKey . '=' . $plainValue;

                $envContent = preg_replace($pattern, $replacement, $envContent);

                $this->info("  🔓 {$envKey} — decrypted");
                $decrypted++;
            } else {
                $this->line("  ⚠️  <comment>{$envKey}</comment> — not found in .env");
            }
        }

        // Write back
        file_put_contents($envPath, $envContent);

        $this->line('');
        $this->info("✅ Done! {$decrypted} values decrypted, {$skipped} skipped.");

        return self::SUCCESS;
    }
}
