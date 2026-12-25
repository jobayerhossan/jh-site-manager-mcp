<?php

namespace App\Services\Monitoring;

use GuzzleHttp\Psr7\Uri;
use GuzzleHttp\Psr7\UriResolver;
use InvalidArgumentException;

class WebsiteProbe
{
    public function __construct(private PublicTargetResolver $resolver, private HttpTransport $transport) {}

    public function check(string $url): ProbeResult
    {
        $begin = microtime(true);
        $elapsed = 0;
        $expiry = null;
        for ($hop = 0; $hop <= 3; $hop++) {
            try {
                $target = $this->resolver->resolve($url);
            } catch (UnsafeTarget $error) {
                return new ProbeResult('unknown', reason: $error->getMessage());
            }
            $remaining = 10000 - (int) ((microtime(true) - $begin) * 1000);
            if ($remaining <= 0) {
                return new ProbeResult('unknown', reason: 'budget_exhausted');
            }
            $result = $this->transport->request($target, min(4000, $remaining));
            $elapsed += $result->durationMs;
            // Report the earliest observed TLS expiry across the validated chain.
            if ($result->tlsExpiresAt !== null && ($expiry === null || $result->tlsExpiresAt < $expiry)) {
                $expiry = $result->tlsExpiresAt;
            }
            if ($result->error !== null) {
                $outcome = in_array($result->error, ['peer_mismatch', 'header_limit', 'transport_unavailable'], true) ? 'unknown' : 'down';

                return new ProbeResult($outcome, $result->status, $elapsed, $expiry, $result->error);
            }
            $code = $result->status;
            if (in_array($code, [301, 302, 303, 307, 308], true)) {
                if ($hop === 3 || $result->location === null || $result->location === '' || preg_match('/[\x00-\x20\x7f\\\\]/', $result->location)) {
                    return new ProbeResult('unknown', $code, $elapsed, $expiry, 'invalid_redirect');
                }
                try {
                    $next = (string) UriResolver::resolve(new Uri($url), new Uri($result->location));
                    $parsed = $this->resolver->parse($next);
                    if ($target->port === 443 && $parsed['scheme'] !== 'https') {
                        throw new UnsafeTarget('https_downgrade');
                    }
                    // Only follow redirects within the explicitly approved host (www changes need separate approval).
                    if ($parsed['host'] !== $target->host) {
                        throw new UnsafeTarget('cross_host_redirect');
                    }
                    $url = $next;

                    continue;
                } catch (UnsafeTarget|InvalidArgumentException $error) {
                    return new ProbeResult('unknown', $code, $elapsed, $expiry, $error instanceof UnsafeTarget ? $error->getMessage() : 'invalid_redirect');
                }
            }
            if ($code !== null && $code >= 200 && $code < 300) {
                return new ProbeResult('up', $code, $elapsed, $expiry);
            }
            if ($code === null || $code < 400 || in_array($code, [401, 403, 429], true)) {
                return new ProbeResult('unknown', $code, $elapsed, $expiry, 'unconfirmed_http_status');
            }

            return new ProbeResult('down', $code, $elapsed, $expiry, 'http_error');
        }

        return new ProbeResult('unknown', reason: 'redirect_limit');
    }
}
