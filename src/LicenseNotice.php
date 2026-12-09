<?php

declare(strict_types=1);

namespace HideAndCatchEmailPro;

use TheFrosty\WpUtilities\Plugin\AbstractHookProvider;

/**
 * Class LicenseNotice
 * Points admins to the License settings while the site has no active, valid license, and adds a License link to the
 * plugin's row on the Plugins screen.
 * @package HideAndCatchEmailPro
 */
final class LicenseNotice extends AbstractHookProvider
{

    public const string CAPABILITY = 'manage_options';

    /**
     * Add class hooks.
     */
    public function addHooks(): void
    {
        $this->addAction('admin_notices', [$this, 'maybeShowNotice']);
        $this->addFilter('plugin_action_links_' . $this->getPlugin()->getBasename(), [$this, 'actionLinks']);
    }

    /**
     * Show the notice on every admin screen except the License settings page itself.
     */
    protected function maybeShowNotice(): void
    {
        if (Pro::isLicensed() || !current_user_can(self::CAPABILITY)) {
            return;
        }

        $screen = get_current_screen();
        if ($screen !== null && str_ends_with($screen->id, Pro::PLUGIN_SLUG)) {
            return;
        }

        printf(
            '<div class="notice notice-warning"><p>%s <a href="%s">%s</a></p></div>',
            esc_html__(
                'Hide & Catch Email Pro features are turned off until you activate a valid license.',
                'hide-and-catch-email-pro'
            ),
            esc_url(admin_url(Settings::PAGE)),
            esc_html__('Activate your license', 'hide-and-catch-email-pro')
        );
    }

    /**
     * Add a License link before the other plugin action links.
     * @param array<string, string> $actions Action links.
     * @return array<string, string>
     */
    protected function actionLinks(array $actions): array
    {
        if (!current_user_can(self::CAPABILITY)) {
            return $actions;
        }

        $link = sprintf(
            '<a href="%s">%s</a>',
            esc_url(admin_url(Settings::PAGE)),
            esc_html__('License', 'hide-and-catch-email-pro')
        );

        return ['license' => $link] + $actions;
    }
}
