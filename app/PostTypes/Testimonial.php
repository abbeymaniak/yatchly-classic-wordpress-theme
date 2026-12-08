<?php
namespace Yachtly\PostTypes;

use WP_Post;
use WP_Query;
use Yachtly\Traits\Singleton;

defined( 'ABSPATH' ) || exit;

/**
 * Client testimonial custom post type (managed once, shared across pages).
 */
final class Testimonial {
	use Singleton;

	public const POST_TYPE = 'testimonial';
	private const MAX_NUM  = 24;

	/**
	 * Register hooks.
	 */
	protected function hooks() {
		add_action( 'init', array( $this, 'register' ) );
		add_filter( 'enter_title_here', array( $this, 'title_placeholder' ), 10, 2 );
	}

	/**
	 * Register the testimonial post type without public single views.
	 */
	public function register() {
		register_post_type(
			self::POST_TYPE,
			array(
				'labels'             => array(
					'name'          => __( 'Testimonials', 'yachtly' ),
					'singular_name' => __( 'Testimonial', 'yachtly' ),
					'add_new_item'  => __( 'Add New Testimonial', 'yachtly' ),
					'edit_item'     => __( 'Edit Testimonial', 'yachtly' ),
					'all_items'     => __( 'All Testimonials', 'yachtly' ),
				),
				'public'             => false,
				'show_ui'            => true,
				'publicly_queryable' => false,
				'has_archive'        => false,
				'supports'           => array( 'title', 'thumbnail', 'page-attributes', 'custom-fields' ),
				'show_in_rest'       => true,
				'menu_icon'          => 'dashicons-format-quote',
			)
		);
	}

	/**
	 * Title placeholder on the testimonial edit screen.
	 *
	 * @param string   $title Default placeholder.
	 * @param \WP_Post $post  Post being edited.
	 * @return string
	 */
	public function title_placeholder( $title, $post ) {
		return ( $post && self::POST_TYPE === $post->post_type ) ? __( 'Reviewer full name', 'yachtly' ) : $title;
	}

	/**
	 * Bounded list of published, non-password-protected testimonials.
	 *
	 * @param int $limit Maximum items to fetch.
	 * @return array[]
	 */
	public function get_testimonials( $limit = 6 ) {
		$bounded_limit     = max( 1, min( self::MAX_NUM, absint( $limit ) ) );
		$testimonial_query = new WP_Query(
			array(
				'post_type'              => self::POST_TYPE,
				'post_status'            => 'publish',
				'has_password'           => false,
				'posts_per_page'         => $bounded_limit,
				'orderby'                => array(
					'menu_order' => 'ASC',
					'date'       => 'DESC',
				),
				'no_found_rows'          => true,
				'update_post_term_cache' => false,
			)
		);
		update_post_thumbnail_cache( $testimonial_query );

		$items = array();
		foreach ( $testimonial_query->posts as $testimonial_post ) {
			if ( ! ( $testimonial_post instanceof WP_Post ) ) {
				continue;
			}
			$formatted = $this->format_testimonial( $testimonial_post );
			if ( '' !== $formatted['author_name'] || '' !== $formatted['quote'] ) {
				$items[] = $formatted;
			}
		}

		return $items;
	}

	/**
	 * Format a testimonial post into a plain, sanitized data array.
	 *
	 * @param WP_Post $testimonial_post Testimonial post object.
	 * @return array
	 */
	public function format_testimonial( WP_Post $testimonial_post ) {
		$thumb_id  = (int) get_post_thumbnail_id( $testimonial_post );
		$avatar_id = ( $thumb_id > 0 && wp_attachment_is_image( $thumb_id ) ) ? $thumb_id : 0;

		$raw_rating = yachtly_field( 'testimonial_rating', $testimonial_post->ID, 5 );
		$rating     = ( is_scalar( $raw_rating ) && '' !== trim( (string) $raw_rating ) )
			? max( 1, min( 5, (int) $raw_rating ) )
			: 5;

		return array(
			'id'          => $testimonial_post->ID,
			'author_name' => trim( html_entity_decode( wp_strip_all_tags( get_the_title( $testimonial_post ) ), ENT_QUOTES, 'UTF-8' ) ),
			'author_role' => $this->to_trimmed_string( yachtly_field( 'testimonial_author_role', $testimonial_post->ID, '' ) ),
			'quote'       => $this->to_trimmed_string( yachtly_field( 'testimonial_quote', $testimonial_post->ID, '' ) ),
			'rating'      => $rating,
			'avatar_id'   => $avatar_id,
		);
	}

	/**
	 * Safely convert a scalar value to a trimmed string.
	 *
	 * @param mixed $value Raw value.
	 * @return string
	 */
	private function to_trimmed_string( $value ) {
		return is_scalar( $value ) ? trim( (string) $value ) : '';
	}
}
