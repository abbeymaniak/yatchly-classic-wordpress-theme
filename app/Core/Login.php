<?php
namespace Yachtly\Core;

use Yachtly\Traits\Singleton;

defined( 'ABSPATH' ) || exit;

/**
 * Custom branded WordPress login screen (wp-login.php) using theme tokens,
 * self-hosted fonts, Customizer logos, and WCAG 2.2 AA contrast & focus styles.
 */
final class Login {
	use Singleton;

	public const STYLE_HANDLE = 'yachtly-login';

	/**
	 * Register hooks.
	 */
	protected function hooks() {
		add_action( 'login_enqueue_scripts', array( $this, 'enqueue_assets' ) );
		add_filter( 'login_headerurl', array( $this, 'header_url' ) );
		add_filter( 'login_headertext', array( $this, 'header_text' ) );
		add_filter( 'login_body_class', array( $this, 'body_class' ) );
	}

	/**
	 * Enqueue self-hosted fonts and the custom login stylesheet with dynamic Customizer logo/background vars.
	 */
	public function enqueue_assets() {
		$deps = array();

		if ( is_readable( YACHTLY_DIR . '/assets/styles/fonts.css' ) ) {
			wp_enqueue_style(
				'yachtly-fonts',
				yachtly_asset_url( 'assets/styles/fonts.css' ),
				array(),
				yachtly_asset_version( 'assets/styles/fonts.css' )
			);
			$deps[] = 'yachtly-fonts';
		}

		if ( ! is_readable( YACHTLY_DIR . '/assets/styles/login.css' ) ) {
			return;
		}

		wp_enqueue_style(
			self::STYLE_HANDLE,
			yachtly_asset_url( 'assets/styles/login.css' ),
			$deps,
			yachtly_asset_version( 'assets/styles/login.css' )
		);

		$inline_vars = array();
		$logo_url    = $this->get_logo_url();
		$bg_url      = $this->get_background_url();

		if ( '' !== $logo_url ) {
			$inline_vars[] = '--yachtly-login-logo: url("' . esc_url_raw( $logo_url ) . '");';
		}

		if ( '' !== $bg_url ) {
			$inline_vars[] = '--yachtly-login-bg: url("' . esc_url_raw( $bg_url ) . '");';
		}

		if ( ! empty( $inline_vars ) ) {
			wp_add_inline_style(
				self::STYLE_HANDLE,
				'body.yachtly-login {' . implode( ' ', $inline_vars ) . '}'
			);
		}
	}

	/**
	 * Point the login logo link to the site homepage instead of wordpress.org.
	 *
	 * @return string
	 */
	public function header_url() {
		return home_url( '/' );
	}

	/**
	 * Use the site name as the login logo link text instead of "Powered by WordPress".
	 *
	 * @return string
	 */
	public function header_text() {
		$site_name = trim( (string) get_bloginfo( 'name' ) );
		return '' !== $site_name ? $site_name : __( 'Yachtly', 'yachtly' );
	}

	/**
	 * Add a scoped body class on wp-login.php (and a logo-present modifier when a Customizer logo exists).
	 *
	 * @param string[] $classes Existing login body classes.
	 * @return string[]
	 */
	public function body_class( $classes ) {
		if ( ! is_array( $classes ) ) {
			$classes = array();
		}

		$classes[] = 'yachtly-login';
		if ( '' !== $this->get_logo_url() ) {
			$classes[] = 'yachtly-login-has-logo';
		}

		return $classes;
	}

	/**
	 * Resolve a verified HTTP(S) light logo image URL from Customizer settings.
	 *
	 * Prefers the light footer logo (designed for dark navy backgrounds) and falls back to custom_logo.
	 *
	 * @return string
	 */
	public function get_logo_url() {
		$candidates = array(
			absint( get_theme_mod( 'yachtly_footer_logo', 0 ) ),
			absint( get_theme_mod( 'custom_logo', 0 ) ),
		);

		foreach ( $candidates as $attachment_id ) {
			if ( $attachment_id > 0 && wp_attachment_is_image( $attachment_id ) ) {
				$url = wp_get_attachment_image_url( $attachment_id, 'full' );
				if ( is_string( $url ) && '' !== $url ) {
					return $url;
				}
			}
		}

		return '';
	}

	/**
	 * Resolve a verified background image URL from the Customizer footer backdrop setting.
	 *
	 * @return string
	 */
	public function get_background_url() {
		$bg_id = absint( get_theme_mod( 'yachtly_footer_bg_image', 0 ) );
		if ( $bg_id > 0 && wp_attachment_is_image( $bg_id ) ) {
			$url = wp_get_attachment_image_url( $bg_id, 'yachtly-hero' );
			if ( is_string( $url ) && '' !== $url ) {
				return $url;
			}
		}

		return '';
	}
}
