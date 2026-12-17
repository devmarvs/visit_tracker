<?php

declare(strict_types=1);

namespace Tracker;

final class Origin
{
    public static function isValid(string $origin): bool
    {
        if (strlen($origin) > 255 || preg_match('/[^\x21-\x7e]/', $origin)) {
            return false;
        }
        if (filter_var($origin, FILTER_VALIDATE_URL) === false) {
            return false;
        }
        $parts = parse_url($origin);
        if ($parts === false || !isset($parts['scheme'], $parts['host'])) {
            return false;
        }
        if (!in_array($parts['scheme'], ['http', 'https'], true)) {
            return false;
        }
        $canonical = $parts['scheme'] . '://' . strtolower($parts['host']);
        if (isset($parts['port'])) {
            if ($parts['port'] < 1 || ($parts['scheme'] === 'http' && $parts['port'] === 80)
                || ($parts['scheme'] === 'https' && $parts['port'] === 443)) {
                return false;
            }
            $canonical .= ':' . $parts['port'];
        }
        return $canonical === $origin;
    }

    /** @param list<string> $allowed */
    public static function isAllowed(string $origin, array $allowed): bool
    {
        return self::isValid($origin) && in_array($origin, $allowed, true);
    }
}
