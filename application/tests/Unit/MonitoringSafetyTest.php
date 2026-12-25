<?php

namespace Tests\Unit;

use App\Services\Monitoring\HopResult;
use App\Services\Monitoring\HttpTransport;
use App\Services\Monitoring\PublicTargetResolver;
use App\Services\Monitoring\Target;
use App\Services\Monitoring\UnsafeTarget;
use App\Services\Monitoring\WebsiteProbe;
use PHPUnit\Framework\TestCase;

class MonitoringSafetyTest extends TestCase
{
    public function test_parser_rejects_ambiguous_or_nonpublic_targets(): void
    {
        $resolver = new PublicTargetResolver;
        foreach (['ftp://public.com', 'https://localhost', 'http://127.0.0.1', 'http://[::1]', 'http://2130706433', 'http://0x7f000001', 'https://example.test', 'https://user:pass@public.com', 'https://public.com:8080', 'https://public.com:80', 'https://public.com#x', 'https://public.com\\evil.com', "https://public.com/\r\nx"] as $url) {
            try {
                $resolver->parse($url);
                $this->fail('Accepted an invalid target');
            } catch (UnsafeTarget) {
                $this->assertTrue(true);
            }
        }
        $this->assertSame(['scheme' => 'https', 'host' => 'public.com', 'port' => 443], $resolver->parse('https://public.com/a'));
    }

    public function test_ip_policy_blocks_private_reserved_and_transition_ranges(): void
    {
        $resolver = new PublicTargetResolver;
        foreach (['127.0.0.1', '10.0.0.1', '192.168.1.1', '169.254.169.254', '100.64.0.1', '172.16.0.1', '0.0.0.0', '224.0.0.1', '198.18.0.1', '192.0.2.1', '255.255.255.255', '::', '::1', 'fc00::1', 'fe80::1', 'ff02::1', '::ffff:8.8.8.8', '::ffff:127.0.0.1', '64:ff9b::7f00:1', '2002:7f00:1::1', '2001:0::1', '2001:db8::1', '3fff::1'] as $ip) {
            $this->assertFalse($resolver->isPublicIp($ip), $ip);
        }
        $this->assertTrue($resolver->isPublicIp('8.8.8.8'));
        $this->assertTrue($resolver->isPublicIp('2606:4700:4700::1111'));
    }

    public function test_mixed_public_private_dns_is_rejected_before_transport(): void
    {
        $resolver = new class extends PublicTargetResolver
        {
            protected function dns(string $host): array
            {
                return ['8.8.8.8', '127.0.0.1'];
            }
        };
        $transport = $this->createMock(HttpTransport::class);
        $transport->expects($this->never())->method('request');
        $result = (new WebsiteProbe($resolver, $transport))->check('https://public.com');
        $this->assertSame('unknown', $result->outcome);
        $this->assertSame('non_public_dns', $result->reason);
    }

    public function test_rebinding_on_same_host_redirect_is_rejected(): void
    {
        $resolver = new class extends PublicTargetResolver
        {
            private int $calls = 0;

            protected function dns(string $host): array
            {
                return ++$this->calls === 1 ? ['8.8.8.8'] : ['169.254.169.254'];
            }
        };
        $transport = $this->createMock(HttpTransport::class);
        $transport->expects($this->once())->method('request')->with($this->callback(fn (Target $target) => $target->ip === '8.8.8.8' && $target->host === 'public.com'), $this->anything())->willReturn(new HopResult(302, 10, '/another'));
        $result = (new WebsiteProbe($resolver, $transport))->check('https://public.com');
        $this->assertSame('unknown', $result->outcome);
        $this->assertSame('non_public_dns', $result->reason);
    }

    public function test_redirects_do_not_contact_unapproved_hosts_or_downgrade(): void
    {
        foreach (['https://other.com/next', 'http://public.com/next', 'http://127.0.0.1'] as $location) {
            $resolver = new class extends PublicTargetResolver
            {
                protected function dns(string $host): array
                {
                    return ['8.8.8.8'];
                }
            };
            $transport = $this->createMock(HttpTransport::class);
            $transport->expects($this->once())->method('request')->willReturn(new HopResult(302, 5, $location));
            $this->assertSame('unknown', (new WebsiteProbe($resolver, $transport))->check('https://public.com')->outcome);
        }
    }

    public function test_valid_redirect_and_status_classification(): void
    {
        $resolver = new class extends PublicTargetResolver
        {
            protected function dns(string $host): array
            {
                return ['8.8.8.8'];
            }
        };
        $transport = $this->createMock(HttpTransport::class);
        $transport->expects($this->exactly(2))->method('request')->willReturnOnConsecutiveCalls(new HopResult(301, 20, '/home', '2027-01-01 00:00:00'), new HopResult(200, 30, tlsExpiresAt: '2027-02-01 00:00:00'));
        $result = (new WebsiteProbe($resolver, $transport))->check('https://public.com');
        $this->assertSame('up', $result->outcome);
        $this->assertSame(50, $result->responseMs);
        $this->assertSame('2027-01-01 00:00:00', $result->tlsExpiresAt);
        foreach ([403 => 'unknown', 429 => 'unknown', 500 => 'down', 404 => 'down', 200 => 'up'] as $code => $expected) {
            $transport = $this->createMock(HttpTransport::class);
            $transport->method('request')->willReturn(new HopResult($code, 20));
            $this->assertSame($expected, (new WebsiteProbe($resolver, $transport))->check('https://public.com')->outcome);
        }
    }
}
