<?php
/**
 * Integration tests for T4 Yachts listing page and single yacht details.
 *
 * @package Yachtly
 */

namespace Yachtly\Tests\Integration;

use WP_UnitTestCase;
use Yachtly\Pages\Yachts;
use Yachtly\PostTypes\Yacht;

/**
 * Covers Yachts listing/single getters, pagination, related queries, conditional scripts,
 * shortcode sanitization, and empty-state rendering.
 */
class YachtsTest extends WP_UnitTestCase {

	/**
	 * Reset enqueued handles between tests so script state does not leak across test classes.
	 */
	public function tear_down() {
		wp_dequeue_script( 'yachtly-yacht-details' );
		wp_dequeue_script( 'yachtly-about' );
		wp_dequeue_script( 'yachtly-home' );
		wp_dequeue_script( 'yachtly-swiper' );
		Yachts::get_instance()->reset_cache();
		parent::tear_down();
	}

	/**
	 * Yachts::get_contents() returns typed empty defaults for ID 0 and for an empty page.
	 */
	public function test_yachts_get_contents_returns_typed_fallbacks() {
		$zero_contents = Yachts::get_instance()->get_contents( 0 );
		$this->assertSame( '', $zero_contents['banner_title'] );
		$this->assertSame( 0, $zero_contents['banner_image'] );
		$this->assertSame( 9, $zero_contents['per_page'] );
		$this->assertSame( '', $zero_contents['empty_text'] );

		$empty_page_id = self::factory()->post->create(
			array(
				'post_type'   => 'page',
				'post_status' => 'publish',
				'post_title'  => 'Yachts Empty',
			)
		);

		$contents = Yachts::get_instance()->get_contents( $empty_page_id );
		$this->assertSame( '', $contents['banner_title'] );
		$this->assertSame( '', $contents['section_subtitle'] );
		$this->assertSame( 9, $contents['per_page'] );
	}

	/**
	 * Yacht::get_paginated_yachts() paginates published yachts and enforces bounds.
	 */
	public function test_yacht_paginated_query_and_bounds() {
		for ( $index = 1; $index <= 5; $index++ ) {
			self::factory()->post->create(
				array(
					'post_type'   => Yacht::POST_TYPE,
					'post_status' => 'publish',
					'post_title'  => 'Paginated Yacht ' . $index,
					'menu_order'  => $index,
				)
			);
		}

		$page_one = Yacht::get_instance()->get_paginated_yachts( 1, 2 );
		$this->assertCount( 2, $page_one['items'] );
		$this->assertSame( 3, $page_one['max_num_pages'] );
		$this->assertSame( 5, $page_one['total'] );
		$this->assertSame( 1, $page_one['current_page'] );
		$this->assertSame( 'Paginated Yacht 1', $page_one['items'][0]['title'] );

		$page_three = Yacht::get_instance()->get_paginated_yachts( 3, 2 );
		$this->assertCount( 1, $page_three['items'] );
		$this->assertSame( 'Paginated Yacht 5', $page_three['items'][0]['title'] );
	}

	/**
	 * Yacht::get_related_yachts() excludes the current yacht ID and respects the limit.
	 */
	public function test_yacht_related_excludes_current_yacht() {
		$ids = array();
		for ( $index = 1; $index <= 4; $index++ ) {
			$ids[] = self::factory()->post->create(
				array(
					'post_type'   => Yacht::POST_TYPE,
					'post_status' => 'publish',
					'post_title'  => 'Fleet Yacht ' . $index,
					'menu_order'  => $index,
				)
			);
		}

		$related = Yacht::get_instance()->get_related_yachts( $ids[0], 3 );
		$this->assertCount( 3, $related );
		$related_ids = wp_list_pluck( $related, 'id' );
		$this->assertNotContains( $ids[0], $related_ids );
	}

	/**
	 * Yacht::get_single_details() returns safe defaults and strips non-CF7 shortcodes.
	 */
	public function test_single_details_sanitizes_shortcodes_and_returns_fallbacks() {
		$zero_details = Yacht::get_instance()->get_single_details( 0 );
		$this->assertSame( array(), $zero_details['gallery'] );
		$this->assertSame( array(), $zero_details['specs'] );
		$this->assertSame( '', $zero_details['question_shortcode'] );
		$this->assertSame( '', $zero_details['booking_shortcode'] );

		$yacht_id = self::factory()->post->create(
			array(
				'post_type'   => Yacht::POST_TYPE,
				'post_status' => 'publish',
				'post_title'  => 'Sanitized Yacht',
			)
		);

		update_post_meta( $yacht_id, 'yacht_question_form_shortcode', '[gallery ids="1,2"]' );
		update_post_meta( $yacht_id, 'yacht_booking_form_shortcode', '[contact-form-7 id="99" title="Booking"]' );

		$details = Yacht::get_instance()->get_single_details( $yacht_id );
		$this->assertSame( '', $details['question_shortcode'] );
		if ( function_exists( 'get_field' ) ) {
			$this->assertSame( '[contact-form-7 id="99" title="Booking"]', $details['booking_shortcode'] );
		}
	}

