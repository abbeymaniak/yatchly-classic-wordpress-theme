<?php
/**
 * Small procedural template filters.
 *
 * @package Yachtly
 */

defined( 'ABSPATH' ) || exit;

/**
 * Adds custom classes to the body element.
 *
 * @param string[] $classes Existing body classes.
 * @return string[]
 */
function yachtly_body_classes( $classes ) {
	if ( ! is_singular() ) {
		$classes[] = 'hfeed';
	}

	if ( ! is_active_sidebar( 'sidebar-1' ) ) {
		$classes[] = 'no-sidebar';
	}

	return $classes;
}
add_filter( 'body_class', 'yachtly_body_classes' );

/**
 * Adds a pingback URL auto-discovery header for single posts, pages, or attachments.
 */
function yachtly_pingback_header() {
	if ( is_singular() && pings_open() ) {
		printf( '<link rel="pingback" href="%s">', esc_url( get_bloginfo( 'pingback_url' ) ) );
	}
}
add_action( 'wp_head', 'yachtly_pingback_header' );
