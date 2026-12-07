<?php
/**
 * Integration tests for the T9 Testimonials page template, OOP page service, and Testimonial CPT.
 *
 * @package Yachtly
 */

namespace Yachtly\Tests\Integration;

use WP_UnitTestCase;
use Yachtly\Pages\Testimonials;
use Yachtly\PostTypes\Testimonial;

/**
 * Covers Testimonials getters, CPT filtering & rating clamping, conditional script enqueueing,
 * native carousel markup, empty-state hiding, XSS escaping, and password-protected pages.
 */
class TestimonialsTest extends WP_UnitTestCase {

	/**
	 * Reset enqueued handles and field filter callbacks between tests.
	 */
	public function tear_down() {
		remove_all_filters( 'yachtly_field_value' );
		wp_dequeue_script( 'yachtly-testimonials' );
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
	 * Testimonials::get_contents() returns typed fallbacks, clamps stars/max_items, and validates images.
	 */
	public function test_testimonials_get_contents_fallbacks_clamping_and_image_validation() {
		$service = Testimonials::get_instance();
		$zero    = $service->get_contents( 0 );

		$this->assertSame( '', $zero['banner_title'] );
		$this->assertSame( 0, $zero['banner_image'] );
		$this->assertSame( 5, $zero['rating_stars'] );
		$this->assertSame( 6, $zero['max_items'] );
		$this->assertSame( 0, $zero['feature_image'] );

		$this->enable_post_meta_field_stub();

		$valid_img = self::factory()->attachment->create(
			array(
				'file'           => 'testimonial-banner.png',
				'post_mime_type' => 'image/png',
				'post_title'     => 'Testimonial Banner',
			)
		);
		$non_img   = self::factory()->attachment->create(
			array(
				'file'           => 'testimonial-doc.pdf',
				'post_mime_type' => 'application/pdf',
				'post_title'     => 'Testimonial PDF',
			)
		);

		$page_id = self::factory()->post->create(
			array(
				'post_type'   => 'page',
				'post_status' => 'publish',
				'post_title'  => 'Testimonials',
			)
		);

		update_post_meta( $page_id, 'testimonials_page_banner_image', $non_img );
		update_post_meta( $page_id, 'testimonials_page_feature_image', array( 'ID' => $valid_img ) );
		update_post_meta( $page_id, 'testimonials_page_rating_stars', 12 );
		update_post_meta( $page_id, 'testimonials_page_max_items', 50 );
		update_post_meta( $page_id, 'testimonials_page_subtitle', array( 'invalid' ) );

		$clamped = $service->get_contents( $page_id );
		$this->assertSame( 0, $clamped['banner_image'] );
		$this->assertSame( $valid_img, $clamped['feature_image'] );
		$this->assertSame( 5, $clamped['rating_stars'] );
		$this->assertSame( 24, $clamped['max_items'] );
		$this->assertSame( '', $clamped['subtitle'] );

		update_post_meta( $page_id, 'testimonials_page_banner_image', $valid_img );
		update_post_meta( $page_id, 'testimonials_page_rating_stars', -3 );
		update_post_meta( $page_id, 'testimonials_page_max_items', -5 );

		$min_clamped = $service->get_contents( $page_id );
		$this->assertSame( $valid_img, $min_clamped['banner_image'] );
		$this->assertSame( 1, $min_clamped['rating_stars'] );
		$this->assertSame( 6, $min_clamped['max_items'] );
	}

	/**
	 * Testimonial CPT excludes drafts/passworded/empty posts and clamps star ratings to 1..5.
	 */
	public function test_testimonial_cpt_queries_exclude_drafts_passwords_and_clamp_ratings() {
		$this->enable_post_meta_field_stub();
		$this->assertTrue( post_type_exists( Testimonial::POST_TYPE ) );

		$avatar = self::factory()->attachment->create(
			array(
				'file'           => 'reviewer.png',
				'post_mime_type' => 'image/png',
				'post_title'     => 'Reviewer Avatar',
			)
		);

		$t1 = self::factory()->post->create(
			array(
				'post_type'   => Testimonial::POST_TYPE,
				'post_status' => 'publish',
				'post_title'  => 'Theresa Webb',
				'menu_order'  => 1,
			)
		);
		set_post_thumbnail( $t1, $avatar );
		update_post_meta( $t1, 'testimonial_quote', 'Wonderful charter!' );
		update_post_meta( $t1, 'testimonial_author_role', 'Project Manager' );
		update_post_meta( $t1, 'testimonial_rating', 4 );

		$non_img = self::factory()->attachment->create(
			array(
				'file'           => 'reviewer-doc.txt',
				'post_mime_type' => 'text/plain',
				'post_title'     => 'Non-Image Avatar',
			)
		);

		$t2 = self::factory()->post->create(
			array(
				'post_type'   => Testimonial::POST_TYPE,
				'post_status' => 'publish',
				'post_title'  => 'Default Five Star',
				'menu_order'  => 2,
			)
		);
		set_post_thumbnail( $t2, $non_img );
		update_post_meta( $t2, 'testimonial_quote', 'Top notch service.' );
		update_post_meta( $t2, 'testimonial_rating', 99 );

		$t3 = self::factory()->post->create(
			array(
				'post_type'   => Testimonial::POST_TYPE,
				'post_status' => 'publish',
				'post_title'  => '   ',
				'menu_order'  => 3,
			)
		);
		update_post_meta( $t3, 'testimonial_quote', 'Quote-only verified review.' );

		// Draft, password-protected, and completely empty items must be omitted.
		self::factory()->post->create(
			array(
				'post_type'   => Testimonial::POST_TYPE,
				'post_status' => 'draft',
				'post_title'  => 'Draft Guest',
			)
		);
		self::factory()->post->create(
			array(
				'post_type'     => Testimonial::POST_TYPE,
				'post_status'   => 'publish',
				'post_title'    => 'Secret Guest',
				'post_password' => 'hidden',
			)
		);
		self::factory()->post->create(
			array(
				'post_type'   => Testimonial::POST_TYPE,
				'post_status' => 'publish',
				'post_title'  => '   ',
				'menu_order'  => 10,
			)
		);

		$items = Testimonial::get_instance()->get_testimonials( 10 );
		$this->assertCount( 3, $items );
		$this->assertSame( $t1, $items[0]['id'] );
		$this->assertSame( 4, $items[0]['rating'] );
		$this->assertSame( $avatar, $items[0]['avatar_id'] );
		$this->assertSame( $t2, $items[1]['id'] );
		$this->assertSame( 5, $items[1]['rating'] );
		$this->assertSame( 0, $items[1]['avatar_id'] );
		$this->assertSame( $t3, $items[2]['id'] );
		$this->assertSame( 'Quote-only verified review.', $items[2]['quote'] );

		$limited = Testimonial::get_instance()->get_testimonials( 1 );
		$this->assertCount( 1, $limited );
		$this->assertSame( $t1, $limited[0]['id'] );
	}

	/**
	 * Script testimonials.js loads only on unlocked template-testimonials.php pages and never loads Swiper.
	 */
	public function test_testimonials_script_enqueued_only_on_unlocked_template() {
		$page_id = self::factory()->post->create(
			array(
				'post_type'   => 'page',
				'post_status' => 'publish',
				'post_title'  => 'Testimonials',
			)
		);
		update_post_meta( $page_id, '_wp_page_template', Testimonials::TEMPLATE );

		$this->go_to( get_permalink( $page_id ) );
		// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Core WordPress hook fired in integration test.
		do_action( 'wp_enqueue_scripts' );

		$this->assertTrue( wp_script_is( 'yachtly-testimonials', 'enqueued' ) );
		$this->assertFalse( wp_script_is( 'yachtly-swiper', 'enqueued' ) );
		$this->assertFalse( wp_script_is( 'yachtly-home', 'enqueued' ) );

		// Password-protected Testimonials page must not enqueue testimonials.js.
		wp_dequeue_script( 'yachtly-testimonials' );
		wp_update_post(
			array(
				'ID'            => $page_id,
				'post_password' => 'locked',
			)
		);
		$this->go_to( get_permalink( $page_id ) );
		// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Core WordPress hook fired in integration test.
		do_action( 'wp_enqueue_scripts' );

		$this->assertFalse( wp_script_is( 'yachtly-testimonials', 'enqueued' ) );

		// Regular non-template page does not enqueue testimonials.js.
		$other_page_id = self::factory()->post->create(
			array(
				'post_type'   => 'page',
				'post_status' => 'publish',
				'post_title'  => 'Regular Page',
			)
		);
		$this->go_to( get_permalink( $other_page_id ) );
		// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Core WordPress hook fired in integration test.
		do_action( 'wp_enqueue_scripts' );

		$this->assertFalse( wp_script_is( 'yachtly-testimonials', 'enqueued' ) );
	}

	/**
	 * Testimonials template hides completely when empty, escapes XSS, omits controls for 1 slide,
	 * and renders accessible carousel semantics for multiple reviews.
	 */
	public function test_testimonials_template_rendering_empty_hiding_and_xss_escaping() {
		$this->enable_post_meta_field_stub();

		$page_id = self::factory()->post->create(
			array(
				'post_type'   => 'page',
				'post_status' => 'publish',
				'post_title'  => 'Testimonials',
			)
		);
		update_post_meta( $page_id, '_wp_page_template', Testimonials::TEMPLATE );

		$this->go_to( get_permalink( $page_id ) );
		ob_start();
		get_template_part( 'template-parts/content', 'testimonials' );
		$empty_html = ob_get_clean();

		$this->assertStringContainsString( 'Testimonials', $empty_html );
		$this->assertStringNotContainsString( 'yachtly-testimonials-page', $empty_html );

		// Empty state text renders cleanly and escapes XSS.
		update_post_meta( $page_id, 'testimonials_page_empty_text', 'No reviews <script>alert(1)</script>' );
		ob_start();
		get_template_part( 'template-parts/content', 'testimonials' );
		$fallback_html = ob_get_clean();

		$this->assertStringContainsString( 'yachtly-empty-state', $fallback_html );
		$this->assertStringNotContainsString( '<script>alert(1)</script>', $fallback_html );

		// Single review hides Prev/Next buttons and markers cleanly and escapes XSS across all fields.
		update_post_meta( $page_id, 'testimonials_page_banner_title', 'Reviews <script>alert("b")</script>' );
		update_post_meta( $page_id, 'testimonials_page_title_accent', 'Stories <svg onload=alert(1)>' );
		update_post_meta( $page_id, 'testimonials_page_rating_note', 'Verified <b>bold</b>' );

		$t1 = self::factory()->post->create(
			array(
				'post_type'   => Testimonial::POST_TYPE,
				'post_status' => 'publish',
				'post_title'  => 'Theresa Webb',
				'menu_order'  => 1,
			)
		);
		update_post_meta( $t1, 'testimonial_quote', 'Great voyage <img src=x onerror=alert(1)>' );
		update_post_meta( $t1, 'testimonial_author_role', 'Project Manager <script>alert("r")</script>' );
		update_post_meta( $t1, 'testimonial_rating', 4 );

		ob_start();
		get_template_part( 'template-parts/content', 'testimonials' );
		$single_html = ob_get_clean();

		$this->assertStringContainsString( 'Theresa Webb', $single_html );
		$this->assertStringContainsString( 'Rated 4 out of 5 stars', $single_html );
		$this->assertStringNotContainsString( '<img src=x onerror=alert(1)>', $single_html );
		$this->assertStringNotContainsString( '<script>alert("b")</script>', $single_html );
		$this->assertStringNotContainsString( '<svg onload=alert(1)>', $single_html );
		$this->assertStringNotContainsString( '<b>bold</b>', $single_html );
		$this->assertStringNotContainsString( '<script>alert("r")</script>', $single_html );
		$this->assertStringNotContainsString( 'data-carousel-prev', $single_html );
		$this->assertStringNotContainsString( 'data-carousel-markers', $single_html );

		// Adding a second review activates carousel navigation, markers, and polite status region.
		$t2 = self::factory()->post->create(
			array(
				'post_type'   => Testimonial::POST_TYPE,
				'post_status' => 'publish',
				'post_title'  => 'Daniel Bennett',
				'menu_order'  => 2,
			)
		);
		update_post_meta( $t2, 'testimonial_quote', 'Impeccable crew and yacht.' );
		update_post_meta( $t2, 'testimonial_rating', 5 );

		ob_start();
		get_template_part( 'template-parts/content', 'testimonials' );
		$multi_html = ob_get_clean();

		$this->assertStringContainsString( 'aria-roledescription="carousel"', $multi_html );
		$this->assertStringContainsString( 'aria-label="1 of 2"', $multi_html );
		$this->assertStringContainsString( 'aria-label="2 of 2"', $multi_html );
		$this->assertStringContainsString( 'data-carousel-prev', $multi_html );
		$this->assertStringContainsString( 'data-carousel-next', $multi_html );
		$this->assertStringContainsString( 'data-carousel-markers', $multi_html );
		$this->assertStringContainsString( 'role="status"', $multi_html );
	}

	/**
	 * Password-protected Testimonials page suppresses banner image, rating, and quotes.
	 */
	public function test_testimonials_password_protected_suppresses_banner_image_and_reviews() {
		$this->enable_post_meta_field_stub();

		$banner_img = self::factory()->attachment->create(
			array(
				'file'           => 'secret-testi-banner.png',
				'post_mime_type' => 'image/png',
				'post_title'     => 'Secret Banner',
			)
		);
		$t1         = self::factory()->post->create(
			array(
				'post_type'   => Testimonial::POST_TYPE,
				'post_status' => 'publish',
				'post_title'  => 'Private Reviewer',
			)
		);
		update_post_meta( $t1, 'testimonial_quote', 'Confidential VIP review.' );

		$page_id = self::factory()->post->create(
			array(
				'post_type'     => 'page',
				'post_status'   => 'publish',
				'post_title'    => 'Private Reviews',
				'post_password' => 'secret123',
			)
		);
		update_post_meta( $page_id, '_wp_page_template', Testimonials::TEMPLATE );
		update_post_meta( $page_id, 'testimonials_page_banner_title', 'Leaked Custom Banner' );
		update_post_meta( $page_id, 'testimonials_page_banner_image', $banner_img );
		update_post_meta( $page_id, 'testimonials_page_rating_score', '4.9' );

		$this->go_to( get_permalink( $page_id ) );
		ob_start();
		get_template_part( 'template-parts/content', 'testimonials' );
		$html = ob_get_clean();

		$this->assertStringContainsString( 'post-password-form', $html );
		$this->assertStringNotContainsString( 'Leaked Custom Banner', $html );
		$this->assertStringNotContainsString( 'yachtly-banner-bg', $html );
		$this->assertStringNotContainsString( 'Confidential VIP review.', $html );
		$this->assertStringNotContainsString( '4.9', $html );
	}
}
