<?php
/**
 * Integration tests for the T12 Contact Us page template and OOP page service.
 *
 * @package Yachtly
 */

namespace Yachtly\Tests\Integration;

use WP_UnitTestCase;
use Yachtly\Pages\Contact;

/**
 * Covers Contact getters, image validation, CF7 shortcode sanitization, strict Google Maps
 * embed URL allowlist, dynamic heading hierarchy, empty-section hiding, XSS escaping,
 * and password-protected pages.
 */
class ContactTest extends WP_UnitTestCase {

	/**
	 * Reset field filter callbacks and any temporary shortcodes between tests.
	 */
	public function tear_down() {
		remove_all_filters( 'yachtly_field_value' );
		remove_shortcode( 'contact-form-7' );
		parent::tear_down();
	}

	/**
	 * Route yachtly_field() reads to stored post meta during PHPUnit runs without SCF loaded.
	 */
	private function enable_post_meta_field_stub() {
		add_filter(
			'yachtly_field_value',
			static function ( $value, $selector, $post_id, $fallback ) {
				if ( ! $post_id ) {
					return $value;
				}
				if ( metadata_exists( 'post', (int) $post_id, (string) $selector ) ) {
					return get_post_meta( (int) $post_id, (string) $selector, true );
				}
				return $fallback;
			},
			10,
			4
		);
	}

	/**
	 * Contact::get_contents() returns typed fallbacks, validates images, emails, phones, and CF7 shortcodes.
	 */
	public function test_contact_get_contents_fallbacks_and_sanitization() {
		$service = Contact::get_instance();
		$zero    = $service->get_contents( 0 );

		$this->assertSame( '', $zero['banner_title'] );
		$this->assertSame( 0, $zero['banner_image'] );
		$this->assertSame( '', $zero['form_shortcode'] );
		$this->assertSame( '', $zero['phone_href'] );
		$this->assertSame( '', $zero['email_address'] );
		$this->assertSame( '', $zero['map_embed_url'] );

		$this->enable_post_meta_field_stub();

		$valid_img = self::factory()->attachment->create(
			array(
				'file'           => 'contact-banner.png',
				'post_mime_type' => 'image/png',
				'post_title'     => 'Contact Banner',
			)
		);
		$non_img   = self::factory()->attachment->create(
			array(
				'file'           => 'contact-doc.pdf',
				'post_mime_type' => 'application/pdf',
				'post_title'     => 'Contact PDF',
			)
		);

		$page_id = self::factory()->post->create(
			array(
				'post_type'   => 'page',
				'post_status' => 'publish',
				'post_title'  => 'Contact Us',
			)
		);

		update_post_meta( $page_id, 'contact_page_banner_image', $non_img );
		update_post_meta( $page_id, 'contact_form_heading', array( 'non-scalar' ) );
		update_post_meta( $page_id, 'contact_form_shortcode', '[gallery ids="1,2"]' );
		update_post_meta( $page_id, 'contact_email_address', 'not-an-email' );
		update_post_meta( $page_id, 'contact_phone_number', '+92 (020)-9850' );
		update_post_meta( $page_id, 'contact_map_embed_url', 'https://evil.example.com/maps/embed?pb=123' );

		$sanitized = $service->get_contents( $page_id );
		$this->assertSame( 0, $sanitized['banner_image'] );
		$this->assertSame( '', $sanitized['form_heading'] );
		$this->assertSame( '', $sanitized['form_shortcode'] );
		$this->assertSame( '', $sanitized['email_address'] );
		$this->assertSame( '+92 (020)-9850', $sanitized['phone_number'] );
		$this->assertSame( 'tel:+920209850', $sanitized['phone_href'] );
		$this->assertSame( '', $sanitized['map_embed_url'] );

		// Valid image array, valid CF7 shortcode, valid email, valid map URL.
		update_post_meta( $page_id, 'contact_page_banner_image', array( 'ID' => $valid_img ) );
		update_post_meta( $page_id, 'contact_form_shortcode', '[contact-form-7 id="42" title="Contact Us"]' );
		update_post_meta( $page_id, 'contact_email_address', 'needhelp@company.com' );
		update_post_meta( $page_id, 'contact_map_embed_url', 'https://www.google.com/maps/embed?pb=!1m18' );

		$valid = $service->get_contents( $page_id );
		$this->assertSame( $valid_img, $valid['banner_image'] );
		$this->assertSame( '[contact-form-7 id="42" title="Contact Us"]', $valid['form_shortcode'] );
		$this->assertSame( 'needhelp@company.com', $valid['email_address'] );
		$this->assertSame( 'https://www.google.com/maps/embed?pb=!1m18', $valid['map_embed_url'] );
	}

