<?php
namespace Yachtly\Core;

use Yachtly\Traits\Singleton;

defined( 'ABSPATH' ) || exit;

/**
 * Menu locations and active-parent highlighting.
 */
final class Menus {
	use Singleton;

	/**
	 * Single post type => path of the page that lists it.
	 */
	private const PARENT_PAGES = array(
		'yacht' => 'yachts',
		'crew'  => 'our-crew',
	);

	/**
	 * Register hooks.
	 */
	protected function hooks() {
		add_action( 'after_setup_theme', array( $this, 'register' ) );
		add_filter( 'nav_menu_css_class', array( $this, 'highlight_parent' ), 10, 2 );
	}

	/**
	 * Location slug => admin label.
	 *
	 * @return array<string, string>
	 */
	public function locations() {
		return array(
			'primary'        => __( 'Primary Navigation', 'yachtly' ),
			'footer-company' => __( 'Footer Company', 'yachtly' ),
			'footer-yachts'  => __( 'Footer Yacht Types', 'yachtly' ),
			'footer-legal'   => __( 'Footer Legal', 'yachtly' ),
		);
	}

	/**
	 * Register menu locations.
	 */
	public function register() {
		register_nav_menus( $this->locations() );
	}

	/**
	 * Mark the listing page's menu item as an ancestor on single CPT views.
	 *
	 * @param string[] $classes Menu item classes.
	 * @param \WP_Post $item    Menu item.
	 * @return string[]
	 */
	public function highlight_parent( $classes, $item ) {
		if ( ! is_object( $item ) || 'page' !== $item->object || ! is_singular( array_keys( self::PARENT_PAGES ) ) ) {
			return $classes;
		}
		$parent_id = $this->parent_page_id( (string) get_post_type() );
		if ( $parent_id && (int) $item->object_id === $parent_id ) {
			$classes[] = 'current-menu-ancestor';
		}
		return $classes;
	}

	/**
	 * Listing page ID for a post type, resolved for the current language and cached per request.
	 *
	 * @param string $post_type Post type slug.
	 * @return int
	 */
	private function parent_page_id( $post_type ) {
		static $page_ids = array();
		if ( ! array_key_exists( $post_type, $page_ids ) ) {
			$page                   = get_page_by_path( self::PARENT_PAGES[ $post_type ] );
			$raw_page_id            = $page ? (int) $page->ID : 0;
			$page_ids[ $post_type ] = yachtly_translate_page_id( $raw_page_id );
		}
		return $page_ids[ $post_type ];
	}
}
