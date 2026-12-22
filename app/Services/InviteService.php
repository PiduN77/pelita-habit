<?php

namespace App\Services;

class InviteService
{
    public function codeRequired(): bool
    {
        return filled(config('pelita.registration_code'));
    }

    public function open(): bool
    {
        return $this->codeRequired() || ! app()->isProduction();
    }

    public function accepts(?string $code): bool
    {
        return hash_equals((string) config('pelita.registration_code'), trim((string) $code));
    }
}
