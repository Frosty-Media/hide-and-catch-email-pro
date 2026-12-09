<?php

declare(strict_types=1);

namespace HideAndCatchEmailPro;

use HideAndCatchEmail\Form;
use HideAndCatchEmail\Plugin as Core;
use HideAndCatchEmail\Result;
use TheFrosty\WpUtilities\Plugin\AbstractHookProvider;
use WP_Post;

/**
 * Class Verification
 * Two-step flow: details -> emailed key -> unlocked.
 *
 * The "details" step stores a pending submission and emails a key (and optionally a link). The "verify" step checks
 * the key, notifies the author and unlocks the post. A short-lived signed cookie remembers the pending submission so
 * a reload still shows the key form.
 * @package HideAndCatchEmailPro
 */
final class Verification extends AbstractHookProvider
{

    public const string PENDING_COOKIE = 'hace_pending_';
    public const string STEP_DETAILS = 'details';
    public const string STEP_VERIFY = 'verify';
    public const string QUERY_RESTART = 'hace-restart';
    public const string QUERY_VERIFY = 'hace-verify';
    public const string QUERY_KEY = 'hace-key';
    public const string QUERY_POST = 'hace-post';
    public const string TEMPLATE = 'form-verify.php';

    /**
     * Verification constructor.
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
        $this->addFilter('hace_step_handlers', [$this, 'stepHandlers'], 10, 2);
        $this->addFilter('hace_initial_step', [$this, 'initialStep'], 10, 2);
        $this->addFilter('hace_render_step_verify', [$this, 'renderVerify'], 10, 3);
        $this->addAction('template_redirect', [$this, 'handleLinks'], 4);
    }

    /**
     * Replace the details handler and add the verify handler.
     * @param array<string, callable> $handlers Handlers.
     * @param WP_Post $post Post.
     * @return array<string, callable>
     */
    protected function stepHandlers(array $handlers, WP_Post $post): array
    {
        /**
         * Filter whether visitors must verify their email before content unlocks.
         * @param bool $required Default true.
         * @param WP_Post $post Post.
         */
        if (!apply_filters('hace_pro_require_verification', true, $post)) {
            return $handlers;
        }

        $handlers[self::STEP_DETAILS] = $this->start(...);
        $handlers[self::STEP_VERIFY] = $this->verify(...);

        return $handlers;
    }

    /**
     * Show the key form while a verification is pending.
     * @param string $step Current step.
     * @param int $post_id Post ID.
     * @return string
     */
    protected function initialStep(string $step, int $post_id): string
    {
        $pending = $this->pendingId($post_id);

        return $pending !== '' && $this->submissions->isPending($post_id, $pending) ? self::STEP_VERIFY : $step;
    }

    /**
     * Render the key form.
     * @param mixed $html Current markup.
     * @param array<string, mixed> $ctx Template context.
     * @param Form $form Renderer.
     * @return string
     */
    protected function renderVerify(mixed $html, array $ctx, Form $form): string
    {
        $post_id = (int)$ctx['post_id'];
        $ctx['submission'] = (string)($ctx['values']['submission'] ?? $this->pendingId($post_id));
        $ctx['restart_url'] = add_query_arg(self::QUERY_RESTART, $post_id, (string)get_permalink($post_id));

        if ($ctx['message'] === '') {
            $ctx['message'] = __('Check your inbox: we emailed you a verification key.', 'hide-and-catch-email-pro');
        }

        return $form->template(self::TEMPLATE, $ctx, $this->getPlugin()->getPath('templates'));
    }

    /**
     * Handle the one-click link and the "use a different email" link.
     */
    protected function handleLinks(): void
    {
        // The emailed key is the credential, so there is no nonce.
        // phpcs:disable SlevomatCodingStandard.Variables.DisallowSuperGlobalVariable
        if (isset($_GET[self::QUERY_RESTART])) {
            $post_id = absint($_GET[self::QUERY_RESTART]);
            $this->core->access->clear_cookie(self::PENDING_COOKIE . $post_id);
            wp_safe_redirect((string)(get_permalink($post_id) ?: home_url('/')));
            exit;
        }

        if (!isset($_GET[self::QUERY_VERIFY], $_GET[self::QUERY_KEY], $_GET[self::QUERY_POST])) {
            return;
        }

        $post_id = absint($_GET[self::QUERY_POST]);
        $id = sanitize_key(wp_unslash($_GET[self::QUERY_VERIFY]));
        $key = sanitize_text_field(wp_unslash($_GET[self::QUERY_KEY]));
        // phpcs:enable

        $post = get_post($post_id);

        if (!$post instanceof WP_Post) {
            return;
        }

        nocache_headers();

        if ($this->core->rate_limiter->hit(self::STEP_VERIFY, $post_id)) {
            $verified = $this->submissions->verify($post_id, $id, $key);

            if ($verified !== null) {
                $this->complete($post, ...$verified);
            }
        }

        wp_safe_redirect((string)get_permalink($post));
        exit;
    }

