<?php
/**
 * Integration tests for the T6 Packages page template and data class.
 *
 * @package Yachtly
 */

namespace Yachtly\Tests\Integration;

use WP_UnitTestCase;
use Yachtly\Pages\Packages;
use Yachtly\PostTypes\Package as PackagePostType;

/**
 * Covers Packages page getters, CPT reuse, query boundaries, conditional script loading,
 * empty-state rendering, and password-protected pages.
 */
class PackagesTest extends WP_UnitTestCase {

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
	 * Packages::get_contents() returns typed empty defaults for ID 0 and for an empty page.
	 */
	public function test_packages_get_contents_returns_typed_fallbacks() {
		$zero_contents = Packages::get_instance()->get_contents( 0 );
		$this->assertSame( '', $zero_contents['banner_title'] );
		$this->assertSame( 0, $zero_contents['banner_image'] );
		$this->assertSame( array(), $zero_contents['cta'] );
		$this->assertSame( 12, $zero_contents['max_items'] );
		$this->assertSame( '', $zero_contents['empty_text'] );

		$empty_page_id = self::factory()->post->create(
			array(
				'post_type'   => 'page',
				'post_status' => 'publish',
				'post_title'  => 'Empty Packages',
			)
		);

		$contents = Packages::get_instance()->get_contents( $empty_page_id );
		$this->assertSame( '', $contents['subtitle'] );
		$this->assertSame( '', $contents['title_accent'] );
		$this->assertSame( '', $contents['title_rest'] );
		$this->assertSame( array(), $contents['cta'] );
		$this->assertSame( 12, $contents['max_items'] );
	}

	/**
	 * Packages::get_packages() returns published Package CPT items in menu_order.
	 */
	public function test_packages_get_packages_reuses_cpt() {
		self::factory()->post->create(
			array(
				'post_type'    => PackagePostType::POST_TYPE,
				'post_status'  => 'publish',
				'post_title'   => 'Private Charter Test',
				'post_excerpt' => 'Private charter description.',
				'menu_order'   => 1,
			)
		);
		self::factory()->post->create(
			array(
				'post_type'    => PackagePostType::POST_TYPE,
				'post_status'  => 'publish',
				'post_title'   => 'Sunset Cruise Test',
				'post_excerpt' => 'Sunset cruise description.',
				'menu_order'   => 2,
			)
		);

		$items = Packages::get_instance()->get_packages( 4 );
		$this->assertCount( 2, $items );
		$this->assertSame( 'Private Charter Test', $items[0]['title'] );
		$this->assertSame( 'Private charter description.', $items[0]['description'] );
		$this->assertSame( 'Sunset Cruise Test', $items[1]['title'] );
	}

	/**
	 * Packages script enqueues only when template-packages.php is active.
	 */
	public function test_packages_script_enqueues_only_on_packages_template() {
		$standard_page_id = self::factory()->post->create(
			array(
				'post_type'   => 'page',
				'post_status' => 'publish',
				'post_title'  => 'Standard Page',
			)
		);

		$this->go_to( get_permalink( $standard_page_id ) );
		wp_dequeue_script( 'yachtly-packages' );
		// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Triggering core hook in integration test.
		do_action( 'wp_enqueue_scripts' );
		$this->assertFalse( wp_script_is( 'yachtly-packages', 'enqueued' ) );

		$packages_page_id = self::factory()->post->create(
			array(
				'post_type'   => 'page',
				'post_status' => 'publish',
				'post_title'  => 'Packages Page',
			)
		);
		update_post_meta( $packages_page_id, '_wp_page_template', Packages::TEMPLATE );

		$this->go_to( get_permalink( $packages_page_id ) );
		wp_dequeue_script( 'yachtly-packages' );
		// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Triggering core hook in integration test.
		do_action( 'wp_enqueue_scripts' );
		$this->assertTrue( wp_script_is( 'yachtly-packages', 'enqueued' ) );
		$this->assertFalse( wp_script_is( 'yachtly-destination', 'enqueued' ) );
		$this->assertFalse( wp_script_is( 'yachtly-home', 'enqueued' ) );
	}

	/**
	 * Rendering template-parts/content-packages.php with no packages and empty fields hides the section cleanly.
	 */
	public function test_empty_packages_template_hides_section_cleanly() {
		$empty_pkg_id = self::factory()->post->create(
			array(
				'post_type'   => 'page',
				'post_status' => 'publish',
				'post_title'  => 'Empty Packages Page',
			)
		);
		update_post_meta( $empty_pkg_id, '_wp_page_template', Packages::TEMPLATE );

		$this->go_to( get_permalink( $empty_pkg_id ) );
		ob_start();
		get_template_part( 'template-parts/content', 'packages' );
		$rendered_html = ob_get_clean();

		$this->assertStringContainsString( 'Empty Packages Page', $rendered_html );
		$this->assertStringNotContainsString( 'package-section', $rendered_html );
	}

