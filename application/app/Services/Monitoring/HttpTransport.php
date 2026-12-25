<?php

namespace App\Services\Monitoring;

interface HttpTransport
{
    public function request(Target $target, int $timeoutMs): HopResult;
}
