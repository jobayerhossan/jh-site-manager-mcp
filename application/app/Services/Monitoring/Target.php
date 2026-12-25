<?php

namespace App\Services\Monitoring;

final readonly class Target
{
    public function __construct(public string $url, public string $host, public int $port, public string $ip) {}
}
