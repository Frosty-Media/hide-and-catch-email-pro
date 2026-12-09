<?php
/**
 * Plugin Name:       Hide & Catch Email Pro
 * Plugin URI:        https://frosty.media/plugins/wordpress-lead-generation/
 * Description:       Adds email verification, a submissions log, a submissions column and a "Hidden content" block to Hide & Catch Email.
 * Version:           2.0.0
 * Requires at least: 6.7
 * Tested up to:      7.2
 * Requires PHP:      8.3
 * Requires Plugins:  hide-and-catch-email
 * Author:            Austin Passy
 * Author URI:        https://austin.passy.co
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       hide-and-catch-email-pro
 * @package HideAndCatchEmailPro
 */

declare( strict_types = 1 );

defined( 'ABSPATH' ) || exit;

define( 'HACE_PRO_VERSION', '2.0.0' );
define( 'HACE_PRO_DIR', plugin_dir_path( __FILE__ ) );

spl_autoload_register(
	static function ( string $class_name ): void {
		$prefix = 'HideAndCatchEmailPro\\';

		if ( ! str_starts_with( $class_name, $prefix ) ) {
			return;
		}

		$file = HACE_PRO_DIR . 'src/' . str_replace( '\\', '/', substr( $class_name, strlen( $prefix ) ) ) . '.php';

		if ( is_readable( $file ) ) {
			require $file;
		}
	}
);

// The free plugin fires this once its services are ready.
add_action(
	'hace_loaded',
	static function ( \HideAndCatchEmail\Plugin $core ): void {
		( new \HideAndCatchEmailPro\Features( $core ) )->register();
	}
);

// Safety net: "Requires Plugins" checks the free plugin is active but not its version; 0.4 has no hace_loaded.
add_action(
	'admin_notices',
	static function (): void {
		if ( did_action( 'hace_loaded' ) || ! current_user_can( 'activate_plugins' ) ) {
			return;
		}
		printf(
			'<div class="notice notice-error"><p>%s</p></div>',
			esc_html__( 'Hide & Catch Email Pro needs the free Hide & Catch Email plugin, version 1.0.0 or newer. Please install, activate or update it.', 'hide-and-catch-email-pro' )
		);
	}
);
