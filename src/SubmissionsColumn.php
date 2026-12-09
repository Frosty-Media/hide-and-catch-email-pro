<?php
/**
 * Submissions column on the posts list (wp-admin/edit.php).
 *
 * @package HideAndCatchEmailPro
 */

declare( strict_types = 1 );

namespace HideAndCatchEmailPro;

use HideAndCatchEmail\Plugin;
use WP_Post;

defined( 'ABSPATH' ) || exit;

/**
 * Adds a count bubble, styled like the Comments column, to every public post
 * type's list table. The bubble shows verified submissions; a second red
 * bubble shows pending ones (like unapproved comments). Clicking it opens the
 * post at its submissions log.
 */
final class SubmissionsColumn {

	public const string COLUMN = 'hace_submissions';

	/**
	 * @param Plugin      $plugin      Plugin instance.
	 * @param Submissions $submissions Submission storage.
	 */
	public function __construct(
		private readonly Plugin $plugin,
		private readonly Submissions $submissions,
	) {}

	/**
	 * Hook in once the post types are registered.
	 */
	public function register(): void {
		add_action( 'admin_init', $this->hook_post_types( ... ) );
		add_action( 'admin_enqueue_scripts', $this->styles( ... ) );
	}

	/**
	 * Add the column hooks for every public post type.
	 */
	public function hook_post_types(): void {
		foreach ( get_post_types( array( 'public' => true ) ) as $post_type ) {
			if ( 'attachment' === $post_type ) {
				continue;
			}

			add_filter( "manage_{$post_type}_posts_columns", $this->add_column( ... ) );
			add_action( "manage_{$post_type}_posts_custom_column", $this->render_cell( ... ), 10, 2 );
		}
	}

	/**
	 * Insert the column just before Comments (or Date, or at the end).
	 *
	 * @param array<string, string> $columns Columns.
	 * @return array<string, string>
	 */
	public function add_column( array $columns ): array {
		$label  = __( 'Email submissions', 'hide-and-catch-email-pro' );
		$header = sprintf(
			'<span class="dashicons dashicons-email-alt" aria-hidden="true" title="%1$s"></span><span class="screen-reader-text">%1$s</span>',
			esc_attr( $label )
		);

		$before = isset( $columns['comments'] ) ? 'comments' : ( isset( $columns['date'] ) ? 'date' : null );

		if ( null === $before ) {
			return $columns + array( self::COLUMN => $header );
		}

		$result = array();
		foreach ( $columns as $key => $value ) {
			if ( $key === $before ) {
				$result[ self::COLUMN ] = $header;
			}
			$result[ $key ] = $value;
		}

		return $result;
	}

	/**
	 * Print the bubbles.
	 *
	 * @param string $column  Column id.
	 * @param int    $post_id Post ID.
	 */
	public function render_cell( string $column, int $post_id ): void {
		if ( self::COLUMN !== $column ) {
			return;
		}

		$rows     = $this->submissions->all( $post_id );
		$verified = count( array_filter( $rows, static fn ( array $row ): bool => 'active' === ( $row['activated'] ?? '' ) ) );
		$pending  = count( $rows ) - $verified;
		$post     = get_post( $post_id );

		if ( ! $rows && ! ( $post instanceof WP_Post && $this->plugin->gate->is_gated_post( $post ) ) ) {
			echo '<span aria-hidden="true">&#8212;</span><span class="screen-reader-text">' . esc_html__( 'Not gated', 'hide-and-catch-email-pro' ) . '</span>';
			return;
		}

		$link = get_edit_post_link( $post_id );
		$link = $link ? $link . '#hide-and-catch-email-pro-submissions' : '';

		$verified_text = sprintf(
			/* translators: %s: number of verified submissions. */
			_n( '%s verified submission', '%s verified submissions', $verified, 'hide-and-catch-email-pro' ),
			number_format_i18n( $verified )
		);
		$pending_text  = sprintf(
			/* translators: %s: number of pending submissions. */
			_n( '%s pending submission', '%s pending submissions', $pending, 'hide-and-catch-email-pro' ),
			number_format_i18n( $pending )
		);

		echo '<span class="hace-count-wrapper">';

		printf(
			'<%1$s class="hace-count%2$s"%3$s><span aria-hidden="true">%4$s</span><span class="screen-reader-text">%5$s</span></%1$s>',
			$link ? 'a' : 'span',
			0 === $verified ? ' hace-count--none' : '',
			$link ? ' href="' . esc_url( $link ) . '"' : '',
			esc_html( number_format_i18n( $verified ) ),
			esc_html( $verified_text )
		);

		if ( $pending > 0 ) {
			printf(
				'<%1$s class="hace-count-pending"%2$s><span aria-hidden="true">%3$s</span><span class="screen-reader-text">%4$s</span></%1$s>',
				$link ? 'a' : 'span',
				$link ? ' href="' . esc_url( $link ) . '"' : '',
				esc_html( number_format_i18n( $pending ) ),
				esc_html( $pending_text )
			);
		}

		echo '</span>';
	}

	/**
	 * Bubble styles, modelled on the core Comments column.
	 *
	 * @param string $hook_suffix Admin page.
	 */
	public function styles( string $hook_suffix ): void {
		if ( 'edit.php' !== $hook_suffix ) {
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
	content: ""; position: absolute; left: 6px; bottom: -5px; border-top: 5px solid #646970; border-right: 5px solid transparent;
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

		wp_register_style( 'hide-and-catch-email-pro-columns', false, array(), HACE_PRO_VERSION );
		wp_enqueue_style( 'hide-and-catch-email-pro-columns' );
		wp_add_inline_style( 'hide-and-catch-email-pro-columns', $css );
	}
}
