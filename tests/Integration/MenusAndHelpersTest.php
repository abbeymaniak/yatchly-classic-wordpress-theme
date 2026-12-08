<?php
/**
 * Integration tests for Core setup, Menus, MenuWalker, and helper functions.
 *
 * @package Yachtly
 */

namespace Yachtly\Tests\Integration;

use WP_UnitTestCase;
use Yachtly\Core\MenuWalker;

/**
 * Covers theme setup, menu registration, accessible walker markup, and helpers.
 */
class MenusAndHelpersTest extends WP_UnitTestCase {

	/**
	 * Core registers required theme supports and custom image sizes.
	 */
	public function test_core_registers_supports_and_image_sizes() {
		$this->assertTrue( current_theme_supports( 'title-tag' ) );
		$this->assertTrue( current_theme_supports( 'post-thumbnails' ) );
		$this->assertTrue( current_theme_supports( 'custom-logo' ) );
		$this->assertTrue( has_image_size( 'yachtly-card' ) );
		$this->assertTrue( has_image_size( 'yachtly-hero' ) );
		$this->assertTrue( has_image_size( 'yachtly-portrait' ) );
		$this->assertTrue( has_image_size( 'yachtly-thumbnail' ) );
	}

	/**
	 * All four navigation menu locations are registered.
	 */
	public function test_menu_locations_are_registered() {
		$registered_locations = get_registered_nav_menus();

		$this->assertArrayHasKey( 'primary', $registered_locations );
		$this->assertArrayHasKey( 'footer-company', $registered_locations );
		$this->assertArrayHasKey( 'footer-yachts', $registered_locations );
		$this->assertArrayHasKey( 'footer-legal', $registered_locations );
	}

	/**
	 * MenuWalker outputs dropdown class and accessible submenu button with aria-controls.
	 */
	public function test_menu_walker_renders_accessible_submenu_button() {
		$menu_id = wp_create_nav_menu( 'Test Primary Menu' );

		$parent_item_id = wp_update_nav_menu_item(
			$menu_id,
			0,
			array(
				'menu-item-title'  => 'Pages',
				'menu-item-url'    => home_url( '/pages/' ),
				'menu-item-status' => 'publish',
				'menu-item-type'   => 'custom',
			)
		);

		wp_update_nav_menu_item(
			$menu_id,
			0,
			array(
				'menu-item-title'     => 'About',
				'menu-item-url'       => home_url( '/about/' ),
				'menu-item-parent-id' => $parent_item_id,
				'menu-item-status'    => 'publish',
				'menu-item-type'      => 'custom',
			)
		);

		$rendered_html = wp_nav_menu(
			array(
				'menu'   => $menu_id,
				'echo'   => false,
				'walker' => new MenuWalker(),
			)
		);

		$this->assertStringContainsString( 'class="dropdown-btn"', $rendered_html );
		$this->assertStringContainsString( 'type="button"', $rendered_html );
		$this->assertStringContainsString( 'aria-expanded="false"', $rendered_html );
		$this->assertStringContainsString( 'aria-controls="submenu-' . $parent_item_id . '"', $rendered_html );
		$this->assertStringContainsString( 'id="submenu-' . $parent_item_id . '"', $rendered_html );
	}

	/**
	 * Helper yachtly_the_link() prints nothing when incomplete and adds rel + hint on _blank links.
	 */
	public function test_yachtly_the_link_handles_empty_and_new_tab_links() {
		ob_start();
		yachtly_the_link(
			array(
				'url'   => '',
				'title' => 'Empty URL',
			)
		);
		$this->assertSame( '', ob_get_clean() );

		ob_start();
		yachtly_the_link(
			array(
				'url'    => 'https://example.com/charter',
				'title'  => 'Book Charter',
				'target' => '_blank',
			),
			'btn-style-two'
		);
		$link_html = ob_get_clean();

		$this->assertStringContainsString( 'href="https://example.com/charter"', $link_html );
		$this->assertStringContainsString( 'rel="noopener noreferrer"', $link_html );
		$this->assertStringContainsString( '(opens in a new tab)', $link_html );
	}

	/**
	 * Helper yachtly_phone_href() builds clean tel: URIs and returns empty string for invalid input.
	 */
	public function test_yachtly_phone_href_formats_tel_uri() {
		$this->assertSame( 'tel:+18408412569', yachtly_phone_href( '+1 840 841 25 69' ) );
		$this->assertSame( '', yachtly_phone_href( 'not-a-phone' ) );
	}

	/**
	 * Helper yachtly_field() returns fallback safely even if ACF/SCF is absent or field is unset.
	 */
	public function test_yachtly_field_returns_fallback_when_missing() {
		$post_id = self::factory()->post->create();
		$this->assertSame( 'fallback-value', yachtly_field( 'nonexistent_field_key', $post_id, 'fallback-value' ) );
	}

	/**
	 * Helpers yachtly_home_url() and yachtly_search_url() fall back cleanly to home_url( '/' ) when Polylang is inactive.
	 */
	public function test_yachtly_home_url_and_search_url_fallbacks() {
		$this->assertSame( home_url( '/' ), yachtly_home_url() );
		$this->assertSame( home_url( '/' ), yachtly_search_url() );
	}
}
