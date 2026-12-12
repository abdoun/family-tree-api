<?php

namespace App;

use Illuminate\Encryption\Encrypter;
use RuntimeException;

/**
 * Reversible, application-level encryption for personal data columns.
 *
 * Uses a dedicated key so rotating APP_KEY does not affect stored personal
 * data, and a keyed hash for the one lookup that must remain possible (login).
 */
class DataEncrypter
{
    private readonly string $key;

    private readonly Encrypter $encrypter;

    public function __construct(?string $key)
    {
        if ($key === null || $key === '') {
            throw new RuntimeException('DATA_ENCRYPTION_KEY is not set. Generate it with: echo "base64:$(openssl rand -base64 32)"');
        }

        $encoded = str_starts_with($key, 'base64:') ? substr($key, 7) : $key;
        $decoded = base64_decode($encoded, true);

        if ($decoded === false || strlen($decoded) !== 32) {
            throw new RuntimeException('DATA_ENCRYPTION_KEY must be a base64-encoded 32-byte key.');
        }

        $this->key = $decoded;
        $this->encrypter = new Encrypter($decoded, 'AES-256-CBC');
    }

    public function encrypt(?string $value): ?string
    {
        return $value === null ? null : $this->encrypter->encrypt($value);
    }

    public function decrypt(?string $value): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }

        return $this->encrypter->decrypt($value);
    }

    /**
     * Deterministic, one-way index for exact-match lookups (e.g. login email).
     */
    public function hash(string $value): string
    {
        return hash_hmac('sha256', mb_strtolower($value), $this->key);
    }
}
