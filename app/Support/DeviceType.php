<?php

namespace App\Support;

/**
 * A rough device type from a browser's user agent, stored with orders and searches for analytics.
 */
class DeviceType
{
    /**
     * @return 'desktop'|'mobile'|'tablet'
     */
    public static function fromUserAgent(?string $userAgent): string
    {
        return match (true) {
            (bool) preg_match('/iPad|Tablet/i', (string) $userAgent) => 'tablet',
            (bool) preg_match('/Mobile|Android/i', (string) $userAgent) => 'mobile',
            default => 'desktop',
        };
    }
}
