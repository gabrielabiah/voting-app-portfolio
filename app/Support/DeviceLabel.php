<?php

namespace App\Support;

class DeviceLabel
{
    public static function fromUserAgent(?string $userAgent): string
    {
        if ($userAgent === null || trim($userAgent) === '') {
            return 'Unknown device';
        }

        $platform = self::detectPlatform($userAgent);
        $browser = self::detectBrowser($userAgent);

        return trim($platform.' · '.$browser);
    }

    private static function detectPlatform(string $userAgent): string
    {
        if (preg_match('/iPhone/i', $userAgent)) {
            return 'iPhone';
        }

        if (preg_match('/iPad/i', $userAgent)) {
            return 'iPad';
        }

        if (preg_match('/Android/i', $userAgent)) {
            return 'Android';
        }

        if (preg_match('/Windows/i', $userAgent)) {
            return 'Windows';
        }

        if (preg_match('/Macintosh|Mac OS X/i', $userAgent)) {
            return 'macOS';
        }

        if (preg_match('/Linux/i', $userAgent)) {
            return 'Linux';
        }

        return 'Unknown platform';
    }

    private static function detectBrowser(string $userAgent): string
    {
        if (preg_match('/Edg\//i', $userAgent)) {
            return 'Edge';
        }

        if (preg_match('/Chrome\//i', $userAgent)) {
            return 'Chrome';
        }

        if (preg_match('/Firefox\//i', $userAgent)) {
            return 'Firefox';
        }

        if (preg_match('/Safari\//i', $userAgent) && ! preg_match('/Chrome\//i', $userAgent)) {
            return 'Safari';
        }

        return 'Unknown browser';
    }
}
