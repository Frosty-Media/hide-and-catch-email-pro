<?php
/**
 * Pro features, layered on the free plugin.
 *
 * @package HideAndCatchEmailPro
 */

declare( strict_types = 1 );

namespace HideAndCatchEmailPro;

use HideAndCatchEmail\Plugin;
use WP_Post;

defined( 'ABSPATH' ) || exit;

/**
 * Registers Pro's features on top of the free plugin. Pro only contains what it
 * adds; the form, gate, cookies, REST endpoint, emails and settings box all come
 * from Hide & Catch Email, which Pro requires.
 */
final class Features {

	public const string META_LINK = '_HACE_Link';

	/**
	 * @param Plugin $plugin Plugin instance.
	 */
	public function __construct( private readonly Plugin $plugin ) {}

	/**
	 * Hook in.
	 */
	public function register(): void {
		$submissions  = new Submissions();
		$verification = new Verification( $this->plugin, $submissions );

		$verification->register();
		( new Block() )->register();

		if ( is_admin() ) {
			( new SubmissionsMetaBox( $this->plugin, $submissions ) )->register();
			( new SubmissionsColumn( $this->plugin, $submissions ) )->register();
			add_action( 'hace_meta_box_after_fields', $this->meta_box_tip( ... ) );
		}

		add_filter( 'hace_settings_fields', $this->settings_fields( ... ) );
		add_filter( 'hace_notification_recipient', $this->notify_author( ... ), 10, 2 );
		add_filter( 'hace_cookie_lifetime', static fn (): int => YEAR_IN_SECONDS, 5 );
		add_filter( 'hace_unlocked_prefix', $this->welcome_back( ... ), 10, 4 );
	}

	/**
	 * Add the Pro settings to the meta box.
	 *
	 * @param array<string, array<string, mixed>> $fields Fields.
	 * @return array<string, array<string, mixed>>
	 */
	public function settings_fields( array $fields ): array {
		$pro = array(
			'link' => array(
				'key'         => self::META_LINK,
				'type'        => 'checkbox',
				'label'       => __( 'Include a one-click verification link', 'hide-and-catch-email-pro' ),
				'description' => __( 'The verification email contains a link as well as the key.', 'hide-and-catch-email-pro' ),
				'default'     => '',
			),
		);

		// Order: hide, link, capability, intro.
		$ordered = array();
		foreach ( $fields as $id => $field ) {
			$ordered[ $id ] = $field;
			if ( 'hide' === $id ) {
				$ordered['link'] = $pro['link'];
			}
		}

		return $ordered + $pro;
	}

	/**
	 * Tell editors how to hide only part of a post.
	 */
	public function meta_box_tip(): void {
		printf(
			'<p class="description">%s</p>',
			sprintf(
				/* translators: %s: block name. */
				esc_html__( 'To hide only part of the content, use the %s block.', 'hide-and-catch-email-pro' ),
				'<strong>' . esc_html__( 'Hidden Content (Email Gate)', 'hide-and-catch-email-pro' ) . '</strong>'
			)
		);
	}

	/**
	 * Pro sends notifications to the post author, falling back to the site admin.
	 *
	 * @param mixed   $recipient Current recipient.
	 * @param WP_Post $post      Post.
	 */
	public function notify_author( mixed $recipient, WP_Post $post ): mixed {
		$author = get_userdata( (int) $post->post_author );

		return $author && is_email( $author->user_email ) ? $author->user_email : $recipient;
	}

	/**
	 * Greet returning visitors.
	 *
	 * @param string $prefix  Current prefix.
	 * @param int    $post_id Post ID.
	 * @param string $name    Visitor name.
	 * @param string $context Gate context.
	 */
	public function welcome_back( string $prefix, int $post_id, string $name, string $context ): string {
		if ( '' === $name || 'post' !== $context ) {
			return $prefix;
		}

		return $prefix . sprintf(
			'<p class="hace-welcome">%s</p>',
			/* translators: %s: visitor name. */
			esc_html( sprintf( __( 'Welcome back, %s!', 'hide-and-catch-email-pro' ), $name ) )
		);
	}
}
