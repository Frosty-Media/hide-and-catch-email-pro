<?php

declare(strict_types=1);

namespace HideAndCatchEmailPro;

use TheFrosty\WpUtilities\Plugin\AbstractHookProvider;

/**
 * Class CoreRequirementNotice
 * "Requires Plugins" checks that the free plugin is active, but not its version; versions before 1.0.0 never fire
 * `hace_loaded`, so Pro would silently do nothing. Tell the admin instead.
 * @package HideAndCatchEmailPro
 */
final class CoreRequirementNotice extends AbstractHookProvider
{

    /**
     * Add class hooks.
     */
    public function addHooks(): void
    {
        $this->addAction('admin_notices', [$this, 'maybeShowNotice']);
    }

    /**
     * Show the notice when the free plugin never loaded Pro.
     */
    protected function maybeShowNotice(): void
    {
        if (did_action('hace_loaded') || !current_user_can('activate_plugins')) {
            return;
        }

        printf(
            '<div class="notice notice-error"><p>%s</p></div>',
            esc_html(
                sprintf(
                    /* translators: %s: minimum version of the free plugin. */
                    __(
                        // phpcs:ignore Generic.Files.LineLength.TooLong
                        'Hide & Catch Email Pro needs the free Hide & Catch Email plugin, version %s or newer. Please install, activate or update it.',
                        'hide-and-catch-email-pro'
                    ),
                    Pro::CORE_VERSION
                )
            )
        );
    }
}
