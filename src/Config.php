<?php

declare(strict_types=1);

namespace Tracker;

use RuntimeException;

final class Config
{
    public static function get(string $name, string $default = ''): string
    {
        $value = getenv($name);
        return $value === false ? $default : $value;
    }

    public static function appUrl(): string
    {
        $url = rtrim(self::get('APP_URL', 'http://localhost:8080'), '/');
        if (!Origin::isValid($url)) {
            throw new RuntimeException('APP_URL must be an HTTP(S) origin.');
        }
        return $url;
    }

    /** @return list<string> */
    public static function origins(): array
    {
        $origins = [];
        foreach (explode(',', self::get('TRACKING_ORIGINS', 'http://localhost:8081')) as $value) {
            $origin = rtrim(trim($value), '/');
            if ($origin === '') {
                continue;
            }
            if (!Origin::isValid($origin)) {
                throw new RuntimeException('Invalid origin in TRACKING_ORIGINS.');
            }
            if (!in_array($origin, $origins, true)) {
                $origins[] = $origin;
            }
        }
        if ($origins === []) {
            throw new RuntimeException('Configure at least one tracking origin.');
        }
        return $origins;
    }
}
