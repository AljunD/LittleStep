<?php

namespace App\Support;

class GuardianAppLink
{
    private const ALLOWED_SCHEMES = ['littlestep', 'exp', 'exps', 'https'];

    public static function verifiedLoginUrl(): ?string
    {
        $url = self::loginUrl();

        return $url === null ? null : $url.(str_contains($url, '?') ? '&' : '?').'verified=1';
    }

    public static function loginUrl(): ?string
    {
        $url = trim((string) config('littlestep.guardian_app_login_url'));
        $parts = parse_url($url);

        if (
            $url === ''
            || $parts === false
            || ! in_array(strtolower($parts['scheme'] ?? ''), self::ALLOWED_SCHEMES, true)
            || isset($parts['user'])
            || isset($parts['pass'])
            || isset($parts['fragment'])
        ) {
            return null;
        }

        return $url;
    }
}
