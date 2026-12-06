<?php
/**
 * Primary navigation menu partial. Rendered once per page.
 *
 * @package Yachtly
 */

use Yachtly\Core\MenuWalker;

defined( 'ABSPATH' ) || exit;

if ( has_nav_menu( 'primary' ) ) {
	wp_nav_menu(
		array(
			'theme_location'       => 'primary',
			'container'            => 'nav',
			'container_class'      => 'nav main-menu',
			'container_aria_label' => __( 'Primary', 'yachtly' ),
			'menu_class'           => 'navigation',
			'depth'                => 3,
			'fallback_cb'          => false,
			'walker'               => new MenuWalker(),
		)
	);
}
