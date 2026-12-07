<?php
namespace Yachtly\PostTypes;

use WP_Post;
use WP_Query;
use Yachtly\Traits\Singleton;

defined( 'ABSPATH' ) || exit;

/**
 * Coastal destination custom post type (managed once, shared across pages).
 */
final class Destination {
	use Singleton;

	public const POST_TYPE = 'destination';
	private const MAX_NUM  = 24;

	/**
	 * Register hooks.
	 */
	protected function hooks() {
		add_action( 'init', array( $this, 'register' ) );
		add_filter( 'enter_title_here', array( $this, 'title_placeholder' ), 10, 2 );
	}

	/**
	 * Register the destination post type without public single views.
	 */
	public function register() {
		register_post_type(
			self::POST_TYPE,
			array(
				'labels'             => array(
					'name'          => __( 'Destinations', 'yachtly' ),
					'singular_name' => __( 'Destination', 'yachtly' ),
					'add_new_item'  => __( 'Add New Destination', 'yachtly' ),
					'edit_item'     => __( 'Edit Destination', 'yachtly' ),
					'all_items'     => __( 'All Destinations', 'yachtly' ),
				),
				'public'             => false,
				'show_ui'            => true,
				'publicly_queryable' => false,
				'has_archive'        => false,
				'supports'           => array( 'title', 'thumbnail', 'page-attributes', 'custom-fields' ),
				'show_in_rest'       => true,
				'menu_icon'          => 'dashicons-location-alt',
			)
		);
	}

	/**
	 * Title placeholder on the destination edit screen.
	 *
	 * @param string   $title Default placeholder.
	 * @param \WP_Post $post  Post being edited.
	 * @return string
	 */
	public function title_placeholder( $title, $post ) {
		return ( $post && self::POST_TYPE === $post->post_type ) ? __( 'Destination name', 'yachtly' ) : $title;
	}

	/**
	 * Bounded list of published destinations.
	 *
	 * @param int $limit Maximum items to fetch.
	 * @return array[]
	 */
	public function get_destinations( $limit = 6 ) {
		$raw_limit         = (int) $limit;
		$bounded_limit     = $raw_limit > 0 ? min( self::MAX_NUM, $raw_limit ) : 6;
		$destination_query = new WP_Query(
			array(
				'post_type'              => self::POST_TYPE,
				'post_status'            => 'publish',
				'has_password'           => false,
				'posts_per_page'         => $bounded_limit,
				'orderby'                => array(
					'menu_order' => 'ASC',
					'date'       => 'ASC',
				),
				'no_found_rows'          => true,
				'update_post_term_cache' => false,
			)
		);

		update_post_thumbnail_cache( $destination_query );

		$items = array();
		foreach ( $destination_query->posts as $destination_post ) {
			if ( $destination_post instanceof WP_Post ) {
				$items[] = $this->format_destination( $destination_post );
			}
		}

		return $items;
	}

	/**
	 * Format a destination post into a plain data array.
	 *
	 * @param WP_Post $destination_post Destination post object.
	 * @return array
	 */
	public function format_destination( WP_Post $destination_post ) {
		$title = trim( html_entity_decode( wp_strip_all_tags( get_the_title( $destination_post ) ), ENT_QUOTES, 'UTF-8' ) );
		if ( '' === $title ) {
			/* translators: %d: destination post ID. */
			$title = sprintf( __( 'Destination #%d', 'yachtly' ), $destination_post->ID );
		}

		$thumb_id     = (int) get_post_thumbnail_id( $destination_post );
		$secondary_id = (int) yachtly_field( 'destination_secondary_image', $destination_post->ID, 0 );
		$map_bg_id    = (int) yachtly_field( 'destination_map_bg', $destination_post->ID, 0 );

		return array(
			'id'                 => $destination_post->ID,
			'title'              => $title,
			'region'             => (string) yachtly_field( 'destination_region', $destination_post->ID, '' ),
			'primary_image_id'   => ( $thumb_id > 0 && wp_attachment_is_image( $thumb_id ) ) ? $thumb_id : 0,
			'secondary_image_id' => ( $secondary_id > 0 && wp_attachment_is_image( $secondary_id ) ) ? $secondary_id : 0,
			'map_bg_id'          => ( $map_bg_id > 0 && wp_attachment_is_image( $map_bg_id ) ) ? $map_bg_id : 0,
		);
	}
}