	/**
	 * Password-protected Packages page hides packages behind WordPress password form.
	 */
	public function test_password_protected_packages_page_hides_packages() {
		self::factory()->post->create(
			array(
				'post_type'   => PackagePostType::POST_TYPE,
				'post_status' => 'publish',
				'post_title'  => 'Secret VIP Charter',
			)
		);

		$protected_id = self::factory()->post->create(
			array(
				'post_type'     => 'page',
				'post_status'   => 'publish',
				'post_title'    => 'Protected Packages',
				'post_password' => 'vip-only',
			)
		);
		update_post_meta( $protected_id, '_wp_page_template', Packages::TEMPLATE );

		$this->go_to( get_permalink( $protected_id ) );
		ob_start();
		get_template_part( 'template-parts/content', 'packages' );
		$rendered_html = ob_get_clean();

		$this->assertStringContainsString( 'post-password-form', $rendered_html );
		$this->assertStringNotContainsString( 'Secret VIP Charter', $rendered_html );
		$this->assertStringNotContainsString( 'package-block-one', $rendered_html );
	}

	/**
	 * Populated Packages template escapes HTML, adapts heading level when section heading is absent,
	 * and excludes draft/password-protected package posts.
	 */
	public function test_populated_packages_template_and_query_boundaries() {
		self::factory()->post->create(
			array(
				'post_type'    => PackagePostType::POST_TYPE,
				'post_status'  => 'publish',
				'post_title'   => 'VIP Charter <script>alert(1)</script>',
				'post_excerpt' => 'Enjoy <b>luxury</b> sailing & dining.',
				'menu_order'   => 1,
			)
		);
		self::factory()->post->create(
			array(
				'post_type'   => PackagePostType::POST_TYPE,
				'post_status' => 'draft',
				'post_title'  => 'Draft Package',
				'menu_order'  => 2,
			)
		);
		self::factory()->post->create(
			array(
				'post_type'     => PackagePostType::POST_TYPE,
				'post_status'   => 'publish',
				'post_password' => 'hidden',
				'post_title'    => 'Password Package',
				'menu_order'    => 3,
			)
		);
		$unnamed_id = self::factory()->post->create(
			array(
				'post_type'   => PackagePostType::POST_TYPE,
				'post_status' => 'publish',
				'post_title'  => '',
				'menu_order'  => 4,
			)
		);

		$packages_page_id = self::factory()->post->create(
			array(
				'post_type'   => 'page',
				'post_status' => 'publish',
				'post_title'  => 'Populated Packages',
			)
		);
		update_post_meta( $packages_page_id, '_wp_page_template', Packages::TEMPLATE );

		// Negative limit falls back to 4; drafts and passworded posts are excluded.
		$items = Packages::get_instance()->get_packages( -3 );
		$this->assertCount( 2, $items );
		$this->assertSame( 'Package #' . $unnamed_id, $items[1]['title'] );
		$this->assertSame( 'Enjoy luxury sailing & dining.', $items[0]['description'] );

		$this->go_to( get_permalink( $packages_page_id ) );
		ob_start();
		get_template_part( 'template-parts/content', 'packages' );
		$rendered_html = ob_get_clean();

		$this->assertStringContainsString( 'package-block-one', $rendered_html );
		$this->assertStringContainsString( '<h2 class="h3 title">', $rendered_html );
		$this->assertStringNotContainsString( '<script>alert(1)</script>', $rendered_html );
		$this->assertStringNotContainsString( 'Draft Package', $rendered_html );
		$this->assertStringNotContainsString( 'Password Package', $rendered_html );
		$this->assertStringNotContainsString( 'aria-labelledby="yachtly-packages-heading"', $rendered_html );
	}

