<?php

declare(strict_types=1);

namespace HideAndCatchEmailPro;

use TheFrosty\WpUtilities\Plugin\AbstractHookProvider;
use WP_Post;

/**
 * Class Features
 * Small Pro additions to the free plugin's settings, notifications and unlocked content. Pro only contains what it
 * adds; the form, gate, cookies, REST endpoint, emails and settings box all come from Hide & Catch Email.
 * @package HideAndCatchEmailPro
 */
final class Features extends AbstractHookProvider
{

    public const string META_LINK = '_HACE_Link';
    public const string SETTING_LINK = 'link';

    /**
     * Add class hooks.
     */
    public function addHooks(): void
    {
        if (is_admin()) {
            $this->addAction('hace_meta_box_after_fields', [$this, 'metaBoxTip']);
        }

        $this->addFilter('hace_settings_fields', [$this, 'settingsFields']);
        $this->addFilter('hace_notification_recipient', [$this, 'notifyAuthor'], 10, 2);
        $this->addFilter('hace_cookie_lifetime', static fn(): int => YEAR_IN_SECONDS, 5);
        $this->addFilter('hace_unlocked_prefix', [$this, 'welcomeBack'], 10, 4);
    }

    /**
     * Add the Pro settings to the meta box, after the "hide" setting.
     * @param array<string, array<string, mixed>> $fields Fields.
     * @return array<string, array<string, mixed>>
     */
    protected function settingsFields(array $fields): array
    {
        $link = [
            'key' => self::META_LINK,
            'type' => 'checkbox',
            'label' => __('Include a one-click verification link', 'hide-and-catch-email-pro'),
            'description' => __(
                'The verification email contains a link as well as the key.',
                'hide-and-catch-email-pro'
            ),
            'default' => '',
        ];

        $ordered = [];
        foreach ($fields as $id => $field) {
            $ordered[$id] = $field;
            if ($id === 'hide') {
                $ordered[self::SETTING_LINK] = $link;
            }
        }

        return $ordered + [self::SETTING_LINK => $link];
    }

    /**
     * Tell editors how to hide only part of a post.
     */
    protected function metaBoxTip(): void
    {
        printf(
            '<p class="description">%s</p>',
            sprintf(
                /* translators: %s: block name. */
                esc_html__('To hide only part of the content, use the %s block.', 'hide-and-catch-email-pro'),
                '<strong>' . esc_html__('Hidden Content (Email Gate)', 'hide-and-catch-email-pro') . '</strong>'
            )
        );
    }

    /**
     * Pro sends notifications to the post author, falling back to the site admin.
     * @param mixed $recipient Current recipient.
     * @param WP_Post $post Post.
     * @return mixed
     */
    protected function notifyAuthor(mixed $recipient, WP_Post $post): mixed
    {
        $author = get_userdata((int)$post->post_author);

        return $author && is_email($author->user_email) ? $author->user_email : $recipient;
    }

    /**
     * Greet returning visitors.
     * @param string $prefix Current prefix.
     * @param int $post_id Post ID.
     * @param string $name Visitor name.
     * @param string $context Gate context.
     * @return string
     */
    protected function welcomeBack(string $prefix, int $post_id, string $name, string $context): string
    {
        if ($name === '' || $context !== 'post') {
            return $prefix;
        }

        return $prefix . sprintf(
            '<p class="hace-welcome">%s</p>',
            /* translators: %s: visitor name. */
            esc_html(sprintf(__('Welcome back, %s!', 'hide-and-catch-email-pro'), $name))
        );
    }
}