	/**
	 * Contact::sanitize_map_embed_url() strictly allowlists HTTPS Google Maps embed URLs only.
	 */
	public function test_sanitize_map_embed_url_allowlist() {
		$this->assertSame(
			'https://www.google.com/maps/embed?pb=!1m18',
			Contact::sanitize_map_embed_url( 'https://www.google.com/maps/embed?pb=!1m18' )
		);
		$this->assertSame(
			'https://google.com/maps/embed?pb=!1m18',
			Contact::sanitize_map_embed_url( 'https://google.com/maps/embed?pb=!1m18' )
		);
		$this->assertSame(
			'https://maps.google.com/maps?q=Dublin&output=embed',
			Contact::sanitize_map_embed_url( 'https://maps.google.com/maps?q=Dublin&output=embed' )
		);

		// Reject non-HTTPS, arbitrary domains, path traversal, array query params, booleans, credentials, ports, and unsafe schemes.
		$rejected = array(
			'',
			true,
			false,
			array( 'not-scalar' ),
			'//maps.google.com/maps?q=Dublin&output=embed',
			'http://maps.google.com/maps?q=Dublin&output=embed',
			'https://evil.example.com/maps/embed?pb=123',
			'https://google.com.evil.example/maps/embed?pb=123',
			'https://www.google.com/maps/embed/../place/Dublin',
			'https://www.google.com/maps/embed/%2e%2e/place/Dublin',
			'https://www.google.com/maps/embed\\..\\place/Dublin',
			'https://www.google.com/maps/embedanything?pb=123',
			'https://www.google.com/maps/place/Dublin',
			'https://maps.google.com/maps?q=Dublin',
			'https://maps.google.com/maps?q=Dublin&output[]=embed',
			'https://user:pass@www.google.com/maps/embed?pb=123',
			'https://www.google.com:8443/maps/embed?pb=123',
			'javascript:alert(1)',
			'data:text/html,<script>alert(1)</script>',
		);

		foreach ( $rejected as $candidate ) {
			$this->assertSame( '', Contact::sanitize_map_embed_url( $candidate ) );
		}
	}

