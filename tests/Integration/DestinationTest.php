<?php
/**
 * Integration tests for the T5 Destinations page template and data class.
 *
 * @package Yachtly
 */

namespace Yachtly\Tests\Integration;

use WP_UnitTestCase;
use Yachtly\Pages\Destination;
use Yachtly\PostTypes\Destination as DestinationPostType;

/**
 * Covers Destinations page getters, CPT reuse, conditional script loading,
 * empty-state rendering, and password-protected pages.
 */
class DestinationTest extends WP_UnitTestCase {

	/**
	 * Reset enqueued handles between tests so script state does not leak across test classes.
	 */
	public function tear_down() {
		wp_dequeue_script( 'yachtly-destination' );
		wp_dequeue_script( 'yachtly-yacht-details' );
		wp_dequeue_script( 'yachtly-about' );
		wp_dequeue_script( 'yachtly-home' );
		wp_dequeue_script( 'yachtly-swiper' );
		parent::tear_down();
	}

	/**
	 * Destination::get_contents() returns typed empty defaults for ID 0 and for an empty page.
	 */
	public function test_destination_get_contents_returns_typed_fallbacks() {
		$zero_contents = Destination::get_instance()->get_contents( 0 );
		$this->assertSame( '', $zero_contents['banner_title'] );
		$this->assertSame( 0, $zero_contents['banner_image'] );
		$this->assertSame( 6, $zero_contents['max_items'] );
		$this->assertSame( '', $zero_contents['empty_text'] );

		$empty_page_id = self::factory()->post->create(
			array(
				'post_type'   => 'page',
				'post_status' => 'publish',
				'post_title'  => 'Empty Destinations',
			)
		);

		$contents = Destination::get_instance()->get_contents( $empty_page_id );
		$this->assertSame( '', $contents['subtitle'] );
		$this->assertSame( '', $contents['title_accent'] );
		$this->assertSame( '', $contents['title_rest'] );
		$this->assertSame( 6, $contents['max_items'] );
	}

	/**
	 * Destination::get_destinations() returns published Destination CPT items in order.
	 */
	public function test_destination_get_destinations_reuses_cpt() {
		self::factory()->post->create(
			array(
				'post_type'   => DestinationPostType::POST_TYPE,
				'post_status' => 'publish',
				'post_title'  => 'Jamaica Test',
				'menu_order'  => 1,
			)
		);
		self::factory()->post->create(
			array(
				'post_type'   => DestinationPostType::POST_TYPE,
				'post_status' => 'publish',
				'post_title'  => 'Mexico Test',
				'menu_order'  => 2,
			)
		);

		$items = Destination::get_instance()->get_destinations( 4 );
		$this->assertCount( 2, $items );
		$this->assertSame( 'Jamaica Test', $items[0]['title'] );
		$this->assertSame( 'Mexico Test', $items[1]['title'] );
	}

	/**
	 * Destination tabs script enqueues only when template-destination.php is active.
	 */
	public function test_destination_script_enqueues_only_on_destination_template() {
		$standard_page_id = self::factory()->post->create(
			array(
				'post_type'   => 'page',
				'post_status' => 'publish',
				'post_title'  => 'Standard Page',
			)
		);

		$this->go_to( get_permalink( $standard_page_id ) );
		wp_dequeue_script( 'yachtly-destination' );
		// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Triggering core hook in integration test.
		do_action( 'wp_enqueue_scripts' );
		$this->assertFalse( wp_script_is( 'yachtly-destination', 'enqueued' ) );

		$dest_page_id = self::factory()->post->create(
			array(
				'post_type'   => 'page',
				'post_status' => 'publish',
				'post_title'  => 'Destinations Page',
			)
		);
		update_post_meta( $dest_page_id, '_wp_page_template', Destination::TEMPLATE );

		$this->go_to( get_permalink( $dest_page_id ) );
		wp_dequeue_script( 'yachtly-destination' );
		// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Triggering core hook in integration test.
		do_action( 'wp_enqueue_scripts' );
		$this->assertTrue( wp_script_is( 'yachtly-destination', 'enqueued' ) );
		$this->assertFalse( wp_script_is( 'yachtly-home', 'enqueued' ) );
	}

