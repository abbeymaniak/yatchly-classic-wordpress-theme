<?php
/**
 * Integration tests for T2 custom post types and Homepage data getters.
 *
 * @package Yachtly
 */

namespace Yachtly\Tests\Integration;

use WP_UnitTestCase;
use Yachtly\Pages\Homepage;
use Yachtly\PostTypes\Crew;
use Yachtly\PostTypes\Destination;
use Yachtly\PostTypes\Package;
use Yachtly\PostTypes\Testimonial;
use Yachtly\PostTypes\Yacht;

/**
 * Covers CPT registration, visibility flags, bounded queries, and Homepage data getters.
 */
class HomepageAndCptsTest extends WP_UnitTestCase {

	/**
	 * All five CPTs are registered with the expected visibility rules.
	 */
	public function test_custom_post_types_are_registered_with_expected_visibility() {
		$this->assertTrue( post_type_exists( Yacht::POST_TYPE ) );
		$this->assertTrue( post_type_exists( Crew::POST_TYPE ) );
		$this->assertTrue( post_type_exists( Destination::POST_TYPE ) );
		$this->assertTrue( post_type_exists( Package::POST_TYPE ) );
		$this->assertTrue( post_type_exists( Testimonial::POST_TYPE ) );

		$yacht_type = get_post_type_object( Yacht::POST_TYPE );
		$this->assertTrue( $yacht_type->public );
		$this->assertFalse( $yacht_type->has_archive );

		$crew_type = get_post_type_object( Crew::POST_TYPE );
		$this->assertTrue( $crew_type->public );
		$this->assertFalse( $crew_type->has_archive );

		foreach ( array( Destination::POST_TYPE, Package::POST_TYPE, Testimonial::POST_TYPE ) as $shared_type ) {
			$post_type_object = get_post_type_object( $shared_type );
			$this->assertFalse( $post_type_object->public );
			$this->assertTrue( $post_type_object->show_ui );
			$this->assertFalse( $post_type_object->publicly_queryable );
		}
	}

	/**
	 * CPT getters return only published posts and respect bounded limits.
	 */
	public function test_cpt_getters_return_published_items_within_bounds() {
		self::factory()->post->create(
			array(
				'post_type'   => Yacht::POST_TYPE,
				'post_title'  => 'Published Yacht',
				'post_status' => 'publish',
			)
		);
		self::factory()->post->create(
			array(
				'post_type'   => Yacht::POST_TYPE,
				'post_title'  => 'Draft Yacht',
				'post_status' => 'draft',
			)
		);

		$yachts = Yacht::get_instance()->get_yachts( 8 );
		$this->assertCount( 1, $yachts );
		$this->assertSame( 'Published Yacht', $yachts[0]['title'] );

		self::factory()->post->create_many(
			3,
			array(
				'post_type'   => Package::POST_TYPE,
				'post_status' => 'publish',
			)
		);
		$packages = Package::get_instance()->get_packages( 2 );
		$this->assertCount( 2, $packages );

		self::factory()->post->create(
			array(
				'post_type'   => Destination::POST_TYPE,
				'post_title'  => 'Jamaica',
				'post_status' => 'publish',
			)
		);
		$destinations = Destination::get_instance()->get_destinations( 4 );
		$this->assertCount( 1, $destinations );
		$this->assertSame( 'Jamaica', $destinations[0]['title'] );

		self::factory()->post->create(
			array(
				'post_type'   => Crew::POST_TYPE,
				'post_title'  => 'Captain Walker',
				'post_status' => 'publish',
			)
		);
		$crew = Crew::get_instance()->get_crew( 4 );
		$this->assertCount( 1, $crew );
		$this->assertSame( 'Captain Walker', $crew[0]['name'] );

		self::factory()->post->create(
			array(
				'post_type'   => Testimonial::POST_TYPE,
				'post_title'  => 'Emily Carter',
				'post_status' => 'publish',
			)
		);
		$testimonials = Testimonial::get_instance()->get_testimonials( 4 );
		$this->assertCount( 1, $testimonials );
		$this->assertSame( 'Emily Carter', $testimonials[0]['author_name'] );
	}