	/**
	 * Contact template renders escaped form, info cards, map iframe, and dynamic heading levels.
	 */
	public function test_contact_template_renders_escaped_content_and_dynamic_headings() {
		$this->enable_post_meta_field_stub();

		add_shortcode(
			'contact-form-7',
			static function () {
				return '<form class="wpcf7-form"><p>Stub CF7 Form</p></form>';
			}
		);

		$page_id = self::factory()->post->create(
			array(
				'post_type'   => 'page',
				'post_status' => 'publish',
				'post_title'  => 'Contact Us',
			)
		);
		update_post_meta( $page_id, '_wp_page_template', Contact::TEMPLATE );
		update_post_meta( $page_id, 'contact_form_subtitle', 'Send us email' );
		update_post_meta( $page_id, 'contact_form_heading', 'Feel free <script>alert(1)</script>' );
		update_post_meta( $page_id, 'contact_form_shortcode', '[contact-form-7 id="10" title="Contact"]' );
		update_post_meta( $page_id, 'contact_info_subtitle', 'Need any help?' );
		update_post_meta( $page_id, 'contact_info_heading', 'Get in touch with us' );
		update_post_meta( $page_id, 'contact_info_text', 'Concierge <b>available</b> daily.' );
		update_post_meta( $page_id, 'contact_phone_label', 'Have any question?' );
		update_post_meta( $page_id, 'contact_phone_prefix', 'Free' );
		update_post_meta( $page_id, 'contact_phone_number', '+92 (020)-9850' );
		update_post_meta( $page_id, 'contact_email_label', 'Write email' );
		update_post_meta( $page_id, 'contact_email_address', 'needhelp@company.com' );
		update_post_meta( $page_id, 'contact_address_label', 'Visit anytime' );
		update_post_meta( $page_id, 'contact_address_text', '66 broklyn golden street. New York' );
		update_post_meta( $page_id, 'contact_map_embed_url', 'https://maps.google.com/maps?q=Dublin&output=embed' );
		update_post_meta( $page_id, 'contact_map_title', 'Yachtly Map <script>x</script>' );

		$this->go_to( get_permalink( $page_id ) );

		ob_start();
		get_template_part( 'template-parts/content', 'contact' );
		$html = (string) ob_get_clean();

		$this->assertStringContainsString( 'Stub CF7 Form', $html );
		$this->assertStringNotContainsString( '<script>', $html );
		$this->assertStringContainsString( '&lt;script&gt;alert(1)&lt;/script&gt;', $html );
		$this->assertStringContainsString( 'href="tel:+920209850"', $html );
		$this->assertStringContainsString( 'href="mailto:needhelp@company.com"', $html );
		$this->assertStringContainsString( '<h3 class="h6 mb-1">Have any question?</h3>', $html );
		$this->assertStringContainsString( 'loading="lazy"', $html );
		$this->assertStringContainsString( 'referrerpolicy="no-referrer-when-downgrade"', $html );
		$this->assertStringContainsString( 'title="Yachtly Map &lt;script&gt;x&lt;/script&gt;"', $html );

		// When info_heading is omitted, card headings adapt from h3 to h2 so heading levels are never skipped.
		update_post_meta( $page_id, 'contact_info_heading', '' );

		ob_start();
		get_template_part( 'template-parts/content', 'contact' );
		$adapted_html = (string) ob_get_clean();

		$this->assertStringContainsString( '<h2 class="h6 mb-1">Have any question?</h2>', $adapted_html );
	}

	/**
	 * Empty Contact page hides details and map sections cleanly (and renders empty_text only if set).
	 */
	public function test_contact_template_hides_empty_sections() {
		$this->enable_post_meta_field_stub();

		$page_id = self::factory()->post->create(
			array(
				'post_type'   => 'page',
				'post_status' => 'publish',
				'post_title'  => 'Empty Contact',
			)
		);
		update_post_meta( $page_id, '_wp_page_template', Contact::TEMPLATE );

		$this->go_to( get_permalink( $page_id ) );

		ob_start();
		get_template_part( 'template-parts/content', 'contact' );
		$empty_html = (string) ob_get_clean();

		$this->assertStringNotContainsString( 'yachtly-contact-page', $empty_html );
		$this->assertStringNotContainsString( 'yachtly-contact-map', $empty_html );

		update_post_meta( $page_id, 'contact_page_empty_text', 'Contact details coming soon.' );

		ob_start();
		get_template_part( 'template-parts/content', 'contact' );
		$fallback_html = (string) ob_get_clean();

		$this->assertStringContainsString( 'Contact details coming soon.', $fallback_html );
		$this->assertStringNotContainsString( 'yachtly-contact-map', $fallback_html );

		// Map-only page suppresses empty_text and renders only the map section.
		update_post_meta( $page_id, 'contact_map_embed_url', 'https://maps.google.com/maps?q=Dublin&output=embed' );

		ob_start();
		get_template_part( 'template-parts/content', 'contact' );
		$map_only_html = (string) ob_get_clean();

		$this->assertStringContainsString( 'yachtly-contact-map', $map_only_html );
		$this->assertStringNotContainsString( 'Contact details coming soon.', $map_only_html );
	}

