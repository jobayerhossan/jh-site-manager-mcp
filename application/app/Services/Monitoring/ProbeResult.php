<?php

namespace App\Services\Monitoring;

final readonly class ProbeResult
{
    public function __construct(public string $outcome, public ?int $httpStatus = null, public ?int $responseMs = null, public ?string $tlsExpiresAt = null, public ?string $reason = null) {}
}