    /**
     * Details step: validate, store, email the key.
     * @param WP_Post $post Post.
     * @param array<string, mixed> $data Normalized data.
     * @return Result
     */
    private function start(WP_Post $post, array $data): Result
    {
        $errors = $this->core->handler->validate_details($data);

        if ($errors) {
            return Result::error(
                __('There was an error submitting the form.', 'hide-and-catch-email-pro'),
                $errors,
                $data,
                self::STEP_DETAILS
            );
        }

        $submission = $this->submissions->create($post->ID, $data);

        if (!$this->sendKey($post, $submission)) {
            return Result::error(
                __('We could not send the verification email. Please try again later.', 'hide-and-catch-email-pro'),
                values: $data,
                step: self::STEP_DETAILS
            );
        }

        $this->core->access->set_cookie(
            self::PENDING_COOKIE . $post->ID,
            $this->core->access->signed_value($post->ID, (string)$submission['id']),
            time() + DAY_IN_SECONDS
        );

        return Result::step(
            self::STEP_VERIFY,
            sprintf(
                /* translators: %s: email address. */
                __('We emailed a verification key to %s. Enter it below to continue.', 'hide-and-catch-email-pro'),
                $submission['email']
            ),
            ['submission' => $submission['id']]
        );
    }

    /**
     * Verify step: check the key and unlock.
     * @param WP_Post $post Post.
     * @param array<string, mixed> $data Normalized data.
     * @return Result
     */
    private function verify(WP_Post $post, array $data): Result
    {
        $id = $data['submission'] !== '' ? (string)$data['submission'] : $this->pendingId($post->ID);
        $values = ['submission' => $id];

        if ($data['key'] === '') {
            $message = __('Please enter the key from the verification email.', 'hide-and-catch-email-pro');
            return Result::error($message, ['key' => $message], $values, self::STEP_VERIFY);
        }

        $verified = $this->submissions->verify($post->ID, $id, (string)$data['key']);

        if ($verified === null) {
            return Result::error(
                __('That key is not valid. Check the email and try again.', 'hide-and-catch-email-pro'),
                ['key' => __('Invalid key.', 'hide-and-catch-email-pro')],
                $values,
                self::STEP_VERIFY
            );
        }

        return $this->complete($post, ...$verified);
    }

    /**
     * Notify, unlock and clear the pending state.
     * @param WP_Post $post Post.
     * @param array<string, mixed> $submission Verified row.
     * @param bool $newly_verified Whether this call verified it.
     * @return Result
     */
    private function complete(WP_Post $post, array $submission, bool $newly_verified): Result
    {
        $data = [
            'name' => (string)($submission['name'] ?? ''),
            'email' => (string)($submission['email'] ?? ''),
            'message' => (string)($submission['message'] ?? ''),
            'send_copy' => !empty($submission['send_copy']),
        ];

        $this->core->access->clear_cookie(self::PENDING_COOKIE . $post->ID);

        if (!$newly_verified) {
            $this->core->access->unlock($post->ID, $data['name']);
            return Result::unlocked(__('Welcome back! Loading the content…', 'hide-and-catch-email-pro'));
        }

        return $this->core->handler->accept($post, $data);
    }

    /**
     * Pending submission id from the signed cookie.
     * @param int $post_id Post ID.
     * @return string
     */
    private function pendingId(int $post_id): string
    {
        return sanitize_key($this->core->access->read_signed_cookie(self::PENDING_COOKIE . $post_id, $post_id) ?? '');
    }

    /**
     * Email the key.
     * @param WP_Post $post Post.
     * @param array<string, mixed> $submission Row.
     * @return bool
     */
    private function sendKey(WP_Post $post, array $submission): bool
    {
        $mailer = $this->core->mailer;
        $link = '';

        if ($this->core->settings->is_enabled($post->ID, Features::SETTING_LINK)) {
            $link = sprintf(
                /* translators: %s: URL. */
                __('Or open this link to continue: %s', 'hide-and-catch-email-pro'),
                add_query_arg(
                    [
                        self::QUERY_POST => $post->ID,
                        self::QUERY_VERIFY => $submission['id'],
                        self::QUERY_KEY => $submission['hash'],
                    ],
                    (string)get_permalink($post)
                )
            );
        }

        $template = __(
            'Hi ###USER###,

You asked to view "###TITLE###" on ###SITENAME###.

Your verification key is: ###KEY###
###LINK###

If you didn\'t request this, you can ignore this email.

— ###SITENAME###
###SITEURL###',
            'hide-and-catch-email-pro'
        );

        /**
         * Filter the verification email body. Placeholders: ###USER###, ###TITLE###, ###KEY###, ###LINK###,
         * ###EMAIL###, ###SITENAME###, ###SITEURL###.
         * @param string $template Body.
         * @param array<string, mixed> $submission Submission row.
         */
        $template = (string)apply_filters('hace_email_verification_content', $template, $submission);

        $body = strtr(
            $template,
            [
                '###USER###' => (string)$submission['name'],
                '###TITLE###' => $mailer->title($post),
                '###KEY###' => (string)$submission['hash'],
                '###HASH###' => (string)$submission['hash'], // 1.x placeholder.
                '###LINK###' => $link,
                '###EMAIL###' => (string)$submission['email'],
                '###SITENAME###' => $mailer->site_name(),
                '###SITEURL###' => home_url('/'),
            ]
        );

        return wp_mail(
            (string)$submission['email'],
            /* translators: %s: site name. */
            sprintf(__('[%s] Verify your email', 'hide-and-catch-email-pro'), $mailer->site_name()),
            $body
        );
    }
}