	/**
	 * Inactive CF7 hides the form column cleanly, expands info column to col-12, handles digitless phone safely, and enqueues no unrelated scripts.
	 */
	public function test_contact_inactive_cf7_digitless_phone_and_no_unrelated_scripts() {
		$this->enable_post_meta_field_stub();
		remove_shortcode( 'contact-form-7' );

		$page_id = self::factory()->post->create(
			array(
				'post_type'   => 'page',
				'post_status' => 'publish',
				'post_title'  => 'Contact No CF7',
			)
		);
		update_post_meta( $page_id, '_wp_page_template', Contact::TEMPLATE );
		update_post_meta( $page_id, 'contact_form_heading', 'Should Stay Hidden' );
		update_post_meta( $page_id, 'contact_form_shortcode', '[contact-form-7 id="10" title="Contact"]' );
		update_post_meta( $page_id, 'contact_info_heading', 'Direct Desk' );
		update_post_meta( $page_id, 'contact_phone_number', '+++' );

		$this->go_to( get_permalink( $page_id ) );
		// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Core WordPress hook fired in integration test.
		do_action( 'wp_enqueue_scripts' );

		$this->assertFalse( wp_script_is( 'yachtly-home', 'enqueued' ) );
		$this->assertFalse( wp_script_is( 'yachtly-swiper', 'enqueued' ) );
		$this->assertFalse( wp_script_is( 'yachtly-faq', 'enqueued' ) );
		$this->assertFalse( wp_script_is( 'yachtly-testimonials', 'enqueued' ) );

		ob_start();
		get_template_part( 'template-parts/content', 'contact' );
		$html = (string) ob_get_clean();

		$this->assertStringNotContainsString( 'Should Stay Hidden', $html );
		$this->assertStringContainsString( 'class="col-12"', $html );
		$this->assertStringContainsString( 'Direct Desk', $html );
		$this->assertStringNotContainsString( 'href="tel:', $html );
		$this->assertStringContainsString( '<span class="yachtly-contact-info-value">', $html );
	}

	/**
	 * Password-protected Contact page suppresses SCF fields, banner overrides, CF7 form, info cards, and map.
	 */
	public function test_contact_template_respects_password_protection() {
		$this->enable_post_meta_field_stub();

		add_shortcode(
			'contact-form-7',
			static function () {
				return '<form class="wpcf7-form"><p>Secret CF7 Form</p></form>';
			}
		);

		$banner_img = self::factory()->attachment->create(
			array(
				'file'           => 'secret-contact-banner.png',
				'post_mime_type' => 'image/png',
				'post_title'     => 'Secret Contact Banner',
			)
		);

		$page_id = self::factory()->post->create(
			array(
				'post_type'     => 'page',
				'post_status'   => 'publish',
				'post_title'    => 'Private Contact',
				'post_password' => 'topsecret',
			)
		);
		update_post_meta( $page_id, '_wp_page_template', Contact::TEMPLATE );
		update_post_meta( $page_id, 'contact_page_banner_title', 'Secret Banner Title' );
		update_post_meta( $page_id, 'contact_page_banner_image', $banner_img );
		update_post_meta( $page_id, 'contact_form_shortcode', '[contact-form-7 id="99" title="Secret"]' );
		update_post_meta( $page_id, 'contact_email_address', 'secret@company.com' );
		update_post_meta( $page_id, 'contact_map_embed_url', 'https://maps.google.com/maps?q=Dublin&output=embed' );

		$this->go_to( get_permalink( $page_id ) );

		ob_start();
		get_template_part( 'template-parts/content', 'contact' );
		$html = (string) ob_get_clean();

		$this->assertStringContainsString( 'post_password', $html );
		$this->assertStringNotContainsString( 'Secret Banner Title', $html );
		$this->assertStringNotContainsString( 'secret-contact-banner', $html );
		$this->assertStringNotContainsString( 'Secret CF7 Form', $html );
		$this->assertStringNotContainsString( 'secret@company.com', $html );
		$this->assertStringNotContainsString( 'yachtly-contact-map', $html );
	}
}
