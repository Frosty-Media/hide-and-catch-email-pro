<?php
/**
 * Email gate form: verification key step (Pro).
 *
 * Override by copying this file to yourtheme/hide-and-catch-email/form-verify.php.
 *
 * @package HideAndCatchEmailPro
 *
 * @var array{post_id:int, gate_id:string, message:string, is_error:bool, errors:array<string, string>, submission:string, restart_url:string, action:string} $ctx
 */

defined( 'ABSPATH' ) || exit;

$hace_uid   = 'hace-' . $ctx['gate_id'];
$hace_error = (string) ( $ctx['errors']['key'] ?? '' );
?>
<form class="hace-form hace-form--verify" method="post" action="<?php echo esc_url( $ctx['action'] ); ?>">
	<p class="hace-message<?php echo $ctx['is_error'] ? ' is-error' : ''; ?>" role="status" aria-live="polite"<?php echo '' === $ctx['message'] ? ' hidden' : ''; ?>><?php echo esc_html( $ctx['message'] ); ?></p>

	<p class="hace-field">
		<label for="<?php echo esc_attr( $hace_uid ); ?>-key"><?php esc_html_e( 'Verification key', 'hide-and-catch-email-pro' ); ?></label>
		<input type="text" id="<?php echo esc_attr( $hace_uid ); ?>-key" name="hace_key" value="" autocomplete="one-time-code" autocapitalize="characters" spellcheck="false" required aria-describedby="<?php echo esc_attr( $hace_uid ); ?>-key-error"<?php echo '' !== $hace_error ? ' aria-invalid="true"' : ''; ?>>
		<span class="hace-field__error" id="<?php echo esc_attr( $hace_uid ); ?>-key-error" data-hace-error="key"<?php echo '' === $hace_error ? ' hidden' : ''; ?>><?php echo esc_html( $hace_error ); ?></span>
	</p>

	<div class="hace-hp" aria-hidden="true">
		<label for="<?php echo esc_attr( $hace_uid ); ?>-hp"><?php esc_html_e( 'Leave this field empty', 'hide-and-catch-email-pro' ); ?></label>
		<input type="text" id="<?php echo esc_attr( $hace_uid ); ?>-hp" name="hace_hp" value="" tabindex="-1" autocomplete="off">
	</div>

	<input type="hidden" name="hace_action" value="submit">
	<input type="hidden" name="hace_step" value="verify">
	<input type="hidden" name="hace_post_id" value="<?php echo esc_attr( (string) $ctx['post_id'] ); ?>">
	<input type="hidden" name="hace_gate" value="<?php echo esc_attr( $ctx['gate_id'] ); ?>">
	<input type="hidden" name="hace_submission" value="<?php echo esc_attr( $ctx['submission'] ); ?>">

	<p class="hace-actions">
		<button type="submit" class="hace-submit wp-element-button"><?php esc_html_e( 'Unlock', 'hide-and-catch-email-pro' ); ?></button>
		<a class="hace-restart" href="<?php echo esc_url( $ctx['restart_url'] ); ?>"><?php esc_html_e( 'Use a different email', 'hide-and-catch-email-pro' ); ?></a>
	</p>
</form>
