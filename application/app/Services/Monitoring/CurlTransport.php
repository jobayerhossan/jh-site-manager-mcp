<?php

namespace App\Services\Monitoring;

use CurlHandle;

class CurlTransport implements HttpTransport
{
    public function request(Target $target, int $timeoutMs): HopResult
    {
        $curl = curl_init($target->url);
        if ($curl === false) {
            return new HopResult(null, 0, error: 'transport_unavailable');
        }
        $location = null;
        $headerBytes = 0;
        $bodyBytes = 0;
        $bodyCapped = false;
        $headersCapped = false;
        $ip = str_contains($target->ip, ':') ? '['.$target->ip.']' : $target->ip;
        $configured = curl_setopt_array($curl, [
            CURLOPT_PROTOCOLS => CURLPROTO_HTTP | CURLPROTO_HTTPS,
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_NETRC => false,
            CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
            CURLOPT_PROXY => '',
            CURLOPT_NOPROXY => '*',
            CURLOPT_RESOLVE => [$target->host.':'.$target->port.':'.$ip],
            CURLOPT_CONNECTTIMEOUT_MS => min(3000, $timeoutMs),
            CURLOPT_TIMEOUT_MS => $timeoutMs,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_VERIFYHOST => 2,
            CURLOPT_CERTINFO => true,
            CURLOPT_USERAGENT => 'JH-Site-Manager/0.1 Website availability monitor',
            CURLOPT_HTTPHEADER => ['Accept: */*'],
            CURLOPT_HEADERFUNCTION => function (CurlHandle $handle, string $line) use (&$location, &$headerBytes, &$headersCapped): int {
                $headerBytes += strlen($line);
                if ($headerBytes > 32768) {
                    $headersCapped = true;

                    return 0;
                }
                if (str_starts_with(strtolower($line), 'http/')) {
                    $location = null;
                }
                if (str_starts_with(strtolower($line), 'location:')) {
                    $location = trim(substr($line, 9));
                }

                return strlen($line);
            },
            CURLOPT_WRITEFUNCTION => function (CurlHandle $handle, string $data) use (&$bodyBytes, &$bodyCapped): int {
                $bodyBytes += strlen($data);
                if ($bodyBytes > 65536) {
                    $bodyCapped = true;

                    return 0;
                }

                return strlen($data);
            },
        ]);
        if (! $configured) {
            return new HopResult(null, 0, error: 'transport_unavailable');
        }
        $result = curl_exec($curl);
        $info = curl_getinfo($curl);
        $errno = curl_errno($curl);
        $certs = curl_getinfo($curl, CURLINFO_CERTINFO);
        if ($info === false) {
            return new HopResult(null, 0, error: 'transport_unavailable');
        }
        $ms = (int) round($info['total_time'] * 1000);
        $status = $info['http_code'] ?: null;
        $peer = $info['primary_ip'];
        if ($peer !== '' && inet_pton($peer) !== inet_pton($target->ip)) {
            return new HopResult(null, $ms, error: 'peer_mismatch');
        }
        if ($headersCapped) {
            return new HopResult($status, $ms, error: 'header_limit');
        }
        if ($result === false && ! ($bodyCapped && $errno === CURLE_WRITE_ERROR && $status !== null)) {
            return new HopResult($status, $ms, error: $errno === CURLE_OPERATION_TIMEDOUT ? 'timeout' : (in_array($errno, [CURLE_SSL_CONNECT_ERROR, CURLE_SSL_CACERT], true) ? 'tls_error' : 'connection_error'));
        }
        // A successful response must have been received from the pinned peer.
        if ($peer === '' || $status === null) {
            return new HopResult(null, $ms, error: 'no_response');
        }
        $expiry = null;
        if (str_starts_with($target->url, 'https://') && isset($certs[0]['Expire date'])) {
            $timestamp = strtotime($certs[0]['Expire date']);
            if ($timestamp !== false && $timestamp <= 2147483647) {
                $expiry = gmdate('Y-m-d H:i:s', $timestamp);
            }
        }

        return new HopResult($status, $ms, $location, $expiry);
    }
}
