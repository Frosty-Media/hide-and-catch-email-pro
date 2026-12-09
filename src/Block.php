<?php
/**
 * "Hidden content" block.
 *
 * @package HideAndCatchEmailPro
 */

declare( strict_types = 1 );

namespace HideAndCatchEmailPro;

use WP_Post;

defined( 'ABSPATH' ) || exit;

/**
 * Registers the hace/gate block from block.json. The block wraps inner blocks
 * and renders them through the free plugin's Gate, like whole-post hiding. No build step is
 * needed: the editor script uses the wp.* globals directly.
 */
final class Block {

	public const string NAME = 'hace/gate';

	/**
	 * Hook in.
	 */
	public function register(): void {
		add_action( 'init', $this->register_block( ... ) );
		add_filter( 'hace_is_gated_post', $this->is_gated( ... ), 10, 2 );
	}

	/**
	 * Register the block type and its script translations.
	 */
	public function register_block(): void {
		$type = register_block_type( HACE_PRO_DIR . 'blocks/gate' );

		if ( $type && ! empty( $type->editor_script_handles ) ) {
			foreach ( $type->editor_script_handles as $handle ) {
				wp_set_script_translations( $handle, 'hide-and-catch-email-pro' );
			}
		}
	}

	/**
	 * Posts containing the block accept submissions.
	 *
	 * @param bool    $gated Current state.
	 * @param WP_Post $post  Post.
	 */
	public function is_gated( bool $gated, WP_Post $post ): bool {
		return $gated || has_block( self::NAME, $post );
	}
}