	/**
	 * Rendering template-parts/content-destination.php with no destinations and empty fields hides the showcase section.
	 */
	public function test_empty_destination_template_hides_section_cleanly() {
		$empty_dest_id = self::factory()->post->create(
			array(
				'post_type'   => 'page',
				'post_status' => 'publish',
				'post_title'  => 'Empty Destinations Page',
			)
		);
		update_post_meta( $empty_dest_id, '_wp_page_template', Destination::TEMPLATE );

		$this->go_to( get_permalink( $empty_dest_id ) );
		ob_start();
		get_template_part( 'template-parts/content', 'destination' );
		$rendered_html = ob_get_clean();

		$this->assertStringContainsString( 'Empty Destinations Page', $rendered_html );
		$this->assertStringNotContainsString( 'destination-section', $rendered_html );
	}

	/**
	 * Password-protected Destinations page hides the tabs behind WordPress password form.
	 */
	public function test_password_protected_destination_page_hides_tabs() {
		self::factory()->post->create(
			array(
				'post_type'   => DestinationPostType::POST_TYPE,
				'post_status' => 'publish',
				'post_title'  => 'Secret Cove',
			)
		);

		$protected_id = self::factory()->post->create(
			array(
				'post_type'     => 'page',
				'post_status'   => 'publish',
				'post_title'    => 'Protected Destinations',
				'post_password' => 'secret-cove',
			)
		);
		update_post_meta( $protected_id, '_wp_page_template', Destination::TEMPLATE );

		$this->go_to( get_permalink( $protected_id ) );
		ob_start();
		get_template_part( 'template-parts/content', 'destination' );
		$rendered_html = ob_get_clean();

		$this->assertStringContainsString( 'post-password-form', $rendered_html );
		$this->assertStringNotContainsString( 'Secret Cove', $rendered_html );
		$this->assertStringNotContainsString( 'role="tablist"', $rendered_html );
	}

	/**
	 * Populated Destinations template renders escaped ARIA tabs, active tabindex="0" panel, and excludes drafts/passworded CPTs.
	 */
	public function test_populated_destination_template_and_query_boundaries() {
		$first_id = self::factory()->post->create(
			array(
				'post_type'   => DestinationPostType::POST_TYPE,
				'post_status' => 'publish',
				'post_title'  => 'St. Barth <script>alert(1)</script>',
				'menu_order'  => 1,
			)
		);
		self::factory()->post->create(
			array(
				'post_type'   => DestinationPostType::POST_TYPE,
				'post_status' => 'draft',
				'post_title'  => 'Draft Island',
				'menu_order'  => 2,
			)
		);
		self::factory()->post->create(
			array(
				'post_type'     => DestinationPostType::POST_TYPE,
				'post_status'   => 'publish',
				'post_password' => 'hidden',
				'post_title'    => 'Password Island',
				'menu_order'    => 3,
			)
		);
		$unnamed_id = self::factory()->post->create(
			array(
				'post_type'   => DestinationPostType::POST_TYPE,
				'post_status' => 'publish',
				'post_title'  => '',
				'menu_order'  => 4,
			)
		);

		$dest_page_id = self::factory()->post->create(
			array(
				'post_type'   => 'page',
				'post_status' => 'publish',
				'post_title'  => 'Populated Destinations',
			)
		);
		update_post_meta( $dest_page_id, '_wp_page_template', Destination::TEMPLATE );

		// Negative limit falls back to 6; drafts and passworded posts are excluded.
		$items = Destination::get_instance()->get_destinations( -5 );
		$this->assertCount( 2, $items );
		$this->assertSame( 'Destination #' . $unnamed_id, $items[1]['title'] );

		$this->go_to( get_permalink( $dest_page_id ) );
		ob_start();
		get_template_part( 'template-parts/content', 'destination' );
		$rendered_html = ob_get_clean();

		$this->assertStringContainsString( 'role="tablist"', $rendered_html );
		$this->assertStringContainsString( 'role="tabpanel"', $rendered_html );
		$this->assertStringContainsString( 'id="yachtly-dest-page-tab-' . $first_id . '"', $rendered_html );
		$this->assertStringContainsString( 'tabindex="0"', $rendered_html );
		$this->assertStringNotContainsString( '<script>alert(1)</script>', $rendered_html );
		$this->assertStringNotContainsString( 'Draft Island', $rendered_html );
		$this->assertStringNotContainsString( 'Password Island', $rendered_html );
		$this->assertStringNotContainsString( 'aria-labelledby="yachtly-destinations-heading"', $rendered_html );
	}
}
