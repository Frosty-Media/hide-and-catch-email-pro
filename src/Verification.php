<?php
/**
 * Email verification step.
 *
 * @package HideAndCatchEmailPro
 */

declare( strict_types = 1 );

namespace HideAndCatchEmailPro;

use HideAndCatchEmail\Form;
use HideAndCatchEmail\Plugin;
use HideAndCatchEmail\Result;
use WP_Post;

defined( 'ABSPATH' ) || exit;

/**
 * Two-step flow: details -> emailed key -> unlocked.
 *
 * The "details" step stores a pending submission and emails a key (and
 * optionally a link). The "verify" step checks the key, notifies the author
 * and unlocks the post. A short-lived signed cookie remembers the pending
 * submission so a reload still shows the key form.
 */
final class Verification {

	public const string PENDING_COOKIE = 'hace_pending_';

	/**
	 * @param Plugin      $plugin      Plugin instance.
	 * @param Submissions $submissions Submission storage.
	 */
	public function __construct(
		private readonly Plugin $plugin,
		private readonly Submissions $submissions,
	) {}

	/**
	 * Hook in.
	 */
	public function register(): void {
		add_filter( 'hace_step_handlers', $this->step_handlers( ... ), 10, 2 );
		add_filter( 'hace_initial_step', $this->initial_step( ... ), 10, 2 );
		add_filter( 'hace_render_step_verify', $this->render_verify( ... ), 10, 3 );
		add_action( 'template_redirect', $this->handle_links( ... ), 4 );
	}

	/**
	 * Replace the details handler and add the verify handler.
	 *
	 * @param array<string, callable> $handlers Handlers.
	 * @param WP_Post                 $post     Post.
	 * @return array<string, callable>
	 */
	public function step_handlers( array $handlers, WP_Post $post ): array {
		/**
		 * Filter whether visitors must verify their email before content unlocks.
		 *
		 * @param bool    $required Default true.
		 * @param WP_Post $post     Post.
		 */
		if ( ! apply_filters( 'hace_pro_require_verification', true, $post ) ) {
			return $handlers;
		}

		$handlers['details'] = $this->start( ... );
		$handlers['verify']  = $this->verify( ... );

		return $handlers;
	}

	/**
	 * Show the key form while a verification is pending.
	 *
	 * @param string $step    Current step.
	 * @param int    $post_id Post ID.
	 */
	public function initial_step( string $step, int $post_id ): string {
		$pending = $this->pending_id( $post_id );

		return '' !== $pending && $this->submissions->is_pending( $post_id, $pending ) ? 'verify' : $step;
	}

	/**
	 * Details step: validate, store, email the key.
	 *
	 * @param WP_Post              $post Post.
	 * @param array<string, mixed> $data Normalized data.
	 */
	public function start( WP_Post $post, array $data ): Result {
		$errors = $this->plugin->handler->validate_details( $data );

		if ( $errors ) {
			return Result::error( __( 'There was an error submitting the form.', 'hide-and-catch-email-pro' ), $errors, $data, 'details' );
		}

		$submission = $this->submissions->create( $post->ID, $data );

		if ( ! $this->send_key( $post, $submission ) ) {
			return Result::error( __( 'We could not send the verification email. Please try again later.', 'hide-and-catch-email-pro' ), values: $data, step: 'details' );
		}

		$this->plugin->access->set_cookie(
			self::PENDING_COOKIE . $post->ID,
			$this->plugin->access->signed_value( $post->ID, (string) $submission['id'] ),
			time() + DAY_IN_SECONDS
		);

		return Result::step(
			'verify',
			/* translators: %s: email address. */
			sprintf( __( 'We emailed a verification key to %s. Enter it below to continue.', 'hide-and-catch-email-pro' ), $submission['email'] ),
			array( 'submission' => $submission['id'] )
		);
	}

	/**
	 * Verify step: check the key and unlock.
	 *
	 * @param WP_Post              $post Post.
	 * @param array<string, mixed> $data Normalized data.
	 */
	public function verify( WP_Post $post, array $data ): Result {
		$id     = '' !== $data['submission'] ? (string) $data['submission'] : $this->pending_id( $post->ID );
		$values = array( 'submission' => $id );

		if ( '' === $data['key'] ) {
			$message = __( 'Please enter the key from the verification email.', 'hide-and-catch-email-pro' );
			return Result::error( $message, array( 'key' => $message ), $values, 'verify' );
		}

		$verified = $this->submissions->verify( $post->ID, $id, (string) $data['key'] );

		if ( null === $verified ) {
			return Result::error(
				__( 'That key is not valid. Check the email and try again.', 'hide-and-catch-email-pro' ),
				array( 'key' => __( 'Invalid key.', 'hide-and-catch-email-pro' ) ),
				$values,
				'verify'
			);
		}

		return $this->complete( $post, ...$verified );
	}

