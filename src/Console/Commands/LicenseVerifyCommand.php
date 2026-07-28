<?php

namespace Khairulkabir\Steadfast\Console\Commands;

use Khairulkabir\Steadfast\LicenseManager\Console\AbstractLicenseVerifyCommand;

/**
 * Registered hourly in SteadfastServiceProvider -- nothing else in this
 * plugin should call LicenseManagerClient::verify() directly; feature
 * gates must read the cached setting instead. See
 * AbstractLicenseVerifyCommand for the actual verify logic.
 *
 * Distinct signature from hafsamart-products-feed's 'license-manager:verify'
 * and botble-server-side-tracking's 'botble-server-side-tracking:license-verify'
 * -- two plugins registering the same artisan command name would collide.
 */
class LicenseVerifyCommand extends AbstractLicenseVerifyCommand
{
    protected $signature = 'steadfast:license-verify';

    protected $description = 'Re-verify the BD Courier Manager license with the License Manager server and cache the result.';

    protected function pluginSlug(): string
    {
        return 'steadfast';
    }
}
