<?php
/**
 * Plugin Name: Hide & Catch Email Pro
 * Plugin URI: https://frosty.media/plugins/wordpress-lead-generation/
 * Description: Adds email verification, a submissions log, a submissions column and a "Hidden content" block to Hide & Catch Email.
 * Version: 2.0.0
 * Author: Austin Passy
 * Author URI: https://austin.passy.co
 * Requires at least: 6.7
 * Requires PHP: 8.4
 * Requires Plugins: hide-and-catch-email
 * Text Domain: hide-and-catch-email-pro
 * License: GPL-2.0-or-later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * GitHub Plugin URI: https://github.com/Frosty-Media/hide-and-catch-email-pro
 * Update URI: https://github.com/Frosty-Media/hide-and-catch-email-pro
 * GitHub Branch: main
 * Release Asset: true
 */

// phpcs:disable PSR1.Files.SideEffects.FoundWithSymbols -- plugin bootstrap.
declare(strict_types=1);

use Dwnload\EddSoftwareLicenseManager\Edd\LicenseManager;
use Dwnload\WpSettingsApi\WpSettingsApi;
use HideAndCatchEmail\Plugin as Core;
use HideAndCatchEmailPro\Block;
use HideAndCatchEmailPro\CoreRequirementNotice;
use HideAndCatchEmailPro\Features;
use HideAndCatchEmailPro\LicenseNotice;
use HideAndCatchEmailPro\Pro;
use HideAndCatchEmailPro\Settings;
use HideAndCatchEmailPro\Submissions;
use HideAndCatchEmailPro\SubmissionsColumn;
use HideAndCatchEmailPro\SubmissionsMetaBox;
use HideAndCatchEmailPro\Verification;
use TheFrosty\WpUtilities\Plugin\PluginFactory;
use TheFrosty\WpUtilities\Utils\Composer;
use TheFrosty\WpUtilities\WpAdmin\DisablePluginAutoUpdates;
use TheFrosty\WpUtilities\WpAdmin\DisablePluginUpdateCheck;
use TheFrosty\WpUtilities\WpAdmin\GitHubUpdateChecker;

// Exit if accessed directly.
defined('ABSPATH') || exit;

if (is_readable(__DIR__ . '/vendor/autoload.php')) {
    require_once __DIR__ . '/vendor/autoload.php';
}

// The free plugin checks this to hide its "Get Pro" note.
define('HACE_PRO_VERSION', Pro::VERSION);

$plugin = PluginFactory::create(Pro::PLUGIN_SLUG, __FILE__);

// Composer installs are updated by Composer, so keep WordPress from offering or auto-installing updates.
$is_composer_install = Composer::isComposerInstall($plugin);
$plugin
    ->addIfCondition(DisablePluginUpdateCheck::class, $is_composer_install)
    ->addIfCondition(DisablePluginAutoUpdates::class, $is_composer_install)
    ->add(new CoreRequirementNotice())
    ->add(new GitHubUpdateChecker(Pro::GITHUB_REPOSITORY))
    ->add(new LicenseManager($plugin, Pro::getLicenseData()))
    ->add(new LicenseNotice());

// The free plugin fires this once its services are ready; Pro's features all build on them.
add_action('hace_loaded', static function (Core $core) use ($plugin): void {
    // Without a valid license only the block loads, so content that is already gated stays hidden.
    if (!Pro::isLicensed()) {
        $plugin->add(new Block(licensed: false))->initialize();
        return;
    }

    $submissions = new Submissions();
    $plugin
        ->add(new Features())
        ->add(new Verification($core, $submissions))
        ->add(new Block());

    if (is_admin()) {
        $plugin
            ->add(new SubmissionsMetaBox($core, $submissions))
            ->add(new SubmissionsColumn($core, $submissions));
    }

    $plugin->initialize();
});

add_action('plugins_loaded', $plugin->initialize(...));

// The settings page (home of the License section) translates its titles, so build it on `init`.
add_action('init', static function () use ($plugin): void {
    $plugin->addOnHook(WpSettingsApi::class, 'init', 5, true, [Settings::getPluginSettings($plugin)]);
}, 2);
