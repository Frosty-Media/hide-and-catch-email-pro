<?php

declare(strict_types=1);

namespace HideAndCatchEmailPro;

use HideAndCatchEmail\Plugin as Core;
use TheFrosty\WpUtilities\Plugin\AbstractHookProvider;
use WP_Post;

/**
 * Class SubmissionsColumn
 * Adds a count bubble, styled like the Comments column, to every public post type's list table (wp-admin/edit.php).
 * The bubble shows verified submissions; a second red bubble shows pending ones (like unapproved comments). Clicking
 * it opens the post at its submissions log.
 * @package HideAndCatchEmailPro
 */
final class SubmissionsColumn extends AbstractHookProvider
{

    public const string COLUMN = 'hace_submissions';
    public const string STYLE_HANDLE = Pro::PLUGIN_SLUG . '-columns';

    /**
     * SubmissionsColumn constructor.
     * @param Core $core The free plugin.
     * @param Submissions $submissions Submission storage.
     */
    public function __construct(private readonly Core $core, private readonly Submissions $submissions)
    {
    }

    /**
     * Add class hooks; the column hooks wait until the post types are registered.
     */
    public function addHooks(): void
    {
        $this->addAction('admin_init', [$this, 'hookPostTypes']);
        $this->addAction('admin_enqueue_scripts', [$this, 'styles']);
    }

    /**
     * Add the column hooks for every public post type.
     */
    protected function hookPostTypes(): void
    {
        foreach (get_post_types(['public' => true]) as $post_type) {
            if ($post_type === 'attachment') {
                continue;
            }

            $this->addFilter("manage_{$post_type}_posts_columns", [$this, 'addColumn']);
            $this->addAction("manage_{$post_type}_posts_custom_column", [$this, 'renderCell'], 10, 2);
        }
    }

    /**
     * Insert the column just before Comments (or Date, or at the end).
     * @param array<string, string> $columns Columns.
     * @return array<string, string>
     */
    protected function addColumn(array $columns): array
    {
        $label = __('Email submissions', 'hide-and-catch-email-pro');
        $header = sprintf(
            '<span class="dashicons dashicons-email-alt" aria-hidden="true" title="%1$s"></span>' .
            '<span class="screen-reader-text">%1$s</span>',
            esc_attr($label)
        );

        $before = isset($columns['comments']) ? 'comments' : (isset($columns['date']) ? 'date' : null);

        if ($before === null) {
            return $columns + [self::COLUMN => $header];
        }

        $result = [];
        foreach ($columns as $key => $value) {
            if ($key === $before) {
                $result[self::COLUMN] = $header;
            }
            $result[$key] = $value;
        }

        return $result;
    }

    /**
     * Print the bubbles.
     * @param string $column Column id.
     * @param int $post_id Post ID.
     */
    protected function renderCell(string $column, int $post_id): void
    {
        if ($column !== self::COLUMN) {
            return;
        }

        $rows = $this->submissions->all($post_id);
        $verified = count(array_filter($rows, [Submissions::class, 'isVerified']));
        $pending = count($rows) - $verified;
        $post = get_post($post_id);

        if (!$rows && !($post instanceof WP_Post && $this->core->gate->is_gated_post($post))) {
            printf(
                '<span aria-hidden="true">&#8212;</span><span class="screen-reader-text">%s</span>',
                esc_html__('Not gated', 'hide-and-catch-email-pro')
            );
            return;
        }

        $link = get_edit_post_link($post_id);
        $link = $link ? $link . '#' . SubmissionsMetaBox::ID : '';

        echo '<span class="hace-count-wrapper">';

        $this->printBubble(
            $verified === 0 ? 'hace-count hace-count--none' : 'hace-count',
            $link,
            $verified,
            sprintf(
                /* translators: %s: number of verified submissions. */
                _n('%s verified submission', '%s verified submissions', $verified, 'hide-and-catch-email-pro'),
                number_format_i18n($verified)
            )
        );

        if ($pending > 0) {
            $this->printBubble(
                'hace-count-pending',
                $link,
                $pending,
                sprintf(
                    /* translators: %s: number of pending submissions. */
                    _n('%s pending submission', '%s pending submissions', $pending, 'hide-and-catch-email-pro'),
                    number_format_i18n($pending)
                )
            );
        }

        echo '</span>';
    }

    /**
     * Print one count bubble: a link to the submissions log when there is one.
     * @param string $class_name CSS classes.
     * @param string $link Edit link, or ''.
     * @param int $count Count to show.
     * @param string $text Screen reader text.
     */
    private function printBubble(string $class_name, string $link, int $count, string $text): void
    {
        $inner = sprintf(
            '<span aria-hidden="true">%s</span><span class="screen-reader-text">%s</span>',
            esc_html(number_format_i18n($count)),
            esc_html($text)
        );

        if ($link === '') {
            printf('<span class="%s">%s</span>', esc_attr($class_name), $inner);
            return;
        }

        printf('<a class="%s" href="%s">%s</a>', esc_attr($class_name), esc_url($link), $inner);
    }

    /**
     * Bubble styles, modelled on the core Comments column.
     * @param string $hook_suffix Admin page.
     */
    protected function styles(string $hook_suffix): void
    {
        if ($hook_suffix !== 'edit.php') {
            return;
        }

        $css = '
.fixed .column-' . self::COLUMN . ' { width: 5.5em; text-align: left; }
.column-' . self::COLUMN . ' .dashicons { color: #8c8f94; }
.hace-count-wrapper { display: inline-flex; align-items: flex-start; white-space: nowrap; }
.hace-count {
    position: relative; display: inline-block; box-sizing: border-box; min-width: 24px; height: 1.5em;
    padding: 0 6px; border-radius: 5px; background: #646970; color: #fff; font-size: 11px; line-height: 1.5em;
    text-align: center; text-decoration: none; z-index: 1;
}
.hace-count::after {
    content: ""; position: absolute; left: 6px; bottom: -5px;
    border-top: 5px solid #646970; border-right: 5px solid transparent;
}
a.hace-count:hover, a.hace-count:focus { background: #2271b1; color: #fff; }
a.hace-count:hover::after, a.hace-count:focus::after { border-top-color: #2271b1; }
.hace-count--none { background: #dcdcde; color: #50575e; }
.hace-count--none::after { border-top-color: #dcdcde; }
.hace-count-pending {
    position: relative; left: -3px; display: inline-block; box-sizing: border-box; min-width: 17px; height: 17px;
    padding: 0 5px; border: 2px solid #fff; border-radius: 9px; background: #d63638; color: #fff;
    font-size: 9px; line-height: 13px; text-align: center; text-decoration: none; z-index: 2;
}
a.hace-count-pending:hover, a.hace-count-pending:focus { background: #b32d2e; color: #fff; }
';

        wp_register_style(self::STYLE_HANDLE, false, [], Pro::VERSION);
        wp_enqueue_style(self::STYLE_HANDLE);
        wp_add_inline_style(self::STYLE_HANDLE, $css);
    }
}
