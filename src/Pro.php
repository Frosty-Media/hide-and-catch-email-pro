<?php

declare(strict_types=1);

namespace HideAndCatchEmailPro;

use Dwnload\EddSoftwareLicenseManager\Edd\License;

/**
 * Class Pro
 * Plugin-wide constants, and the license data for the Frosty Media (Easy Digital Downloads) store.
 * @package HideAndCatchEmailPro
 */
final class Pro
{

    public const string VERSION = '2.0.0';
    public const string PLUGIN_SLUG = 'hide-and-catch-email-pro';
    public const string CORE_VERSION = '1.0.0';
    public const string GITHUB_REPOSITORY = 'Frosty-Media/hide-and-catch-email-pro';
    public const string EDD_API_URL = 'https://frosty.media/';
    public const int EDD_ITEM_ID = 96;
    public const string EDD_ITEM_NAME = 'WordPress Lead Generation';
    public const string EDD_AUTHOR = 'Frosty Media';

    /**
     * Whether this site has an active, valid license. Pro's features only load when it does.
     * @return bool
     */
    public static function isLicensed(): bool
    {
        return License::isActiveValid(self::PLUGIN_SLUG);
    }

    /**
     * The plugin data the license manager sends to the store.
     * @return array<string, int|string>
     */
    public static function getLicenseData(): array
    {
        return [
            'api_url' => self::EDD_API_URL,
            'license' => License::getLicenseKey(self::PLUGIN_SLUG),
            'item_name' => self::EDD_ITEM_NAME,
            'author' => self::EDD_AUTHOR,
            'item_id' => self::EDD_ITEM_ID,
            'version' => self::VERSION,
        ];
    }
}
