<?php
namespace Yachtly\PostTypes;

use WP_Post;
use WP_Query;
use Yachtly\Traits\Singleton;

defined( 'ABSPATH' ) || exit;

/**
 * Yacht custom post type and reusable fleet queries.
 */
final class Yacht {
	use Singleton;

	public const POST_TYPE = 'yacht';
	private const MAX_NUM  = 24;

	/**
	 * Register hooks.
	 */
	protected function hooks() {
		add_action( 'init', array( $this, 'register' ) );
		add_filter( 'enter_title_here', array( $this, 'title_placeholder' ), 10, 2 );
	}

	/**
	 * Register the yacht post type.
	 */
	public function register() {
		register_post_type(
			self::POST_TYPE,
			array(
				'labels'       => array(
					'name'          => __( 'Yachts', 'yachtly' ),
					'singular_name' => __( 'Yacht', 'yachtly' ),
					'add_new_item'  => __( 'Add New Yacht', 'yachtly' ),
					'edit_item'     => __( 'Edit Yacht', 'yachtly' ),
					'all_items'     => __( 'All Yachts', 'yachtly' ),
				),
				'public'       => true,
				'has_archive'  => false,
				'rewrite'      => array(
					'slug'       => 'yachts',
					'with_front' => false,
				),
				'supports'     => array( 'title', 'editor', 'thumbnail', 'excerpt', 'page-attributes', 'custom-fields' ),
				'show_in_rest' => true,
				'menu_icon'    => 'dashicons-palmtree',
			)
		);
	}

	/**
	 * Title placeholder on the yacht edit screen.
	 *
	 * @param string   $title Default placeholder.
	 * @param \WP_Post $post  Post being edited.
	 * @return string
	 */
	public function title_placeholder( $title, $post ) {
		return ( $post && self::POST_TYPE === $post->post_type ) ? __( 'Yacht name', 'yachtly' ) : $title;
	}

	/**
	 * Bounded list of published yachts for templates.
	 *
	 * @param int $limit Maximum items to fetch.
	 * @return array[]
	 */
	public function get_yachts( $limit = 8 ) {
		$bounded_limit = max( 1, min( self::MAX_NUM, absint( $limit ) ) );
		$yacht_query   = new WP_Query(
			array(
				'post_type'              => self::POST_TYPE,
				'post_status'            => 'publish',
				'posts_per_page'         => $bounded_limit,
				'orderby'                => array(
					'menu_order' => 'ASC',
					'date'       => 'DESC',
				),
				'no_found_rows'          => true,
				'update_post_term_cache' => false,
			)
		);

		$items = array();
		foreach ( $yacht_query->posts as $yacht_post ) {
			if ( $yacht_post instanceof WP_Post ) {
				$items[] = $this->format_yacht( $yacht_post );
			}
		}

		return $items;
	}

	/**
	 * Format a single yacht post into a plain data array.
	 *
	 * @param WP_Post $yacht_post Yacht post object.
	 * @return array
	 */
	public function format_yacht( WP_Post $yacht_post ) {
		$excerpt = has_excerpt( $yacht_post )
			? get_the_excerpt( $yacht_post )
			: yachtly_truncate( $yacht_post->post_content, 160 );

		return array(
			'id'       => $yacht_post->ID,
			'title'    => html_entity_decode( wp_strip_all_tags( get_the_title( $yacht_post ) ), ENT_QUOTES, 'UTF-8' ),
			'url'      => (string) get_permalink( $yacht_post ),
			'excerpt'  => (string) $excerpt,
			'image_id' => (int) get_post_thumbnail_id( $yacht_post ),
			'beds'     => (string) yachtly_field( 'yacht_beds', $yacht_post->ID, '' ),
			'guests'   => (string) yachtly_field( 'yacht_guests', $yacht_post->ID, '' ),
			'length'   => (string) yachtly_field( 'yacht_length', $yacht_post->ID, '' ),
			'price'    => (string) yachtly_field( 'yacht_price', $yacht_post->ID, '' ),
		);
	}
}
