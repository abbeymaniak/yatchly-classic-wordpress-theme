<?php
namespace Yachtly\PostTypes;

use WP_Post;
use WP_Query;
use Yachtly\Traits\Singleton;

defined( 'ABSPATH' ) || exit;

/**
 * Charter package custom post type (managed once, shared across pages).
 */
final class Package {
	use Singleton;

	public const POST_TYPE = 'package';
	private const MAX_NUM  = 24;

	/**
	 * Register hooks.
	 */
	protected function hooks() {
		add_action( 'init', array( $this, 'register' ) );
		add_filter( 'enter_title_here', array( $this, 'title_placeholder' ), 10, 2 );
	}

	/**
	 * Register the package post type without public single views.
	 */
	public function register() {
		register_post_type(
			self::POST_TYPE,
			array(
				'labels'             => array(
					'name'          => __( 'Packages', 'yachtly' ),
					'singular_name' => __( 'Package', 'yachtly' ),
					'add_new_item'  => __( 'Add New Package', 'yachtly' ),
					'edit_item'     => __( 'Edit Package', 'yachtly' ),
					'all_items'     => __( 'All Packages', 'yachtly' ),
				),
				'public'             => false,
				'show_ui'            => true,
				'publicly_queryable' => false,
				'has_archive'        => false,
				'supports'           => array( 'title', 'excerpt', 'thumbnail', 'page-attributes', 'custom-fields' ),
				'show_in_rest'       => true,
				'menu_icon'          => 'dashicons-tickets-alt',
			)
		);
	}

	/**
	 * Title placeholder on the package edit screen.
	 *
	 * @param string   $title Default placeholder.
	 * @param \WP_Post $post  Post being edited.
	 * @return string
	 */
	public function title_placeholder( $title, $post ) {
		return ( $post && self::POST_TYPE === $post->post_type ) ? __( 'Package title', 'yachtly' ) : $title;
	}

	/**
	 * Bounded list of published packages.
	 *
	 * @param int $limit Maximum items to fetch.
	 * @return array[]
	 */
	public function get_packages( $limit = 4 ) {
		$raw_limit     = (int) $limit;
		$bounded_limit = $raw_limit > 0 ? min( self::MAX_NUM, $raw_limit ) : 4;
		$package_query = new WP_Query(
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

		update_post_thumbnail_cache( $package_query );

		$items = array();
		foreach ( $package_query->posts as $package_post ) {
			if ( $package_post instanceof WP_Post ) {
				$items[] = $this->format_package( $package_post );
			}
		}

		return $items;
	}

	/**
	 * Format a package post into a plain data array.
	 *
	 * @param WP_Post $package_post Package post object.
	 * @return array
	 */
	public function format_package( WP_Post $package_post ) {
		$title = trim( html_entity_decode( wp_strip_all_tags( get_the_title( $package_post ) ), ENT_QUOTES, 'UTF-8' ) );
		if ( '' === $title ) {
			/* translators: %d: package post ID. */
			$title = sprintf( __( 'Package #%d', 'yachtly' ), $package_post->ID );
		}

		$description = trim( html_entity_decode( wp_strip_all_tags( (string) get_the_excerpt( $package_post ) ), ENT_QUOTES, 'UTF-8' ) );
		$thumb_id    = (int) get_post_thumbnail_id( $package_post );
		$link        = yachtly_field( 'package_link', $package_post->ID );

		return array(
			'id'          => $package_post->ID,
			'title'       => $title,
			'description' => $description,
			'price'       => trim( (string) yachtly_field( 'package_price', $package_post->ID, '' ) ),
			'period'      => trim( (string) yachtly_field( 'package_period', $package_post->ID, '' ) ),
			'image_id'    => ( $thumb_id > 0 && wp_attachment_is_image( $thumb_id ) ) ? $thumb_id : 0,
			'link'        => is_array( $link ) ? $link : array(),
		);
	}
}
