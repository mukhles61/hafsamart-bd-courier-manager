<?php

namespace Khairulkabir\Steadfast\LicenseManager\Support;

/**
 * Centralizes the setting-key naming convention so every consuming plugin
 * derives identical keys from its slug.
 *
 * Vendored from https://github.com/mukhles61/hafsamart-license-manager --
 * see LicenseManagerClient's docblock for why.
 */
class LicenseSettingsKeys
{
    public static function prefix(string $pluginSlug): string
    {
        return str_replace('-', '_', $pluginSlug);
    }

    public static function code(string $pluginSlug): string
    {
        return self::prefix($pluginSlug) . '_license_code';
    }

    public static function data(string $pluginSlug): string
    {
        return self::prefix($pluginSlug) . '_license_data';
    }

    public static function isActive(string $pluginSlug): string
    {
        return self::prefix($pluginSlug) . '_license_is_active';
    }

    public static function lastVerifiedAt(string $pluginSlug): string
    {
        return self::prefix($pluginSlug) . '_license_last_verified_at';
    }

    public static function clientName(string $pluginSlug): string
    {
        return self::prefix($pluginSlug) . '_license_client_name';
    }
}
