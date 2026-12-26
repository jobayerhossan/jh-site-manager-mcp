<?php

namespace App\Services;

class McpRuntime
{
    public static function remote(): bool
    {
        return (bool) config('site-manager.remote_mcp') && self::canonical() !== null;
    }

    public static function local(): bool
    {
        return app()->environment('local', 'testing') && config('site-manager.local_mcp') && ! self::remote();
    }

    public static function enabled(): bool
    {
        return self::remote() || self::local();
    }

    public static function canonical(): ?string
    {
        $value = config('site-manager.mcp_origin');
        if (! is_string($value) || ! preg_match('#^https://[a-z0-9](?:[a-z0-9.-]*[a-z0-9])?$#D', $value)) {
            return null;
        }

        return $value;
    }

    public static function origin(): string
    {
        return self::remote() ? (string) self::canonical() : rtrim((string) config('app.url'), '/');
    }

    public static function resource(): string
    {
        return self::origin().'/mcp';
    }

    public static function redirectAllowed(string $uri): bool
    {
        if (self::remote()) {
            return $uri === 'https://claude.ai/api/mcp/auth_callback' || $uri === 'https://chatgpt.com/connector_platform_oauth_redirect' || preg_match('#^https://chatgpt\.com/connector/oauth/[A-Za-z0-9_-]{1,200}$#D', $uri) === 1;
        }
        $p = parse_url($uri);

        return is_array($p) && in_array($p['host'] ?? '', ['127.0.0.1', 'localhost'], true) && ($p['scheme'] ?? null) === 'http' && ! isset($p['user']) && ! isset($p['pass']) && ! isset($p['fragment']);
    }
}
