<?php

declare(strict_types=1);

namespace HideAndCatchEmailPro;

use Dwnload\WpSettingsApi\Api\PluginSettings;
use Dwnload\WpSettingsApi\SettingsApiFactory;
use TheFrosty\WpUtilities\Plugin\PluginInterface;

/**
 * Class Settings
 * The Settings → Hide & Catch Email Pro page. Its menu slug is the plugin slug, which is where the license manager
 * adds its License section.
 * @package HideAndCatchEmailPro
 */
final class Settings
{

    public const string PREFIX = 'hace_pro_';
    public const string PAGE = 'options-general.php?page=' . Pro::PLUGIN_SLUG;

    /**
     * Build the settings page definition. Call it on or after `init`, since it translates its titles.
     * @param PluginInterface $plugin Pro's plugin instance.
     * @return PluginSettings
     */
    public static function getPluginSettings(PluginInterface $plugin): PluginSettings
    {
        return SettingsApiFactory::create([
            'domain' => $plugin->getSlug(),
            'file' => $plugin->getFile(),
            'menu-slug' => $plugin->getSlug(),
            'menu-title' => esc_html__('Hide & Catch Email Pro', 'hide-and-catch-email-pro'),
            'page-title' => esc_html__('Hide & Catch Email Pro', 'hide-and-catch-email-pro'),
            'prefix' => self::PREFIX,
            'version' => Pro::VERSION,
        ]);
    }
}
