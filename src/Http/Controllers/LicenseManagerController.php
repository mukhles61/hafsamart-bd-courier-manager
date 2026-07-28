<?php

namespace Khairulkabir\Steadfast\Http\Controllers;

use Khairulkabir\Steadfast\LicenseManager\Http\Controllers\AbstractLicenseManagerController;

/**
 * No PluginSelfUpdateService here -- this plugin doesn't have a
 * self-updater yet (checkEnvironment() stays at the shared default of
 * null), so the admin view only ever offers manual "Download update",
 * never "Update now". See LicenseManagerClient's docblock for why the
 * shared logic is vendored rather than pulled via Composer.
 */
class LicenseManagerController extends AbstractLicenseManagerController
{
    protected function pluginSlug(): string
    {
        return 'steadfast';
    }

    protected function transPrefix(): string
    {
        return 'plugins/steadfast::steadfast';
    }

    protected function viewName(): string
    {
        return 'plugins/steadfast::admin.license-manager';
    }

    protected function currentVersion(): string
    {
        return '1.0.0';
    }

    protected function verifyCommandSignature(): string
    {
        return 'steadfast:license-verify';
    }
}
