<?php

namespace App\Services\Integrations;

use App\Exceptions\IntegrationNotConfiguredException;

/**
 * Pengaman driver API template (PRD §5.13, CLAUDE.md §Integrasi):
 * key kosong → IntegrationNotConfiguredException; key ada tapi method belum dilengkapi → pesan TODO yang jelas.
 */
trait RequiresApiKey
{
    abstract protected function providerName(): string;

    /** @return list<string|null> nilai key yang wajib terisi */
    abstract protected function requiredKeys(): array;

    public function isConfigured(): bool
    {
        return collect($this->requiredKeys())->every(fn ($v) => filled($v));
    }

    protected function ensureConfigured(): void
    {
        if (! $this->isConfigured()) {
            throw new IntegrationNotConfiguredException(
                "Integrasi {$this->providerName()} belum dikonfigurasi. Isi API key di .env atau kembalikan driver ke \"manual\"."
            );
        }
    }

    protected function notImplemented(string $method): never
    {
        throw new IntegrationNotConfiguredException(
            "Integrasi {$this->providerName()} belum dilengkapi (method {$method}). Lengkapi TODO di driver sesuai dokumentasi resmi."
        );
    }
}