	/**
	 * Yacht details script enqueues only on single yacht views and not on listing or standard pages.
	 */
	public function test_yacht_details_script_enqueues_only_on_single_yacht() {
		$listing_page_id = self::factory()->post->create(
			array(
				'post_type'   => 'page',
				'post_status' => 'publish',
				'post_title'  => 'Yachts Listing',
			)
		);
		update_post_meta( $listing_page_id, '_wp_page_template', Yachts::TEMPLATE );

		$this->go_to( get_permalink( $listing_page_id ) );
		wp_dequeue_script( 'yachtly-yacht-details' );
		// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Triggering core hook in integration test.
		do_action( 'wp_enqueue_scripts' );
		$this->assertFalse( wp_script_is( 'yachtly-yacht-details', 'enqueued' ) );

		$yacht_id = self::factory()->post->create(
			array(
				'post_type'   => Yacht::POST_TYPE,
				'post_status' => 'publish',
				'post_title'  => 'Single Script Yacht',
			)
		);

		$this->go_to( get_permalink( $yacht_id ) );
		wp_dequeue_script( 'yachtly-yacht-details' );
		// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Triggering core hook in integration test.
		do_action( 'wp_enqueue_scripts' );
		$this->assertTrue( wp_script_is( 'yachtly-yacht-details', 'enqueued' ) );
	}

	/**
	 * Empty listing and single templates hide optional sections cleanly.
	 */
	public function test_empty_listing_and_single_templates_hide_sections_cleanly() {
		$listing_page_id = self::factory()->post->create(
			array(
				'post_type'   => 'page',
				'post_status' => 'publish',
				'post_title'  => 'Empty Fleet Page',
			)
		);
		update_post_meta( $listing_page_id, '_wp_page_template', Yachts::TEMPLATE );

		$this->go_to( get_permalink( $listing_page_id ) );
		ob_start();
		get_template_part( 'template-parts/content', 'yachts' );
		$listing_html = ob_get_clean();

		$this->assertStringContainsString( 'Empty Fleet Page', $listing_html );
		$this->assertStringNotContainsString( 'service-section', $listing_html );

		$yacht_id = self::factory()->post->create(
			array(
				'post_type'    => Yacht::POST_TYPE,
				'post_status'  => 'publish',
				'post_title'   => 'Minimal Yacht',
				'post_content' => '',
			)
		);

		$this->go_to( get_permalink( $yacht_id ) );
		if ( have_posts() ) {
			the_post();
		}
		ob_start();
		get_template_part( 'template-parts/single/content', 'yacht' );
		$single_html = ob_get_clean();

		$this->assertStringContainsString( 'Minimal Yacht', $single_html );
		$this->assertStringNotContainsString( 'yachtly-gallery', $single_html );
		$this->assertStringNotContainsString( 'room-details__details-box', $single_html );
		$this->assertStringNotContainsString( 'yachtly-question-card', $single_html );
		$this->assertStringNotContainsString( 'reservation-form', $single_html );
	}

	/**
	 * Yachts::get_listing_page() and Yachts::get_share_links() return clean data and safe fallbacks.
	 */
	public function test_listing_page_lookup_and_share_links() {
		Yachts::get_instance()->reset_cache();
		$none = Yachts::get_instance()->get_listing_page();
		$this->assertSame( 0, $none['id'] );

		$listing_id = self::factory()->post->create(
			array(
				'post_type'   => 'page',
				'post_status' => 'publish',
				'post_title'  => 'Our Fleet',
			)
		);
		update_post_meta( $listing_id, '_wp_page_template', Yachts::TEMPLATE );
		Yachts::get_instance()->reset_cache();

		$found = Yachts::get_instance()->get_listing_page();
		$this->assertSame( $listing_id, $found['id'] );
		$this->assertSame( 'Our Fleet', $found['title'] );
		$this->assertNotEmpty( $found['url'] );

		$this->assertSame( array(), Yachts::get_instance()->get_share_links( 0 ) );

		$yacht_id = self::factory()->post->create(
			array(
				'post_type'   => Yacht::POST_TYPE,
				'post_status' => 'publish',
				'post_title'  => 'Share Test Yacht',
			)
		);
		$shares   = Yachts::get_instance()->get_share_links( $yacht_id );
		$this->assertCount( 4, $shares );
		$this->assertStringContainsString( 'x.com/intent/tweet', $shares[0]['url'] );
		$this->assertStringNotContainsString( 'media=', $shares[2]['url'] );
	}

	/**
	 * Password-protected yachts hide gallery, specs, and forms behind WordPress password form.
	 */
	public function test_password_protected_yacht_hides_private_details() {
		$yacht_id = self::factory()->post->create(
			array(
				'post_type'     => Yacht::POST_TYPE,
				'post_status'   => 'publish',
				'post_title'    => 'Private Yacht',
				'post_password' => 'secret-charter',
				'post_content'  => 'Private charter details.',
			)
		);

		$this->go_to( get_permalink( $yacht_id ) );
		if ( have_posts() ) {
			the_post();
		}

		ob_start();
		get_template_part( 'template-parts/single/content', 'yacht' );
		$rendered = ob_get_clean();

		$this->assertStringContainsString( 'post-password-form', $rendered );
		$this->assertStringNotContainsString( 'Private charter details.', $rendered );
		$this->assertStringNotContainsString( 'blog-details__social-list', $rendered );
	}

	/**
	 * Top-priority pagination rewrite rule prevents /yachts/page/N/ from colliding with yacht singles.
	 */
	public function test_yachts_pagination_rewrite_rule_registered() {
		global $wp_rewrite;

		$this->set_permalink_structure( '/%postname%/' );
		$wp_rewrite->flush_rules();
		$rules = $wp_rewrite->wp_rewrite_rules();

		$this->assertIsArray( $rules );
		$this->assertArrayHasKey( '^yachts/page/([0-9]+)/?$', $rules );
		$this->assertSame( 'index.php?pagename=yachts&paged=$matches[1]', $rules['^yachts/page/([0-9]+)/?$'] );
	}
}
