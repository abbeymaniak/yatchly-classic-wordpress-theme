<?php
/**
 * Integration test bootstrap: loads WordPress and activates the Yachtly theme.
 *
 * @package Yachtly
 */

$yachtly_tests_dir = getenv( 'WP_TESTS_DIR' );
if ( ! $yachtly_tests_dir ) {
	$yachtly_tests_dir = rtrim( sys_get_temp_dir(), '/\\' ) . '/wordpress-tests-lib';
}

// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedConstantFound -- WordPress PHPUnit test suite constant.
define( 'WP_TESTS_PHPUNIT_POLYFILLS_PATH', dirname( __DIR__, 2 ) . '/vendor/yoast/phpunit-polyfills' );

require_once $yachtly_tests_dir . '/includes/functions.php';

tests_add_filter(
	'muplugins_loaded',
	static function () {
		$theme_dir  = dirname( __DIR__, 2 );
		$theme_slug = basename( $theme_dir );
		register_theme_directory( dirname( $theme_dir ) );
		add_filter(
			'pre_option_template',
			static function () use ( $theme_slug ) {
				return $theme_slug;
			}
		);
		add_filter(
			'pre_option_stylesheet',
			static function () use ( $theme_slug ) {
				return $theme_slug;
			}
		);
	}
);

require $yachtly_tests_dir . '/includes/bootstrap.php';
