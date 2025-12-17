<?php

declare(strict_types=1);

namespace App;

final class Config
{
    public static function env(string $key, ?string $default = null): string
    {
        $v = getenv($key);
        if ($v === false || $v === '') {
            if ($default !== null) {
                return $default;
            }
            throw new \RuntimeException("Missing env var: {$key}");
        }
        return $v;
    }

    public static function appBaseUrl(): string
    {
        return rtrim(self::env('APP_BASE_URL'), '/');
    }

    public static function callbackUrl(): string
    {
        return self::appBaseUrl() . '/callback.php';
    }

    public static function oidcAuthBaseUrl(): string
    {
        return rtrim(self::env('OIDC_AUTH_BASE_URL'), '/');
    }

    public static function oidcInternalBaseUrl(): string
    {
        return rtrim(self::env('OIDC_INTERNAL_BASE_URL'), '/');
    }

    public static function oidcClientId(): string
    {
        return self::env('OIDC_CLIENT_ID');
    }

    public static function oidcClientSecret(): string
    {
        return self::env('OIDC_CLIENT_SECRET');
    }
}

 