	/**
	 * Notify, unlock and clear the pending state.
	 *
	 * @param WP_Post              $post           Post.
	 * @param array<string, mixed> $submission     Verified row.
	 * @param bool                 $newly_verified Whether this call verified it.
	 */
	private function complete( WP_Post $post, array $submission, bool $newly_verified ): Result {
		$data = array(
			'name'      => (string) ( $submission['name'] ?? '' ),
			'email'     => (string) ( $submission['email'] ?? '' ),
			'message'   => (string) ( $submission['message'] ?? '' ),
			'send_copy' => ! empty( $submission['send_copy'] ),
		);

		$this->plugin->access->clear_cookie( self::PENDING_COOKIE . $post->ID );

		if ( ! $newly_verified ) {
			$this->plugin->access->unlock( $post->ID, $data['name'] );
			return Result::unlocked( __( 'Welcome back! Loading the content…', 'hide-and-catch-email-pro' ) );
		}

		return $this->plugin->handler->accept( $post, $data );
	}

	/**
	 * Handle the one-click link and the "use a different email" link.
	 */
	public function handle_links(): void {
		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- The emailed key is the credential.
		if ( isset( $_GET['hace-restart'] ) ) {
			$post_id = absint( $_GET['hace-restart'] );
			$this->plugin->access->clear_cookie( self::PENDING_COOKIE . $post_id );
			wp_safe_redirect( (string) ( get_permalink( $post_id ) ?: home_url( '/' ) ) );
			exit;
		}

		if ( ! isset( $_GET['hace-verify'], $_GET['hace-key'], $_GET['hace-post'] ) ) {
			return;
		}

		$post_id = absint( $_GET['hace-post'] );
		$id      = sanitize_key( wp_unslash( $_GET['hace-verify'] ) );
		$key     = sanitize_text_field( wp_unslash( $_GET['hace-key'] ) );
		// phpcs:enable

		$post = get_post( $post_id );

		if ( ! $post instanceof WP_Post ) {
			return;
		}

		nocache_headers();

		if ( $this->plugin->rate_limiter->hit( 'verify', $post_id ) ) {
			$verified = $this->submissions->verify( $post_id, $id, $key );

			if ( null !== $verified ) {
				$this->complete( $post, ...$verified );
			}
		}

		wp_safe_redirect( (string) get_permalink( $post ) );
		exit;
	}

	/**
	 * Render the key form.
	 *
	 * @param mixed                $html Current markup.
	 * @param array<string, mixed> $ctx  Template context.
	 * @param Form                 $form Renderer.
	 */
	public function render_verify( mixed $html, array $ctx, Form $form ): string {
		$ctx['submission']  = (string) ( $ctx['values']['submission'] ?? $this->pending_id( (int) $ctx['post_id'] ) );
		$ctx['restart_url'] = add_query_arg( 'hace-restart', $ctx['post_id'], (string) get_permalink( (int) $ctx['post_id'] ) );

		if ( '' === $ctx['message'] ) {
			$ctx['message'] = __( 'Check your inbox: we emailed you a verification key.', 'hide-and-catch-email-pro' );
		}

		return $form->template( 'form-verify.php', $ctx, HACE_PRO_DIR . 'templates' );
	}

	/**
	 * Pending submission id from the signed cookie.
	 *
	 * @param int $post_id Post ID.
	 */
	private function pending_id( int $post_id ): string {
		return sanitize_key( $this->plugin->access->read_signed_cookie( self::PENDING_COOKIE . $post_id, $post_id ) ?? '' );
	}

	/**
	 * Email the key.
	 *
	 * @param WP_Post              $post       Post.
	 * @param array<string, mixed> $submission Row.
	 */
	private function send_key( WP_Post $post, array $submission ): bool {
		$mailer = $this->plugin->mailer;
		$link   = '';

		if ( $this->plugin->settings->is_enabled( $post->ID, 'link' ) ) {
			$link = sprintf(
				/* translators: %s: URL. */
				__( 'Or open this link to continue: %s', 'hide-and-catch-email-pro' ),
				add_query_arg(
					array(
						'hace-post'   => $post->ID,
						'hace-verify' => $submission['id'],
						'hace-key'    => $submission['hash'],
					),
					(string) get_permalink( $post )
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
		 * Filter the verification email body. Placeholders: ###USER###, ###TITLE###,
		 * ###KEY###, ###LINK###, ###EMAIL###, ###SITENAME###, ###SITEURL###.
		 *
		 * @param string               $template   Body.
		 * @param array<string, mixed> $submission Submission row.
		 */
		$template = (string) apply_filters( 'hace_email_verification_content', $template, $submission );

		$body = strtr(
			$template,
			array(
				'###USER###'     => (string) $submission['name'],
				'###TITLE###'    => $mailer->title( $post ),
				'###KEY###'      => (string) $submission['hash'],
				'###HASH###'     => (string) $submission['hash'], // 1.x placeholder.
				'###LINK###'     => $link,
				'###EMAIL###'    => (string) $submission['email'],
				'###SITENAME###' => $mailer->site_name(),
				'###SITEURL###'  => home_url( '/' ),
			)
		);

		return wp_mail(
			(string) $submission['email'],
			/* translators: %s: site name. */
			sprintf( __( '[%s] Verify your email', 'hide-and-catch-email-pro' ), $mailer->site_name() ),
			$body
		);
	}
}
