<?php

declare(strict_types=1);

namespace App\Support;

use App\Services\SettingsService;

/**
 * Analytics and advertising IDs from Admin → Settings. They are re-validated here because they end up in page
 * markup, and they only ever load in the browser after the visitor accepts cookies (ADR-0021).
 */
final class Tracking
{
    public static function pixel(): ?string
    {
        $v = (string) app(SettingsService::class)->get('analytics.meta_pixel_id');

        return preg_match('/^\d{5,20}$/', $v) ? $v : null;
    }

    public static function ga4(): ?string
    {
        $v = (string) app(SettingsService::class)->get('analytics.ga4_id');

        return preg_match('/^G-[A-Z0-9]{4,15}$/', $v) ? $v : null;
    }

    /** The meta tag Meta asks for when you verify your domain. Not a tracker, so it is always safe to print. */
    public static function domainVerification(): ?string
    {
        $v = (string) app(SettingsService::class)->get('analytics.meta_domain_verification');

        return preg_match('/^[A-Za-z0-9]{10,64}$/', $v) ? $v : null;
    }

    /** True when at least one tracker is configured, so the cookie banner and the "Cookie settings" link are needed. */
    public static function enabled(): bool
    {
        return self::pixel() !== null || self::ga4() !== null;
    }
}
