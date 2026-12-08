<?php
/**
 * Integration tests for the custom Yachtly WordPress login screen.
 *
 * @package Yachtly
 */

namespace Yachtly\Tests\Integration;

use WP_UnitTestCase;
use Yachtly\Core\Login;

/**
 * Covers Login hooks, header URL/text filters, body classes, Customizer logo/background
 * resolution, and stylesheet enqueueing on login_enqueue_scripts.
 */
class LoginTest extends WP_UnitTestCase {

	/**
	 * Reset theme mods and enqueued login styles between tests.
	 */
	public function tear_down() {
		remove_theme_mod( 'yachtly_footer_logo' );
		remove_theme_mod( 'custom_logo' );
		remove_theme_mod( 'yachtly_footer_bg_image' );
		wp_dequeue_style( Login::STYLE_HANDLE );
		wp_deregister_style( Login::STYLE_HANDLE );
		wp_dequeue_style( 'yachtly-fonts' );
		wp_deregister_style( 'yachtly-fonts' );
		parent::tear_down();
	}

	/**
	 * Login header URL points to home_url( '/' ) and header text returns site name.
	 */
	public function test_login_header_url_and_text_filters() {
		$this->assertSame( home_url( '/' ), apply_filters( 'login_headerurl', 'https://wordpress.org/' ) ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Core WordPress filter tested here.
		$this->assertSame( get_bloginfo( 'name' ), apply_filters( 'login_headertext', 'Powered by WordPress' ) ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Core WordPress filter tested here.
	}

	/**
	 * Login body classes add yachtly-login and conditionally add yachtly-login-has-logo when an image logo exists.
	 */
	public function test_login_body_class_and_logo_resolution() {
		$service = Login::get_instance();

		$classes_without_logo = $service->body_class( array( 'login' ) );
		$this->assertContains( 'yachtly-login', $classes_without_logo );
		$this->assertNotContains( 'yachtly-login-has-logo', $classes_without_logo );
		$this->assertSame( '', $service->get_logo_url() );

		// Non-image attachment is rejected cleanly.
		$pdf_id = self::factory()->attachment->create(
			array(
				'file'           => 'not-a-logo.pdf',
				'post_mime_type' => 'application/pdf',
				'post_title'     => 'Not A Logo',
			)
		);
		set_theme_mod( 'yachtly_footer_logo', $pdf_id );
		$this->assertSame( '', $service->get_logo_url() );

		// Valid image attachment resolves and adds the has-logo modifier class.
		$logo_id = self::factory()->attachment->create(
			array(
				'file'           => 'yachtly-login-logo.png',
				'post_mime_type' => 'image/png',
				'post_title'     => 'Yachtly Login Logo',
			)
		);
		set_theme_mod( 'custom_logo', $logo_id );

		$this->assertStringContainsString( 'yachtly-login-logo.png', $service->get_logo_url() );
		$classes_with_logo = $service->body_class( array( 'login' ) );
		$this->assertContains( 'yachtly-login-has-logo', $classes_with_logo );
	}

	/**
	 * Enqueue action loads self-hosted fonts and login.css with Customizer inline CSS variables.
	 */
	public function test_login_enqueue_scripts_loads_styles_and_inline_vars() {
		$logo_id = self::factory()->attachment->create(
			array(
				'file'           => 'login-brand.png',
				'post_mime_type' => 'image/png',
				'post_title'     => 'Login Brand',
			)
		);
		$bg_id   = self::factory()->attachment->create(
			array(
				'file'           => 'login-bg.png',
				'post_mime_type' => 'image/png',
				'post_title'     => 'Login BG',
			)
		);
		set_theme_mod( 'yachtly_footer_logo', $logo_id );
		set_theme_mod( 'yachtly_footer_bg_image', $bg_id );

		// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Core WordPress hook fired in integration test.
		do_action( 'login_enqueue_scripts' );

		$this->assertTrue( wp_style_is( 'yachtly-fonts', 'enqueued' ) );
		$this->assertTrue( wp_style_is( Login::STYLE_HANDLE, 'enqueued' ) );

		$inline_data = wp_styles()->get_data( Login::STYLE_HANDLE, 'after' );
		$this->assertIsArray( $inline_data );
		$inline_css = implode( "\n", $inline_data );
		$this->assertStringContainsString( '--yachtly-login-logo:', $inline_css );
		$this->assertStringContainsString( '--yachtly-login-bg:', $inline_css );
	}
}