	/**
	 * Homepage::get_contents() returns typed empty defaults when a page has no fields filled.
	 */
	public function test_homepage_get_contents_returns_typed_fallbacks() {
		$empty_page_id = self::factory()->post->create(
			array(
				'post_type'   => 'page',
				'post_status' => 'publish',
			)
		);

		$contents = Homepage::get_instance()->get_contents( $empty_page_id );

		$this->assertSame( 0, $contents['hero_image'] );
		$this->assertSame( '', $contents['hero_title_accent'] );
		$this->assertSame( array(), $contents['hero_cta'] );
		$this->assertSame( array(), $contents['services_items'] );
		$this->assertSame( array(), $contents['pricing_plans'] );
		$this->assertSame( '', $contents['booking_form_shortcode'] );
	}

	/**
	 * Homepage::get_latest_posts() returns bounded published posts with category data.
	 */
	public function test_homepage_latest_posts_returns_published_posts_with_categories() {
		$category_id = self::factory()->category->create( array( 'name' => 'Voyages' ) );

		self::factory()->post->create(
			array(
				'post_type'     => 'post',
				'post_status'   => 'publish',
				'post_title'    => 'Luxury Sea Guide',
				'post_category' => array( $category_id ),
			)
		);
		self::factory()->post->create(
			array(
				'post_type'   => 'post',
				'post_status' => 'draft',
				'post_title'  => 'Unpublished Draft',
			)
		);

		$latest_posts = Homepage::get_instance()->get_latest_posts( 3 );
		$this->assertCount( 1, $latest_posts );
		$this->assertSame( 'Luxury Sea Guide', $latest_posts[0]['title'] );
		$this->assertSame( 'Voyages', $latest_posts[0]['category_name'] );
	}

	/**
	 * Homepage assets are not enqueued on unrelated templates such as 404 or single posts.
	 */
	public function test_homepage_scripts_do_not_enqueue_on_unrelated_pages() {
		$post_id = self::factory()->post->create( array( 'post_status' => 'publish' ) );
		$this->go_to( get_permalink( $post_id ) );

		Homepage::get_instance()->enqueue_assets();

		$this->assertFalse( wp_script_is( 'yachtly-home', 'enqueued' ) );
		$this->assertFalse( wp_script_is( 'yachtly-swiper', 'enqueued' ) );
	}

	/**
	 * Homepage assets enqueue on a static front page.
	 */
	public function test_homepage_scripts_enqueue_on_static_front_page() {
		$front_page_id = self::factory()->post->create(
			array(
				'post_type'   => 'page',
				'post_status' => 'publish',
				'post_title'  => 'Home',
			)
		);
		update_option( 'show_on_front', 'page' );
		update_option( 'page_on_front', $front_page_id );

		$this->go_to( home_url( '/' ) );
		Homepage::get_instance()->enqueue_assets();

		$this->assertTrue( wp_script_is( 'yachtly-home', 'enqueued' ) );
		$this->assertTrue( wp_script_is( 'yachtly-swiper', 'enqueued' ) );
	}

	/**
	 * Rendering template-parts/content-home.php for an empty page hides all field-driven sections.
	 */
	public function test_empty_homepage_template_hides_sections_cleanly() {
		$empty_page_id = self::factory()->post->create(
			array(
				'post_type'   => 'page',
				'post_status' => 'publish',
				'post_title'  => 'Empty Home',
			)
		);
		update_option( 'show_on_front', 'page' );
		update_option( 'page_on_front', $empty_page_id );

		$this->go_to( home_url( '/' ) );

		ob_start();
		get_template_part( 'template-parts/content', 'home' );
		$rendered_html = trim( ob_get_clean() );

		$this->assertSame( '', $rendered_html );
	}
}
