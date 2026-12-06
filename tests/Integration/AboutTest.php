<?php
/**
 * Integration tests for the T3 About Us page template and data class.
 *
 * @package Yachtly
 */

namespace Yachtly\Tests\Integration;

use WP_UnitTestCase;
use Yachtly\Pages\About;
use Yachtly\PostTypes\Crew;
use Yachtly\PostTypes\Package;
use Yachtly\PostTypes\Yacht;

/**
 * Covers About page data defaults, conditional script loading, CPT reuse, and empty-state rendering.
 */
class AboutTest extends WP_UnitTestCase {

	/**
	 * Reset enqueued handles between tests so script state does not leak across test classes.
	 */
	public function tear_down() {
		wp_dequeue_script( 'yachtly-about' );
		wp_dequeue_script( 'yachtly-home' );
		wp_dequeue_script( 'yachtly-swiper' );
		parent::tear_down();
	}

	/**
	 * About::get_contents() returns typed empty defaults for ID 0 and for a page with no SCF values.
	 */
	public function test_about_get_contents_returns_typed_fallbacks() {
		$zero_contents = About::get_instance()->get_contents( 0 );
		$this->assertSame( '', $zero_contents['banner_title'] );
		$this->assertSame( 0, $zero_contents['banner_image'] );
		$this->assertSame( array(), $zero_contents['about_highlights'] );
		$this->assertSame( array(), $zero_contents['why_items'] );
		$this->assertSame( '', $zero_contents['video_url'] );

		$empty_page_id = self::factory()->post->create(
			array(
				'post_type'   => 'page',
				'post_status' => 'publish',
				'post_title'  => 'About Empty',
			)
		);

		$contents = About::get_instance()->get_contents( $empty_page_id );
		$this->assertSame( '', $contents['about_subtitle'] );
		$this->assertSame( 0, $contents['video_image'] );
		$this->assertSame( array(), $contents['about_cta'] );
		$this->assertSame( array(), $contents['packages_cta'] );
		$this->assertSame( array(), $contents['crew_cta_link'] );
	}

	/**
	 * About::get_collections() returns published Yacht, Package, and Crew CPT items.
	 */
	public function test_about_get_collections_reuses_cpts() {
		self::factory()->post->create(
			array(
				'post_type'   => Yacht::POST_TYPE,
				'post_title'  => 'About Fleet Yacht',
				'post_status' => 'publish',
			)
		);
		self::factory()->post->create(
			array(
				'post_type'   => Package::POST_TYPE,
				'post_title'  => 'About Package',
				'post_status' => 'publish',
			)
		);
		self::factory()->post->create(
			array(
				'post_type'   => Crew::POST_TYPE,
				'post_title'  => 'About Crew Member',
				'post_status' => 'publish',
			)
		);

		$collections = About::get_instance()->get_collections();
		$this->assertCount( 1, $collections['yachts'] );
		$this->assertCount( 1, $collections['packages'] );
		$this->assertCount( 1, $collections['crew'] );
		$this->assertSame( 'About Fleet Yacht', $collections['yachts'][0]['title'] );
		$this->assertSame( 'About Package', $collections['packages'][0]['title'] );
		$this->assertSame( 'About Crew Member', $collections['crew'][0]['name'] );
	}

	/**
	 * About page scripts enqueue only when template-about.php is active via wp_enqueue_scripts.
	 */
	public function test_about_scripts_enqueue_only_on_about_template() {
		$standard_page_id = self::factory()->post->create(
			array(
				'post_type'   => 'page',
				'post_status' => 'publish',
				'post_title'  => 'Standard Page',
			)
		);

		$this->go_to( get_permalink( $standard_page_id ) );
		wp_dequeue_script( 'yachtly-about' );
		wp_dequeue_script( 'yachtly-home' );
		wp_dequeue_script( 'yachtly-swiper' );

		// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Triggering core hook in integration test.
		do_action( 'wp_enqueue_scripts' );
		$this->assertFalse( wp_script_is( 'yachtly-about', 'enqueued' ) );
		$this->assertFalse( wp_script_is( 'yachtly-swiper', 'enqueued' ) );

		$about_page_id = self::factory()->post->create(
			array(
				'post_type'   => 'page',
				'post_status' => 'publish',
				'post_title'  => 'About Template Page',
			)
		);
		update_post_meta( $about_page_id, '_wp_page_template', About::TEMPLATE );

		$this->go_to( get_permalink( $about_page_id ) );
		wp_dequeue_script( 'yachtly-about' );
		wp_dequeue_script( 'yachtly-home' );
		wp_dequeue_script( 'yachtly-swiper' );

		// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Triggering core hook in integration test.
		do_action( 'wp_enqueue_scripts' );

		$this->assertTrue( wp_script_is( 'yachtly-about', 'enqueued' ) );
		$this->assertTrue( wp_script_is( 'yachtly-swiper', 'enqueued' ) );
		$this->assertFalse( wp_script_is( 'yachtly-home', 'enqueued' ) );
	}

	/**
	 * Rendering template-parts/content-about.php for an empty page hides all field-driven body sections,
	 * even when CPT posts exist in the database.
	 */
	public function test_empty_about_template_hides_sections_cleanly() {
		self::factory()->post->create(
			array(
				'post_type'   => Yacht::POST_TYPE,
				'post_title'  => 'Unshown Yacht',
				'post_status' => 'publish',
			)
		);
		self::factory()->post->create(
			array(
				'post_type'   => Package::POST_TYPE,
				'post_title'  => 'Unshown Package',
				'post_status' => 'publish',
			)
		);
		self::factory()->post->create(
			array(
				'post_type'   => Crew::POST_TYPE,
				'post_title'  => 'Unshown Crew',
				'post_status' => 'publish',
			)
		);

		$empty_about_id = self::factory()->post->create(
			array(
				'post_type'   => 'page',
				'post_status' => 'publish',
				'post_title'  => 'Empty About',
			)
		);
		update_post_meta( $empty_about_id, '_wp_page_template', About::TEMPLATE );

		$this->go_to( get_permalink( $empty_about_id ) );

		ob_start();
		get_template_part( 'template-parts/content', 'about' );
		$rendered_html = ob_get_clean();

		// The banner falls back to the page title, while field-driven sections stay hidden.
		$this->assertStringContainsString( 'Empty About', $rendered_html );
		$this->assertStringNotContainsString( 'about-section-2', $rendered_html );
		$this->assertStringNotContainsString( 'service-section', $rendered_html );
		$this->assertStringNotContainsString( 'package-section', $rendered_html );
		$this->assertStringNotContainsString( 'video-banner-section', $rendered_html );
		$this->assertStringNotContainsString( 'choose-us-section', $rendered_html );
		$this->assertStringNotContainsString( 'team-section', $rendered_html );
	}
}
