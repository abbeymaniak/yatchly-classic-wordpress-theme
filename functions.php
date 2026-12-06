<?php
/**
 * Theme bootstrap. Keep this file thin.
 *
 * @package Yachtly
 */

defined( 'ABSPATH' ) || exit;

define( 'YACHTLY_VERSION', '1.0.0' );
define( 'YACHTLY_DIR', get_template_directory() );
define( 'YACHTLY_URI', get_template_directory_uri() );

// Fallback autoloader: the site stays up if vendor/ is missing.
if ( is_readable( YACHTLY_DIR . '/vendor/autoload.php' ) ) {
	require YACHTLY_DIR . '/vendor/autoload.php';
} else {
	spl_autoload_register(
		static function ( $class_name ) {
			$prefix = 'Yachtly\\';
			if ( 0 !== strpos( $class_name, $prefix ) ) {
				return;
			}
			$file = YACHTLY_DIR . '/app/' . str_replace( '\\', '/', substr( $class_name, strlen( $prefix ) ) ) . '.php';
			if ( is_readable( $file ) ) {
				require $file;
			}
		}
	);
}

require YACHTLY_DIR . '/app/Helpers/helpers.php';
require YACHTLY_DIR . '/inc/define-paths.php';
require YACHTLY_DIR . '/inc/template-tags.php';
require YACHTLY_DIR . '/inc/template-functions.php';

Yachtly\Core\Core::get_instance();
Yachtly\PostTypes\Init::init();
Yachtly\Pages\Init::init();
Yachtly\Classes\Init::init();
