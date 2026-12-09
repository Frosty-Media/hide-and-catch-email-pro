<?php
/**
 * Submissions log on the post edit screen.
 *
 * @package HideAndCatchEmailPro
 */

declare( strict_types = 1 );

namespace HideAndCatchEmailPro;

use HideAndCatchEmail\Plugin;
use WP_Post;

defined( 'ABSPATH' ) || exit;

/**
 * Lists who asked to view the post and lets editors delete entries.
 */
final class SubmissionsMetaBox {

	public const string NONCE = 'hace_delete_submissions';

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
		add_action( 'add_meta_boxes', $this->add( ... ), 10, 2 );
		add_action( 'save_post', $this->save( ... ), 10, 2 );
	}

	/**
	 * Show the box on gated posts and on any post that already has submissions.
	 *
	 * @param string $post_type Post type.
	 * @param mixed  $post      Post.
	 */
	public function add( string $post_type, mixed $post ): void {
		if ( ! $post instanceof WP_Post || ! is_post_type_viewable( $post_type ) ) {
			return;
		}

		if ( ! $this->plugin->gate->is_gated_post( $post ) && ! $this->submissions->all( $post->ID ) ) {
			return;
		}

		add_meta_box(
			'hide-and-catch-email-pro-submissions',
			__( 'Hide & Catch Email Submissions', 'hide-and-catch-email-pro' ),
			$this->render( ... ),
			$post_type,
			'normal'
		);
	}

	/**
	 * Render the table.
	 *
	 * @param WP_Post $post Post.
	 */
	public function render( WP_Post $post ): void {
		$rows = $this->submissions->all( $post->ID );

		wp_nonce_field( self::NONCE, '_hace_submissions_nonce' );

		if ( ! $rows ) {
			printf( '<p>%s</p>', esc_html__( 'Nobody has asked to view this content yet.', 'hide-and-catch-email-pro' ) );
			return;
		}

		$verified = count( array_filter( $rows, static fn ( array $row ): bool => 'active' === ( $row['activated'] ?? '' ) ) );

		printf(
			'<p>%s</p>',
			esc_html(
				sprintf(
					/* translators: 1: total submissions, 2: verified submissions. */
					_n( '%1$d request, %2$d verified.', '%1$d requests, %2$d verified.', count( $rows ), 'hide-and-catch-email-pro' ),
					count( $rows ),
					$verified
				)
			)
		);
		?>
		<table class="widefat striped">
			<thead>
				<tr>
					<th scope="col"><?php esc_html_e( 'Status', 'hide-and-catch-email-pro' ); ?></th>
					<th scope="col"><?php esc_html_e( 'Date', 'hide-and-catch-email-pro' ); ?></th>
					<th scope="col"><?php esc_html_e( 'Name', 'hide-and-catch-email-pro' ); ?></th>
					<th scope="col"><?php esc_html_e( 'Email', 'hide-and-catch-email-pro' ); ?></th>
					<th scope="col"><?php esc_html_e( 'Message', 'hide-and-catch-email-pro' ); ?></th>
					<td class="check-column" style="padding:8px 10px"><span class="screen-reader-text"><?php esc_html_e( 'Delete', 'hide-and-catch-email-pro' ); ?></span><span aria-hidden="true" class="dashicons dashicons-trash"></span></td>
				</tr>
			</thead>
			<tbody>
				<?php foreach ( $rows as $row ) : ?>
					<?php
					$hace_active = 'active' === ( $row['activated'] ?? '' );
					$hace_date   = isset( $row['created'] )
						? wp_date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), (int) $row['created'] )
						: (string) ( $row['date'] ?? '' );
					$hace_fp     = $this->submissions->fingerprint( $row );
					?>
					<tr>
						<td>
							<?php if ( $hace_active ) : ?>
								<span style="color:#008a20"><span aria-hidden="true">&#10003;</span> <?php esc_html_e( 'Verified', 'hide-and-catch-email-pro' ); ?></span>
							<?php else : ?>
								<span style="color:#996800"><?php esc_html_e( 'Pending', 'hide-and-catch-email-pro' ); ?></span>
							<?php endif; ?>
						</td>
						<td><?php echo esc_html( (string) $hace_date ); ?></td>
						<td><?php echo esc_html( (string) ( $row['name'] ?? '' ) ); ?></td>
						<td><a href="<?php echo esc_url( 'mailto:' . sanitize_email( (string) ( $row['email'] ?? '' ) ) ); ?>"><?php echo esc_html( (string) ( $row['email'] ?? '' ) ); ?></a></td>
						<td><?php echo nl2br( esc_html( (string) ( $row['message'] ?? '' ) ) ); ?></td>
						<th scope="row" class="check-column" style="padding:8px 10px">
							<label class="screen-reader-text" for="hace-del-<?php echo esc_attr( $hace_fp ); ?>"><?php esc_html_e( 'Delete this submission', 'hide-and-catch-email-pro' ); ?></label>
							<input type="checkbox" id="hace-del-<?php echo esc_attr( $hace_fp ); ?>" name="hace_delete_submissions[]" value="<?php echo esc_attr( $hace_fp ); ?>">
						</th>
					</tr>
				<?php endforeach; ?>
			</tbody>
		</table>
		<p class="description"><?php esc_html_e( 'Tick submissions and update the post to delete them.', 'hide-and-catch-email-pro' ); ?></p>
		<?php
	}

	/**
	 * Delete ticked submissions.
	 *
	 * @param int     $post_id Post ID.
	 * @param WP_Post $post    Post.
	 */
	public function save( int $post_id, WP_Post $post ): void {
		if (
			empty( $_POST['hace_delete_submissions'] )
			|| ! isset( $_POST['_hace_submissions_nonce'] )
			|| ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['_hace_submissions_nonce'] ) ), self::NONCE )
			|| wp_is_post_revision( $post_id )
			|| ! current_user_can( 'edit_post', $post_id )
		) {
			return;
		}

		$fingerprints = array_map( 'sanitize_key', (array) wp_unslash( $_POST['hace_delete_submissions'] ) ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Sanitized by sanitize_key.

		$this->submissions->delete( $post_id, $fingerprints );
	}
}
