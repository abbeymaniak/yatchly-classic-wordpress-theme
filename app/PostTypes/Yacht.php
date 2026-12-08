<?php
namespace Yachtly\PostTypes;

use WP_Post;
use WP_Query;
use Yachtly\Core\AdminCustomizer;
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

		// Ensure /yachts/page/{n}/ resolves to the Yachts listing page rather than a yacht CPT single named "page".
		add_rewrite_rule(
			'^yachts/page/([0-9]+)/?$',
			'index.php?pagename=yachts&paged=$matches[1]',
			'top'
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
		update_post_thumbnail_cache( $yacht_query );

		$items = array();
		foreach ( $yacht_query->posts as $yacht_post ) {
			if ( $yacht_post instanceof WP_Post ) {
				$items[] = $this->format_yacht( $yacht_post );
			}
		}

		return $items;
	}

	/**
	 * Paginated list of published yachts for the Yachts listing page.
	 *
	 * @param int $paged    Current page number (1-indexed).
	 * @param int $per_page Number of yachts per page (bounded to 1..MAX_NUM).
	 * @return array
	 */
	public function get_paginated_yachts( $paged = 1, $per_page = 9 ) {
		$current_page  = max( 1, absint( $paged ) );
		$bounded_limit = max( 1, min( self::MAX_NUM, absint( $per_page ) ) );

		$yacht_query = new WP_Query(
			array(
				'post_type'              => self::POST_TYPE,
				'post_status'            => 'publish',
				'has_password'           => false,
				'posts_per_page'         => $bounded_limit,
				'paged'                  => $current_page,
				'orderby'                => array(
					'menu_order' => 'ASC',
					'date'       => 'DESC',
				),
				'no_found_rows'          => false,
				'update_post_term_cache' => false,
			)
		);
		update_post_thumbnail_cache( $yacht_query );

		$items = array();
		foreach ( $yacht_query->posts as $yacht_post ) {
			if ( $yacht_post instanceof WP_Post ) {
				$items[] = $this->format_yacht( $yacht_post );
			}
		}

		return array(
			'items'         => $items,
			'max_num_pages' => (int) $yacht_query->max_num_pages,
			'total'         => (int) $yacht_query->found_posts,
			'current_page'  => $current_page,
		);
	}

	/**
	 * Related yachts for the single-yacht sidebar, excluding the current yacht without post__not_in.
	 *
	 * @param int $exclude_id Current yacht post ID to omit.
	 * @param int $limit      Maximum items to return.
	 * @return array[]
	 */
	public function get_related_yachts( $exclude_id, $limit = 3 ) {
		$exclude_id    = absint( $exclude_id );
		$bounded_limit = max( 1, min( 12, absint( $limit ) ) );
		$candidates    = $this->get_yachts( min( self::MAX_NUM, $bounded_limit + 1 ) );

		$related = array();
		foreach ( $candidates as $candidate ) {
			if ( (int) $candidate['id'] === $exclude_id ) {
				continue;
			}
			$related[] = $candidate;
			if ( count( $related ) >= $bounded_limit ) {
				break;
			}
		}

		return $related;
	}

	/**
	 * Format a single yacht post into a plain summary data array.
	 *
	 * @param WP_Post $yacht_post Yacht post object.
	 * @return array
	 */
	public function format_yacht( WP_Post $yacht_post ) {
		$excerpt = has_excerpt( $yacht_post )
			? html_entity_decode( wp_strip_all_tags( get_the_excerpt( $yacht_post ) ), ENT_QUOTES, 'UTF-8' )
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

	/**
	 * Read full single-yacht detail SCF fields with typed fallbacks and sanitized shortcodes.
	 *
	 * @param int $post_id Yacht post ID.
	 * @return array
	 */
	public function get_single_details( $post_id ) {
		$post_id = absint( $post_id );

		if ( 0 === $post_id ) {
			return array(
				'banner_title'           => '',
				'banner_image'           => 0,
				'gallery'                => array(),
				'overview_heading'       => '',
				'specs'                  => array(),
				'additional_description' => '',
				'requirements_heading'   => '',
				'requirements'           => array(),
				'show_share'             => false,
				'question_heading'       => '',
				'question_shortcode'     => '',
				'booking_heading'        => '',
				'booking_shortcode'      => '',
				'compare_heading'        => '',
			);
		}

		$raw_gallery = yachtly_field( 'yacht_gallery', $post_id, array() );
		$gallery_ids = array();
		if ( is_array( $raw_gallery ) ) {
			foreach ( $raw_gallery as $gallery_item ) {
				$img_id = is_array( $gallery_item ) && isset( $gallery_item['ID'] )
					? absint( $gallery_item['ID'] )
					: absint( $gallery_item );
				if ( $img_id > 0 && wp_attachment_is_image( $img_id ) ) {
					$gallery_ids[] = $img_id;
				}
			}
		}

		if ( empty( $gallery_ids ) ) {
			$thumb_id = (int) get_post_thumbnail_id( $post_id );
			if ( $thumb_id > 0 && wp_attachment_is_image( $thumb_id ) ) {
				$gallery_ids[] = $thumb_id;
			}
		}

		$raw_specs = yachtly_field( 'yacht_specs', $post_id, array() );
		$specs     = array();
		if ( is_array( $raw_specs ) ) {
			foreach ( $raw_specs as $spec_row ) {
				if ( ! is_array( $spec_row ) ) {
					continue;
				}
				$label = isset( $spec_row['label'] ) ? trim( (string) $spec_row['label'] ) : '';
				$value = isset( $spec_row['value'] ) ? trim( (string) $spec_row['value'] ) : '';
				if ( '' !== $label && '' !== $value ) {
					$specs[] = array(
						'label' => $label,
						'value' => $value,
					);
				}
			}
		}

		$raw_requirements = yachtly_field( 'yacht_requirements', $post_id, array() );
		$requirements     = array();
		if ( is_array( $raw_requirements ) ) {
			foreach ( $raw_requirements as $req_row ) {
				if ( ! is_array( $req_row ) ) {
					continue;
				}
				$req_text = isset( $req_row['text'] ) ? trim( (string) $req_row['text'] ) : '';
				if ( '' !== $req_text ) {
					$requirements[] = $req_text;
				}
			}
		}

		$show_share_raw = yachtly_field( 'yacht_show_share', $post_id, null );
		$show_share     = null === $show_share_raw ? true : (bool) $show_share_raw;

		$raw_banner_image = (int) yachtly_field( 'yacht_banner_image', $post_id, 0 );
		$banner_image     = ( $raw_banner_image > 0 && wp_attachment_is_image( $raw_banner_image ) ) ? $raw_banner_image : 0;

		return array(
			'banner_title'           => (string) yachtly_field( 'yacht_banner_title', $post_id, '' ),
			'banner_image'           => $banner_image,
			'gallery'                => $gallery_ids,
			'overview_heading'       => (string) yachtly_field( 'yacht_overview_heading', $post_id, '' ),
			'specs'                  => $specs,
			'additional_description' => (string) yachtly_field( 'yacht_additional_description', $post_id, '' ),
			'requirements_heading'   => (string) yachtly_field( 'yacht_requirements_heading', $post_id, '' ),
			'requirements'           => $requirements,
			'show_share'             => $show_share,
			'question_heading'       => (string) yachtly_field( 'yacht_question_heading', $post_id, '' ),
			'question_shortcode'     => AdminCustomizer::sanitize_cf7_shortcode( (string) yachtly_field( 'yacht_question_form_shortcode', $post_id, '' ) ),
			'booking_heading'        => (string) yachtly_field( 'yacht_booking_heading', $post_id, '' ),
			'booking_shortcode'      => AdminCustomizer::sanitize_cf7_shortcode( (string) yachtly_field( 'yacht_booking_form_shortcode', $post_id, '' ) ),
			'compare_heading'        => (string) yachtly_field( 'yacht_compare_heading', $post_id, '' ),
		);
	}
}