	/**
	 * Empty-state message renders when no packages exist, and max_items/invalid attachment IDs/whitespace are bounded.
	 */
	public function test_packages_empty_state_bounds_and_password_script_guard() {
		$this->enable_post_meta_field_stub();
		$page_id = self::factory()->post->create(
			array(
				'post_type'   => 'page',
				'post_status' => 'publish',
				'post_title'  => 'Custom Empty Packages',
			)
		);
		update_post_meta( $page_id, '_wp_page_template', Packages::TEMPLATE );
		update_post_meta( $page_id, 'packages_empty_text', 'No charter packages available.' );
		update_post_meta( $page_id, 'packages_max_items', 99 );
		update_post_meta( $page_id, 'packages_banner_image', 999999 );
		update_post_meta( $page_id, 'packages_subtitle', '   ' );

		$contents = Packages::get_instance()->get_contents( $page_id );
		$this->assertSame( 24, $contents['max_items'] );
		$this->assertSame( 0, $contents['banner_image'] );
		$this->assertSame( '', $contents['subtitle'] );
		$this->assertSame( 'No charter packages available.', $contents['empty_text'] );

		$this->go_to( get_permalink( $page_id ) );
		ob_start();
		get_template_part( 'template-parts/content', 'packages' );
		$empty_html = ob_get_clean();

		$this->assertStringContainsString( 'yachtly-empty-state', $empty_html );
		$this->assertStringContainsString( 'No charter packages available.', $empty_html );

		// Password-protected Packages page must not enqueue yachtly-packages.
		$protected_id = self::factory()->post->create(
			array(
				'post_type'     => 'page',
				'post_status'   => 'publish',
				'post_title'    => 'Locked Packages',
				'post_password' => 'locked-secret',
			)
		);
		update_post_meta( $protected_id, '_wp_page_template', Packages::TEMPLATE );
		$this->go_to( get_permalink( $protected_id ) );
		wp_dequeue_script( 'yachtly-packages' );
		// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Triggering core hook in integration test.
		do_action( 'wp_enqueue_scripts' );
		$this->assertFalse( wp_script_is( 'yachtly-packages', 'enqueued' ) );
	}

	/**
	 * Populated SCF fields render h3 package headings under h2 section heading, target="_blank" safely,
	 * and suppress unsafe javascript: URLs instead of emitting empty href="".
	 */
	public function test_packages_populated_fields_and_unsafe_url_filtering() {
		$this->enable_post_meta_field_stub();
		$pkg_safe_id = self::factory()->post->create(
			array(
				'post_type'   => PackagePostType::POST_TYPE,
				'post_status' => 'publish',
				'post_title'  => 'Luxury Sunset Charter',
				'menu_order'  => 1,
			)
		);
		update_post_meta( $pkg_safe_id, 'package_price', ' $120 ' );
		update_post_meta( $pkg_safe_id, 'package_period', ' /Per hour ' );
		update_post_meta(
			$pkg_safe_id,
			'package_link',
			array(
				'url'    => 'https://example.com/book',
				'title'  => 'Book Sunset Charter',
				'target' => '_blank',
			)
		);

		$pkg_unsafe_id = self::factory()->post->create(
			array(
				'post_type'   => PackagePostType::POST_TYPE,
				'post_status' => 'publish',
				'post_title'  => 'Unsafe Link Package',
				'menu_order'  => 2,
			)
		);
		update_post_meta(
			$pkg_unsafe_id,
			'package_link',
			array(
				'url'    => 'javascript:alert(1)',
				'title'  => 'Bad Link',
				'target' => '',
			)
		);

		$page_id = self::factory()->post->create(
			array(
				'post_type'   => 'page',
				'post_status' => 'publish',
				'post_title'  => 'Full Packages',
			)
		);
		update_post_meta( $page_id, '_wp_page_template', Packages::TEMPLATE );
		update_post_meta( $page_id, 'packages_title_accent', 'Choose Your' );
		update_post_meta( $page_id, 'packages_title_rest', 'Sea Experience' );
		update_post_meta(
			$page_id,
			'packages_cta',
			array(
				'url'    => 'https://example.com/yachts',
				'title'  => 'Explore Fleet',
				'target' => '_blank',
			)
		);

		$this->go_to( get_permalink( $page_id ) );
		ob_start();
		get_template_part( 'template-parts/content', 'packages' );
		$rendered_html = ob_get_clean();

		$this->assertStringContainsString( 'aria-labelledby="yachtly-packages-heading"', $rendered_html );
		$this->assertStringContainsString( '<h3 class="h3 title">', $rendered_html );
		$this->assertStringContainsString( '$120', $rendered_html );
		$this->assertStringContainsString( '/Per hour', $rendered_html );
		$this->assertStringContainsString( 'rel="noopener noreferrer"', $rendered_html );
		$this->assertStringContainsString( '(opens in a new tab)', $rendered_html );
		$this->assertStringContainsString( 'Explore Fleet', $rendered_html );
		$this->assertStringNotContainsString( 'javascript:', $rendered_html );
		$this->assertStringNotContainsString( 'href=""', $rendered_html );
	}
}
