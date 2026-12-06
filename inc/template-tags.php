<?php
/**
 * Custom template tags for the Yachtly theme.
 *
 * @package Yachtly
 */

defined( 'ABSPATH' ) || exit;

if ( ! function_exists( 'yachtly_posted_on' ) ) {
	/**
	 * Prints HTML with meta information for the current post date.
	 */
	function yachtly_posted_on() {
		$time_string = '<time class="entry-date published updated" datetime="%1$s">%2$s</time>';
		if ( get_the_time( 'U' ) !== get_the_modified_time( 'U' ) ) {
			$time_string = '<time class="entry-date published" datetime="%1$s">%2$s</time><time class="updated screen-reader-text" datetime="%3$s">%4$s</time>';
		}

		$time_html = sprintf(
			$time_string,
			esc_attr( get_the_date( DATE_W3C ) ),
			esc_html( get_the_date() ),
			esc_attr( get_the_modified_date( DATE_W3C ) ),
			esc_html( get_the_modified_date() )
		);

		printf(
			'<span class="posted-on"><a href="%1$s" rel="bookmark">%2$s</a></span>',
			esc_url( get_permalink() ),
			wp_kses(
				$time_html,
				array(
					'time' => array(
						'class'    => true,
						'datetime' => true,
					),
				)
			)
		);
	}
}

if ( ! function_exists( 'yachtly_posted_by' ) ) {
	/**
	 * Prints HTML with meta information for the current post author.
	 */
	function yachtly_posted_by() {
		$author_name = get_the_author();
		if ( '' === $author_name ) {
			return;
		}
		printf(
			/* translators: %s: post author name. */
			'<span class="byline">' . esc_html__( 'By %s', 'yachtly' ) . '</span>',
			'<span class="author vcard"><a class="url fn n" href="' . esc_url( get_author_posts_url( (int) get_the_author_meta( 'ID' ) ) ) . '">' . esc_html( $author_name ) . '</a></span>'
		);
	}
}

if ( ! function_exists( 'yachtly_post_thumbnail' ) ) {
	/**
	 * Displays the post thumbnail wrapped in a link on archives or a div on singles.
	 *
	 * @param string $size Registered image size name.
	 */
	function yachtly_post_thumbnail( $size = 'yachtly-card' ) {
		if ( post_password_required() || is_attachment() || ! has_post_thumbnail() ) {
			return;
		}

		if ( is_singular() ) {
			echo '<div class="post-thumbnail">';
			the_post_thumbnail( $size, array( 'class' => 'w-100' ) );
			echo '</div>';
			return;
		}

		printf(
			'<a class="post-thumbnail" href="%1$s" aria-hidden="true" tabindex="-1">%2$s</a>',
			esc_url( get_permalink() ),
			wp_get_attachment_image(
				(int) get_post_thumbnail_id(),
				$size,
				false,
				array(
					'alt' => '',
				)
			)
		);
	}
}
