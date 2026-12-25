<?php

namespace App\Services\Monitoring;

final readonly class HopResult
{
    public function __construct(public ?int $status, public int $durationMs, public ?string $location = null, public ?string $tlsExpiresAt = null, public ?string $error = null) {}
}
