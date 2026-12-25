<?php

namespace App\Services\Monitoring;

class PublicTargetResolver
{
    /** @return array{scheme: string, host: string, port: int} */
    public function parse(string $url): array
    {
        if (strlen($url) > 2048 || preg_match('/[\x00-\x20\x7f\\\\]/', $url)) {
            throw new UnsafeTarget('invalid_url');
        }
        $parts = parse_url($url);
        if ($parts === false || ! isset($parts['scheme'], $parts['host']) || isset($parts['user']) || isset($parts['pass']) || isset($parts['fragment'])) {
            throw new UnsafeTarget('invalid_url');
        }
        $scheme = strtolower($parts['scheme']);
        $host = strtolower($parts['host']);
        if (! in_array($scheme, ['http', 'https'], true) ||
            ! preg_match('/^(?=.{1,253}$)(?:[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?\.)+[a-z](?:[a-z0-9-]{0,61}[a-z0-9])?$/D', $host) ||
            filter_var($host, FILTER_VALIDATE_IP) !== false ||
            preg_match('/(?:^|\.)(?:localhost|local|internal|invalid|test|example|onion|arpa)$/D', $host)) {
            throw new UnsafeTarget('invalid_host');
        }
        $port = $scheme === 'https' ? 443 : 80;
        if (isset($parts['port']) && $parts['port'] !== $port) {
            throw new UnsafeTarget('invalid_port');
        }

        return ['scheme' => $scheme, 'host' => $host, 'port' => $port];
    }

    public function isPublicIp(string $ip): bool
    {
        if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_GLOBAL_RANGE) === false) {
            return false;
        }
        $packed = inet_pton($ip);
        if ($packed === false) {
            return false;
        }
        if (strlen($packed) === 4) {
            $first = ord($packed[0]);
            $second = ord($packed[1]);

            return ! ($first === 0 || $first >= 224 || ($first === 100 && $second >= 64 && $second <= 127) || ($first === 192 && $second === 0) || ($first === 192 && $second === 88 && ord($packed[2]) === 99) || ($first === 198 && in_array($second, [18, 19], true)));
        }
        if (strlen($packed) !== 16 || (ord($packed[0]) & 0xE0) !== 0x20) {
            return false;
        }

        // Block transition mechanisms (6to4, Teredo) and special-purpose ranges.
        return ! (str_starts_with($packed, hex2bin('2002') ?: '') || str_starts_with($packed, hex2bin('20010000') ?: '') || str_starts_with($packed, hex2bin('3fff') ?: ''));
    }

    /** @return list<string> */
    protected function dns(string $host): array
    {
        $rows = @dns_get_record($host.'.', DNS_A | DNS_AAAA);
        if ($rows === false) {
            return [];
        }
        $ips = [];
        foreach ($rows as $row) {
            if (isset($row['ip']) && is_string($row['ip'])) {
                $ips[] = $row['ip'];
            }
            if (isset($row['ipv6']) && is_string($row['ipv6'])) {
                $ips[] = $row['ipv6'];
            }
        }

        return array_values(array_unique($ips));
    }

    public function resolve(string $url): Target
    {
        $parsed = $this->parse($url);
        $ips = $this->dns($parsed['host']);
        if ($ips === [] || count($ips) > 32) {
            throw new UnsafeTarget('dns_unavailable');
        }
        foreach ($ips as $ip) {
            if (! $this->isPublicIp($ip)) {
                throw new UnsafeTarget('non_public_dns');
            }
        }

        return new Target($url, $parsed['host'], $parsed['port'], $ips[0]);
    }
}
