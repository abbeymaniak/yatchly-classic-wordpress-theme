<?php
/**
 * Integration tests for AdminCustomizer sanitizers and settings.
 *
 * @package Yachtly
 */

namespace Yachtly\Tests\Integration;

use WP_Customize_Manager;
use WP_UnitTestCase;
use Yachtly\Core\AdminCustomizer;

/**
 * Covers Customizer registration, sanitizers, and yachtly_mod().
 */
class CustomizerTest extends WP_UnitTestCase {

	/**
	 * Customizer registers expected sections and settings.
	 */
	public function test_customizer_registers_sections_and_settings() {
		require_once ABSPATH . WPINC . '/class-wp-customize-manager.php';

		$customize_manager = new WP_Customize_Manager();
		AdminCustomizer::get_instance()->register( $customize_manager );

		$this->assertNotNull( $customize_manager->get_panel( 'yachtly_theme_settings' ) );
		$this->assertNotNull( $customize_manager->get_section( 'yachtly_header' ) );
		$this->assertNotNull( $customize_manager->get_section( 'yachtly_contact' ) );
		$this->assertNotNull( $customize_manager->get_section( 'yachtly_social' ) );
		$this->assertNotNull( $customize_manager->get_section( 'yachtly_footer' ) );
		$this->assertNotNull( $customize_manager->get_section( 'yachtly_error_404' ) );

		$this->assertNotNull( $customize_manager->get_setting( 'yachtly_mobile_logo' ) );
		$this->assertNotNull( $customize_manager->get_setting( 'yachtly_footer_logo' ) );
		$this->assertNotNull( $customize_manager->get_setting( 'yachtly_footer_newsletter_shortcode' ) );
	}

	/**
	 * Phone sanitizer preserves valid punctuation and strips unsafe characters.
	 */
	public function test_sanitize_phone_strips_unsafe_characters() {
		$this->assertSame( '+1 (840) 841-25.69', AdminCustomizer::sanitize_phone( '+1 (840) 841-25.69' ) );
		$this->assertSame( '+1 840-841-2569', AdminCustomizer::sanitize_phone( 'call +1 840-841-2569 now' ) );
		$this->assertSame( '', AdminCustomizer::sanitize_phone( '<script>+18408412569</script>abc' ) );
	}

	/**
	 * Shortcode sanitizer allows valid Contact Form 7 shortcodes and rejects arbitrary input.
	 */
	public function test_sanitize_cf7_shortcode_allowlists_contact_form_7_only() {
		$valid_shortcode = '[contact-form-7 id="64" title="Footer Newsletter"]';
		$this->assertSame( $valid_shortcode, AdminCustomizer::sanitize_cf7_shortcode( $valid_shortcode ) );
		$this->assertSame( '', AdminCustomizer::sanitize_cf7_shortcode( '' ) );
		$this->assertSame( '', AdminCustomizer::sanitize_cf7_shortcode( '[gallery ids="1,2,3"]' ) );
		$this->assertSame( '', AdminCustomizer::sanitize_cf7_shortcode( '[contact-form-7 id="1"][evil]' ) );
		$this->assertSame( '', AdminCustomizer::sanitize_cf7_shortcode( '<script>alert(1)</script>' ) );
	}

	/**
	 * Theme mod getter returns registered default and updated values.
	 */
	public function test_yachtly_mod_returns_saved_value_and_default() {
		$this->assertSame( 0, yachtly_mod( 'yachtly_footer_logo' ) );

		set_theme_mod( 'yachtly_header_cta_label', 'Request Charter' );
		$this->assertSame( 'Request Charter', yachtly_mod( 'yachtly_header_cta_label' ) );
	}
}
