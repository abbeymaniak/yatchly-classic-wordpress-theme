<?php
namespace Yachtly\PostTypes;

use WP_Post;
use WP_Query;
use Yachtly\Traits\Singleton;

defined( 'ABSPATH' ) || exit;

/**
 * Crew member custom post type and reusable queries.
 */
final class Crew {
	use Singleton;

	public const POST_TYPE = 'crew';
	private const MAX_NUM  = 24;

	/**
	 * Register hooks.
	 */
	protected function hooks() {
		add_action( 'init', array( $this, 'register' ) );
		add_filter( 'enter_title_here', array( $this, 'title_placeholder' ), 10, 2 );
	}

	/**
	 * Register the crew post type.
	 */
	public function register() {
		register_post_type(
			self::POST_TYPE,
			array(
				'labels'       => array(
					'name'          => __( 'Crew', 'yachtly' ),
					'singular_name' => __( 'Crew Member', 'yachtly' ),
					'add_new_item'  => __( 'Add New Crew Member', 'yachtly' ),
					'edit_item'     => __( 'Edit Crew Member', 'yachtly' ),
					'all_items'     => __( 'All Crew', 'yachtly' ),
				),
				'public'       => true,
				'has_archive'  => false,
				'rewrite'      => array(
					'slug'       => 'our-crew',
					'with_front' => false,
				),
				'supports'     => array( 'title', 'editor', 'thumbnail', 'excerpt', 'page-attributes', 'custom-fields' ),
				'show_in_rest' => true,
				'menu_icon'    => 'dashicons-groups',
			)
		);
	}

	/**
	 * Title placeholder on the crew edit screen.
	 *
	 * @param string   $title Default placeholder.
	 * @param \WP_Post $post  Post being edited.
	 * @return string
	 */
	public function title_placeholder( $title, $post ) {
		return ( $post && self::POST_TYPE === $post->post_type ) ? __( 'Crew member full name', 'yachtly' ) : $title;
	}

	/**
	 * Bounded list of published crew members.
	 *
	 * @param int $limit Maximum items to fetch.
	 * @return array[]
	 */
	public function get_crew( $limit = 4 ) {
		$bounded_limit = max( 1, min( self::MAX_NUM, absint( $limit ) ) );
		$crew_query    = new WP_Query(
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
		foreach ( $crew_query->posts as $crew_post ) {
			if ( $crew_post instanceof WP_Post ) {
				$items[] = $this->format_crew_member( $crew_post );
			}
		}

		return $items;
	}

	/**
	 * Format a single crew member into a plain data array.
	 *
	 * @param WP_Post $crew_post Crew post object.
	 * @return array
	 */
	public function format_crew_member( WP_Post $crew_post ) {
		return array(
			'id'       => $crew_post->ID,
			'name'     => html_entity_decode( wp_strip_all_tags( get_the_title( $crew_post ) ), ENT_QUOTES, 'UTF-8' ),
			'url'      => (string) get_permalink( $crew_post ),
			'image_id' => (int) get_post_thumbnail_id( $crew_post ),
			'role'     => (string) yachtly_field( 'crew_role', $crew_post->ID, '' ),
			'socials'  => array(
				'facebook'  => (string) yachtly_field( 'crew_facebook', $crew_post->ID, '' ),
				'twitter'   => (string) yachtly_field( 'crew_twitter', $crew_post->ID, '' ),
				'youtube'   => (string) yachtly_field( 'crew_youtube', $crew_post->ID, '' ),
				'pinterest' => (string) yachtly_field( 'crew_pinterest', $crew_post->ID, '' ),
			),
		);
	}
}
