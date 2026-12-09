<?php

declare(strict_types=1);

namespace HideAndCatchEmailPro;

use HideAndCatchEmail\Plugin as Core;
use TheFrosty\WpUtilities\Plugin\AbstractHookProvider;
use WP_Post;

/**
 * Class SubmissionsMetaBox
 * Submissions log on the post edit screen: lists who asked to view the post and lets editors delete entries.
 * @package HideAndCatchEmailPro
 */
final class SubmissionsMetaBox extends AbstractHookProvider
{

    public const string ID = Pro::PLUGIN_SLUG . '-submissions';
    public const string NONCE = 'hace_delete_submissions';
    public const string NONCE_FIELD = '_hace_submissions_nonce';
    public const string FIELD_DELETE = 'hace_delete_submissions';

    /**
     * SubmissionsMetaBox constructor.
     * @param Core $core The free plugin.
     * @param Submissions $submissions Submission storage.
     */
    public function __construct(private readonly Core $core, private readonly Submissions $submissions)
    {
    }

    /**
     * Add class hooks.
     */
    public function addHooks(): void
    {
        $this->addAction('add_meta_boxes', [$this, 'addMetaBox'], 10, 2);
        $this->addAction('save_post', [$this, 'save'], 10, 2);
    }

    /**
     * Show the box on gated posts and on any post that already has submissions.
     * @param string $post_type Post type.
     * @param mixed $post Post.
     */
    protected function addMetaBox(string $post_type, mixed $post): void
    {
        if (!$post instanceof WP_Post || !is_post_type_viewable($post_type)) {
            return;
        }

        if (!$this->core->gate->is_gated_post($post) && !$this->submissions->all($post->ID)) {
            return;
        }

        add_meta_box(
            self::ID,
            __('Hide & Catch Email Submissions', 'hide-and-catch-email-pro'),
            [$this, 'render'],
            $post_type,
            'normal'
        );
    }

    /**
     * Render the table.
     * @param WP_Post $post Post.
     */
    public function render(WP_Post $post): void
    {
        $rows = $this->submissions->all($post->ID);

        wp_nonce_field(self::NONCE, self::NONCE_FIELD);

        if (!$rows) {
            printf('<p>%s</p>', esc_html__('Nobody has asked to view this content yet.', 'hide-and-catch-email-pro'));
            return;
        }

        $verified = count(array_filter($rows, [Submissions::class, 'isVerified']));
        $date_format = get_option('date_format') . ' ' . get_option('time_format');

        printf(
            '<p>%s</p>',
            esc_html(
                sprintf(
                    /* translators: 1: total submissions, 2: verified submissions. */
                    _n(
                        '%1$d request, %2$d verified.',
                        '%1$d requests, %2$d verified.',
                        count($rows),
                        'hide-and-catch-email-pro'
                    ),
                    count($rows),
                    $verified
                )
            )
        );
        ?>
        <table class="widefat striped">
            <thead>
                <tr>
                    <th scope="col"><?php esc_html_e('Status', 'hide-and-catch-email-pro'); ?></th>
                    <th scope="col"><?php esc_html_e('Date', 'hide-and-catch-email-pro'); ?></th>
                    <th scope="col"><?php esc_html_e('Name', 'hide-and-catch-email-pro'); ?></th>
                    <th scope="col"><?php esc_html_e('Email', 'hide-and-catch-email-pro'); ?></th>
                    <th scope="col"><?php esc_html_e('Message', 'hide-and-catch-email-pro'); ?></th>
                    <td class="check-column" style="padding:8px 10px">
                        <span class="screen-reader-text">
                            <?php esc_html_e('Delete', 'hide-and-catch-email-pro'); ?>
                        </span>
                        <span aria-hidden="true" class="dashicons dashicons-trash"></span>
                    </td>
                </tr>
            </thead>
            <tbody>
            <?php
            foreach ($rows as $row) :
                $date = isset($row['created']) ? wp_date($date_format, (int)$row['created']) : ($row['date'] ?? '');
                $fingerprint = $this->submissions->fingerprint($row);
                $email = (string)($row['email'] ?? '');
                ?>
                <tr>
                    <td>
                        <?php if (Submissions::isVerified($row)) : ?>
                            <span style="color:#008a20">
                                <span aria-hidden="true">&#10003;</span>
                                <?php esc_html_e('Verified', 'hide-and-catch-email-pro'); ?>
                            </span>
                        <?php else : ?>
                            <span style="color:#996800">
                                <?php esc_html_e('Pending', 'hide-and-catch-email-pro'); ?>
                            </span>
                        <?php endif; ?>
                    </td>
                    <td><?php echo esc_html((string)$date); ?></td>
                    <td><?php echo esc_html((string)($row['name'] ?? '')); ?></td>
                    <td>
                        <a href="<?php echo esc_url('mailto:' . sanitize_email($email)); ?>">
                            <?php echo esc_html($email); ?>
                        </a>
                    </td>
                    <td><?php echo nl2br(esc_html((string)($row['message'] ?? ''))); ?></td>
                    <th scope="row" class="check-column" style="padding:8px 10px">
                        <label class="screen-reader-text" for="hace-del-<?php echo esc_attr($fingerprint); ?>">
                            <?php esc_html_e('Delete this submission', 'hide-and-catch-email-pro'); ?>
                        </label>
                        <input
                            type="checkbox"
                            id="hace-del-<?php echo esc_attr($fingerprint); ?>"
                            name="<?php echo esc_attr(self::FIELD_DELETE); ?>[]"
                            value="<?php echo esc_attr($fingerprint); ?>"
                        >
                    </th>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        <p class="description">
            <?php esc_html_e('Tick submissions and update the post to delete them.', 'hide-and-catch-email-pro'); ?>
        </p>
        <?php
    }

    /**
     * Delete ticked submissions.
     * @param int $post_id Post ID.
     * @param WP_Post $post Post.
     */
    protected function save(int $post_id, WP_Post $post): void
    {
        // phpcs:disable SlevomatCodingStandard.Variables.DisallowSuperGlobalVariable
        if (
            empty($_POST[self::FIELD_DELETE]) ||
            !isset($_POST[self::NONCE_FIELD]) ||
            !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST[self::NONCE_FIELD])), self::NONCE) ||
            wp_is_post_revision($post_id) ||
            !current_user_can('edit_post', $post_id)
        ) {
            return;
        }

        $fingerprints = array_map('sanitize_key', (array)wp_unslash($_POST[self::FIELD_DELETE]));
        // phpcs:enable

        $this->submissions->delete($post_id, $fingerprints);
    }
}
