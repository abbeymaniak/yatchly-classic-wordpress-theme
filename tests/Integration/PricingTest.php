<?php
/**
 * Integration tests for the T7 Pricing page template and data class.
 *
 * @package Yachtly
 */

namespace Yachtly\Tests\Integration;

use WP_UnitTestCase;
use Yachtly\Pages\Pricing;

/**
 * Covers Pricing page getters, repeater normalization, unsafe URL suppression,
 * heading hierarchy adaptation, empty-state rendering, and password-protected pages.
 */
class PricingTest extends WP_UnitTestCase {

	/**
	 * Reset enqueued handles and field filter callbacks between tests.
	 */
	public function tear_down() {
		remove_all_filters( 'yachtly_field_value' );
		wp_dequeue_script( 'yachtly-packages' );
		wp_dequeue_script( 'yachtly-destination' );
		wp_dequeue_script( 'yachtly-yacht-details' );
		wp_dequeue_script( 'yachtly-about' );
		wp_dequeue_script( 'yachtly-home' );
		wp_dequeue_script( 'yachtly-swiper' );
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
	 * Pricing::get_contents() returns typed empty defaults for ID 0 and for an empty page.
	 */
	public function test_pricing_get_contents_returns_typed_fallbacks() {
		$zero_contents = Pricing::get_instance()->get_contents( 0 );
		$this->assertSame( '', $zero_contents['banner_title'] );
		$this->assertSame( '', $zero_contents['banner_breadcrumb'] );
		$this->assertSame( 0, $zero_contents['banner_image'] );
		$this->assertSame( array(), $zero_contents['plans'] );
		$this->assertSame( array(), $zero_contents['guarantees'] );
		$this->assertSame( '', $zero_contents['empty_text'] );

		$empty_page_id = self::factory()->post->create(
			array(
				'post_type'   => 'page',
				'post_status' => 'publish',
				'post_title'  => 'Empty Pricing',
			)
		);

		$contents = Pricing::get_instance()->get_contents( $empty_page_id );
		$this->assertSame( '', $contents['subtitle'] );
		$this->assertSame( '', $contents['title_accent'] );
		$this->assertSame( '', $contents['title_rest'] );
		$this->assertSame( array(), $contents['plans'] );
		$this->assertSame( array(), $contents['guarantees'] );
	}

	/**
	 * Pricing template does not enqueue unrelated page scripts.
	 */
	public function test_pricing_template_does_not_enqueue_unrelated_page_scripts() {
		$pricing_page_id = self::factory()->post->create(
			array(
				'post_type'   => 'page',
				'post_status' => 'publish',
				'post_title'  => 'Pricing Page',
			)
		);
		update_post_meta( $pricing_page_id, '_wp_page_template', Pricing::TEMPLATE );

		$this->go_to( get_permalink( $pricing_page_id ) );
		// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Triggering core hook in integration test.
		do_action( 'wp_enqueue_scripts' );

		$this->assertFalse( wp_script_is( 'yachtly-home', 'enqueued' ) );
		$this->assertFalse( wp_script_is( 'yachtly-about', 'enqueued' ) );
		$this->assertFalse( wp_script_is( 'yachtly-yacht-details', 'enqueued' ) );
		$this->assertFalse( wp_script_is( 'yachtly-destination', 'enqueued' ) );
		$this->assertFalse( wp_script_is( 'yachtly-packages', 'enqueued' ) );
		$this->assertFalse( wp_script_is( 'yachtly-swiper', 'enqueued' ) );
	}

	/**
	 * Rendering template-parts/content-pricing.php with empty fields hides the section cleanly.
	 */
	public function test_empty_pricing_template_hides_section_cleanly() {
		$empty_pricing_id = self::factory()->post->create(
			array(
				'post_type'   => 'page',
				'post_status' => 'publish',
				'post_title'  => 'Empty Pricing Page',
			)
		);
		update_post_meta( $empty_pricing_id, '_wp_page_template', Pricing::TEMPLATE );

		$this->go_to( get_permalink( $empty_pricing_id ) );
		ob_start();
		get_template_part( 'template-parts/content', 'pricing' );
		$rendered_html = ob_get_clean();

		$this->assertStringContainsString( 'Empty Pricing Page', $rendered_html );
		$this->assertStringNotContainsString( 'pricing-section', $rendered_html );
	}

	/**
	 * Password-protected Pricing page hides banner override/image, plans, guarantees, and empty text.
	 */
	public function test_password_protected_pricing_page_hides_plans() {
		$this->enable_post_meta_field_stub();
		$secret_banner_id = self::factory()->attachment->create(
			array(
				'post_mime_type' => 'image/jpeg',
				'post_title'     => 'Secret Banner Photo',
				'file'           => 'secret-banner.jpg',
			)
		);
		$protected_id     = self::factory()->post->create(
			array(
				'post_type'     => 'page',
				'post_status'   => 'publish',
				'post_title'    => 'Protected Pricing',
				'post_password' => 'members-only',
			)
		);
		update_post_meta( $protected_id, '_wp_page_template', Pricing::TEMPLATE );
		update_post_meta( $protected_id, 'pricing_page_banner_title', 'Secret VIP Pricing' );
		update_post_meta( $protected_id, 'pricing_page_banner_image', $secret_banner_id );
		update_post_meta( $protected_id, 'pricing_page_empty_text', 'Secret Empty Text' );
		update_post_meta(
			$protected_id,
			'pricing_page_guarantees',
			array(
				array( 'text' => 'Secret Guarantee' ),
			)
		);
		update_post_meta(
			$protected_id,
			'pricing_page_plans',
			array(
				array(
					'badge'    => 'Secret Tier',
					'price'    => '$999',
					'featured' => 1,
				),
			)
		);

		$this->go_to( get_permalink( $protected_id ) );
		ob_start();
		get_template_part( 'template-parts/content', 'pricing' );
		$rendered_html = ob_get_clean();

		$this->assertStringContainsString( 'post-password-form', $rendered_html );
		$this->assertStringContainsString( 'Protected Pricing', $rendered_html );
		$this->assertStringNotContainsString( 'Secret VIP Pricing', $rendered_html );
		$this->assertStringNotContainsString( 'secret-banner.jpg', $rendered_html );
		$this->assertStringNotContainsString( 'yachtly-banner-bg', $rendered_html );
		$this->assertStringNotContainsString( 'Secret Tier', $rendered_html );
		$this->assertStringNotContainsString( 'Secret Guarantee', $rendered_html );
		$this->assertStringNotContainsString( 'Secret Empty Text', $rendered_html );
		$this->assertStringNotContainsString( 'pricing-block-one', $rendered_html );
	}

	/**
	 * Empty-state text renders when plans are empty, invalid/non-image attachment IDs resolve to 0,
	 * and malformed non-scalar field values are normalized safely without warnings.
	 */
	public function test_pricing_empty_state_and_normalization() {
		$this->enable_post_meta_field_stub();
		$non_image_attachment = self::factory()->attachment->create(
			array(
				'post_mime_type' => 'text/plain',
				'post_title'     => 'Not An Image',
			)
		);
		$valid_image_id       = self::factory()->attachment->create(
			array(
				'post_mime_type' => 'image/png',
				'post_title'     => 'Valid Banner',
				'file'           => 'valid-banner.png',
			)
		);

		$page_id = self::factory()->post->create(
			array(
				'post_type'   => 'page',
				'post_status' => 'publish',
				'post_title'  => 'No Plans Yet',
			)
		);
		update_post_meta( $page_id, '_wp_page_template', Pricing::TEMPLATE );
		update_post_meta( $page_id, 'pricing_page_banner_image', $non_image_attachment );
		update_post_meta( $page_id, 'pricing_page_subtitle', array( 'corrupted-array' ) );
		update_post_meta( $page_id, 'pricing_page_empty_text', 'Custom pricing plans coming soon.' );
		update_post_meta(
			$page_id,
			'pricing_page_plans',
			array(
				array(
					'category' => array( 'bad-array' ),
					'badge'    => '   ',
					'price'    => '',
					'features' => array( 'not-a-string' ),
				),
				'invalid-non-array-row',
			)
		);
		update_post_meta(
			$page_id,
			'pricing_page_guarantees',
			array(
				array( 'text' => array( 'bad' ) ),
				array( 'text' => '   ' ),
				array( 'text' => 'No Hidden Fees' ),
			)
		);

		$contents = Pricing::get_instance()->get_contents( $page_id );
		$this->assertSame( 0, $contents['banner_image'] );
		$this->assertSame( '', $contents['subtitle'] );
		$this->assertSame( array(), $contents['plans'] );
		$this->assertSame( array( 'No Hidden Fees' ), $contents['guarantees'] );

		// Valid image attachment ID passes validation.
		update_post_meta( $page_id, 'pricing_page_banner_image', $valid_image_id );
		$valid_contents = Pricing::get_instance()->get_contents( $page_id );
		$this->assertSame( $valid_image_id, $valid_contents['banner_image'] );

		// Array stored as banner image resolves to 0 (not 1).
		update_post_meta( $page_id, 'pricing_page_banner_image', array( $valid_image_id ) );
		$corrupt_banner_contents = Pricing::get_instance()->get_contents( $page_id );
		$this->assertSame( 0, $corrupt_banner_contents['banner_image'] );

		$this->go_to( get_permalink( $page_id ) );
		ob_start();
		get_template_part( 'template-parts/content', 'pricing' );
		$rendered_html = ob_get_clean();

		$this->assertStringContainsString( 'yachtly-empty-state', $rendered_html );
		$this->assertStringContainsString( 'Custom pricing plans coming soon.', $rendered_html );
		$this->assertStringContainsString( 'No Hidden Fees', $rendered_html );
	}

	/**
	 * Populated plans render h2 plan badges when no section heading is set, escape XSS,
	 * disambiguate identical CTA text (skipping duplication when badge is already in title),
	 * handle same-tab vs new-tab links, and suppress javascript:/data: URLs.
	 */
	public function test_populated_pricing_plans_escaping_and_disambiguation() {
		$this->enable_post_meta_field_stub();
		$page_id = self::factory()->post->create(
			array(
				'post_type'   => 'page',
				'post_status' => 'publish',
				'post_title'  => 'Pricing',
			)
		);
		update_post_meta( $page_id, '_wp_page_template', Pricing::TEMPLATE );
		update_post_meta(
			$page_id,
			'pricing_page_plans',
			array(
				array(
					'category' => 'Luxury Yacht',
					'badge'    => 'Premium <script>alert(1)</script> Package',
					'price'    => '$450',
					'caption'  => 'Per visit',
					'savings'  => 'Save 35%',
					'featured' => 1,
					'features' => "5 Hours Private Yacht Tour\n\nGourmet Dining Included",
					'button'   => array(
						'url'    => 'https://example.com/book-premium',
						'title'  => 'Select Plan',
						'target' => '_blank',
					),
				),
				array(
					'category' => 'Luxury Yacht',
					'badge'    => 'VIP Luxury',
					'price'    => '$120',
					'featured' => 0,
					'features' => 'Private Chef',
					'button'   => array(
						'url'    => 'https://example.com/book-vip',
						'title'  => 'Choose vip luxury now',
						'target' => '',
					),
				),
				array(
					'category' => 'Luxury Yacht',
					'badge'    => 'Unsafe Javascript Plan',
					'price'    => '$170',
					'featured' => 0,
					'features' => 'Unlimited Food',
					'button'   => array(
						'url'    => 'javascript:alert(1)',
						'title'  => 'Select Plan',
						'target' => '',
					),
				),
				array(
					'category' => 'Luxury Yacht',
					'badge'    => 'Unsafe Data Plan',
					'price'    => '$190',
					'featured' => 0,
					'features' => 'Ocean Views',
					'button'   => array(
						'url'    => 'data:text/html,<script>alert(1)</script>',
						'title'  => 'Select Plan',
						'target' => '',
					),
				),
			)
		);

		$this->go_to( get_permalink( $page_id ) );
		ob_start();
		get_template_part( 'template-parts/content', 'pricing' );
		$rendered_html = ob_get_clean();

		$this->assertStringContainsString( '<h2 class="h5 plan-badge">', $rendered_html );
		$this->assertStringContainsString( 'pricing-block-one active', $rendered_html );
		$this->assertStringContainsString( '$450', $rendered_html );
		$this->assertStringContainsString( '5 Hours Private Yacht Tour', $rendered_html );
		$this->assertSame( 1, substr_count( $rendered_html, 'rel="noopener noreferrer"' ) );
		$this->assertSame( 1, substr_count( $rendered_html, '(opens in a new tab)' ) );
		$this->assertStringContainsString( '<span class="screen-reader-text"> — Premium &lt;script&gt;alert(1)&lt;/script&gt; Package</span>', $rendered_html );
		$this->assertStringContainsString( 'Choose vip luxury now', $rendered_html );
		$this->assertStringNotContainsString( ' — VIP Luxury', $rendered_html );
		$this->assertStringNotContainsString( '<script>alert(1)</script>', $rendered_html );
		$this->assertStringNotContainsString( 'javascript:', $rendered_html );
		$this->assertStringNotContainsString( 'data:text/html', $rendered_html );
		$this->assertStringNotContainsString( 'href=""', $rendered_html );
	}

	/**
	 * When an optional section heading is populated, plan badges step down cleanly to h3 under h2.
	 */
	public function test_optional_section_heading_steps_plan_headings_to_h3() {
		$this->enable_post_meta_field_stub();
		$page_id = self::factory()->post->create(
			array(
				'post_type'   => 'page',
				'post_status' => 'publish',
				'post_title'  => 'Charter Pricing',
			)
		);
		update_post_meta( $page_id, '_wp_page_template', Pricing::TEMPLATE );
		update_post_meta( $page_id, 'pricing_page_subtitle', 'PRICING' );
		update_post_meta( $page_id, 'pricing_page_title_accent', 'Transparent' );
		update_post_meta( $page_id, 'pricing_page_title_rest', 'Charter Rates' );
		update_post_meta(
			$page_id,
			'pricing_page_plans',
			array(
				array(
					'badge' => 'VIP Luxury Package',
					'price' => '$120',
				),
			)
		);

		$this->go_to( get_permalink( $page_id ) );
		ob_start();
		get_template_part( 'template-parts/content', 'pricing' );
		$rendered_html = ob_get_clean();

		$this->assertStringContainsString( 'aria-labelledby="yachtly-pricing-heading"', $rendered_html );
		$this->assertStringContainsString( '<h2 id="yachtly-pricing-heading" class="title split-title">', $rendered_html );
		$this->assertStringContainsString( '<h3 class="h5 plan-badge">', $rendered_html );
	}
}
