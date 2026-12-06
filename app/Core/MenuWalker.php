<?php
namespace Yachtly\Core;

use Walker_Nav_Menu;

defined( 'ABSPATH' ) || exit;

/**
 * Accessible primary navigation walker with keyboard-operated submenu toggles.
 */
final class MenuWalker extends Walker_Nav_Menu {

	/**
	 * ID of the current parent menu item opening a submenu.
	 *
	 * @var int
	 */
	private $current_parent_id = 0;

	/**
	 * Starts the list before the elements are added.
	 *
	 * @param string        $output Used to append additional content.
	 * @param int           $depth  Depth of menu item.
	 * @param \stdClass|int $args   An object of wp_nav_menu() arguments.
	 */
	public function start_lvl( &$output, $depth = 0, $args = null ) {
		$indent     = str_repeat( "\t", $depth );
		$submenu_id = $this->current_parent_id ? ' id="submenu-' . esc_attr( (string) $this->current_parent_id ) . '"' : '';
		$output    .= "\n{$indent}<ul{$submenu_id} class=\"sub-menu\">\n";
	}

	/**
	 * Starts the element output, preserving core aria-current and adding a submenu toggle button.
	 *
	 * @param string        $output            Used to append additional content.
	 * @param \WP_Post      $data_object       Menu item data object.
	 * @param int           $depth             Depth of menu item.
	 * @param \stdClass|int $args              An object of wp_nav_menu() arguments.
	 * @param int           $current_object_id Current item ID.
	 */
	public function start_el( &$output, $data_object, $depth = 0, $args = null, $current_object_id = 0 ) {
		$menu_item = $data_object;
		$classes   = empty( $menu_item->classes ) ? array() : (array) $menu_item->classes;
		$has_child = in_array( 'menu-item-has-children', $classes, true );

		if ( $has_child ) {
			$classes[]               = 'dropdown';
			$this->current_parent_id = (int) $menu_item->ID;
		}

		if ( in_array( 'current-menu-item', $classes, true ) || in_array( 'current-menu-ancestor', $classes, true ) ) {
			$classes[] = 'current';
		}

		$menu_item->classes = array_unique( $classes );

		$item_output = '';
		parent::start_el( $item_output, $menu_item, $depth, $args, $current_object_id );

		if ( $has_child ) {
			$submenu_id = 'submenu-' . (int) $menu_item->ID;
			$toggle     = sprintf(
				'<button type="button" class="dropdown-btn" aria-expanded="false" aria-controls="%1$s"><span class="screen-reader-text">%2$s</span><i class="fa fa-angle-down" aria-hidden="true"></i></button>',
				esc_attr( $submenu_id ),
				sprintf(
					/* translators: %s: parent menu item title. */
					esc_html__( 'Toggle %s submenu', 'yachtly' ),
					esc_html( $menu_item->title )
				)
			);
			$item_output .= $toggle;
		}

		$output .= $item_output;
	}
}
