<?php
namespace Yachtly\PostTypes;

use WP_Post;
use WP_Query;
use Yachtly\Core\AdminCustomizer;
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
	 * Register the crew post type and listing pagination rewrite rule.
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

		// Ensure /our-crew/page/{n}/ resolves to the Crew listing page rather than a crew CPT single named "page".
		add_rewrite_rule(
			'^our-crew/page/([0-9]+)/?$',
			'index.php?pagename=our-crew&paged=$matches[1]',
			'top'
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
	 * Bounded list of published, non-password-protected crew members.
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
		update_post_thumbnail_cache( $crew_query );

		$items = array();
		foreach ( $crew_query->posts as $crew_post ) {
			if ( ! ( $crew_post instanceof WP_Post ) ) {
				continue;
			}
			$formatted = $this->format_crew_member( $crew_post );
			if ( '' !== $formatted['name'] ) {
				$items[] = $formatted;
			}
		}

		return $items;
	}

	/**
	 * Paginated list of published, non-password-protected crew members for the Crew listing page.
	 *
	 * @param int $paged    Current page number (1-indexed).
	 * @param int $per_page Number of crew members per page (bounded to 1..MAX_NUM).
	 * @return array
	 */
	public function get_paginated_crew( $paged = 1, $per_page = 8 ) {
		$current_page  = max( 1, absint( $paged ) );
		$bounded_limit = max( 1, min( self::MAX_NUM, absint( $per_page ) ) );

		$crew_query = new WP_Query(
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
		update_post_thumbnail_cache( $crew_query );

		$items = array();
		foreach ( $crew_query->posts as $crew_post ) {
			if ( ! ( $crew_post instanceof WP_Post ) ) {
				continue;
			}
			$formatted = $this->format_crew_member( $crew_post );
			if ( '' !== $formatted['name'] ) {
				$items[] = $formatted;
			}
		}

		return array(
			'items'         => $items,
			'max_num_pages' => (int) $crew_query->max_num_pages,
			'total'         => (int) $crew_query->found_posts,
			'current_page'  => $current_page,
		);
	}

	/**
	 * Format a single crew member into a plain summary data array.
	 *
	 * @param WP_Post $crew_post Crew post object.
	 * @return array
	 */
	public function format_crew_member( WP_Post $crew_post ) {
		$thumb_id = (int) get_post_thumbnail_id( $crew_post );
		$image_id = ( $thumb_id > 0 && wp_attachment_is_image( $thumb_id ) ) ? $thumb_id : 0;

		return array(
			'id'       => $crew_post->ID,
			'name'     => trim( html_entity_decode( wp_strip_all_tags( get_the_title( $crew_post ) ), ENT_QUOTES, 'UTF-8' ) ),
			'url'      => (string) get_permalink( $crew_post ),
			'image_id' => $image_id,
			'role'     => $this->to_trimmed_string( yachtly_field( 'crew_role', $crew_post->ID, '' ) ),
			'socials'  => $this->get_sanitized_socials( $crew_post->ID ),
		);
	}

	/**
	 * Read full single-crew detail SCF fields with typed fallbacks, scheme validation, and sanitized CF7 shortcode.
	 *
	 * @param int $post_id Crew post ID.
	 * @return array
	 */
	public function get_single_details( $post_id ) {
		$post_id = absint( $post_id );

		if ( 0 === $post_id ) {
			return array(
				'banner_title'       => '',
				'banner_image'       => 0,
				'detail_image'       => 0,
				'role'               => '',
				'tagline'            => '',
				'email'              => '',
				'phone'              => '',
				'phone_href'         => '',
				'website'            => '',
				'website_label'      => '',
				'socials'            => array(),
				'experience_heading' => '',
				'experience_text'    => '',
				'skills'             => array(),
				'contact_subtitle'   => '',
				'contact_heading'    => '',
				'contact_shortcode'  => '',
			);
		}

		$banner_image = $this->resolve_image_id( yachtly_field( 'crew_banner_image', $post_id, 0 ) );
		$detail_image = $this->resolve_image_id( yachtly_field( 'crew_detail_image', $post_id, 0 ) );
		if ( 0 === $detail_image ) {
			$thumb_id     = (int) get_post_thumbnail_id( $post_id );
			$detail_image = ( $thumb_id > 0 && wp_attachment_is_image( $thumb_id ) ) ? $thumb_id : 0;
		}

		$raw_email = $this->to_trimmed_string( yachtly_field( 'crew_email', $post_id, '' ) );
		$email     = is_email( $raw_email ) ? sanitize_email( $raw_email ) : '';

		$phone      = $this->to_trimmed_string( yachtly_field( 'crew_phone', $post_id, '' ) );
		$phone_href = '' !== $phone ? preg_replace( '/[^0-9+]/', '', $phone ) : '';
		if ( null === $phone_href || '' === trim( $phone_href, '+' ) ) {
			$phone_href = '';
		}

		$raw_website   = $this->to_trimmed_string( yachtly_field( 'crew_website', $post_id, '' ) );
		$website       = $this->sanitize_http_url( $raw_website );
		$website_label = '';
		if ( '' !== $website ) {
			$stripped      = preg_replace( '#^https?://#i', '', $website );
			$website_label = is_string( $stripped ) ? rtrim( $stripped, '/' ) : $website;
		}

		$raw_skills = yachtly_field( 'crew_skills', $post_id, array() );
		$skills     = $this->normalize_skills( is_array( $raw_skills ) ? $raw_skills : array() );

		$raw_shortcode     = $this->to_trimmed_string( yachtly_field( 'crew_contact_form_shortcode', $post_id, '' ) );
		$contact_shortcode = AdminCustomizer::sanitize_cf7_shortcode( $raw_shortcode );

		return array(
			'banner_title'       => $this->to_trimmed_string( yachtly_field( 'crew_banner_title', $post_id, '' ) ),
			'banner_image'       => $banner_image,
			'detail_image'       => $detail_image,
			'role'               => $this->to_trimmed_string( yachtly_field( 'crew_role', $post_id, '' ) ),
			'tagline'            => $this->to_trimmed_string( yachtly_field( 'crew_tagline', $post_id, '' ) ),
			'email'              => $email,
			'phone'              => $phone,
			'phone_href'         => $phone_href,
			'website'            => $website,
			'website_label'      => $website_label,
			'socials'            => $this->get_sanitized_socials( $post_id ),
			'experience_heading' => $this->to_trimmed_string( yachtly_field( 'crew_experience_heading', $post_id, '' ) ),
			'experience_text'    => $this->to_trimmed_string( yachtly_field( 'crew_experience_text', $post_id, '' ) ),
			'skills'             => $skills,
			'contact_subtitle'   => $this->to_trimmed_string( yachtly_field( 'crew_contact_subtitle', $post_id, '' ) ),
			'contact_heading'    => $this->to_trimmed_string( yachtly_field( 'crew_contact_heading', $post_id, '' ) ),
			'contact_shortcode'  => $contact_shortcode,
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

	/**
	 * Validate an image attachment ID.
	 *
	 * @param mixed $raw_value Raw attachment ID or array with ID.
	 * @return int
	 */
	private function resolve_image_id( $raw_value ) {
		if ( is_array( $raw_value ) && isset( $raw_value['ID'] ) && is_scalar( $raw_value['ID'] ) ) {
			$attachment_id = absint( $raw_value['ID'] );
		} elseif ( is_scalar( $raw_value ) ) {
			$attachment_id = absint( $raw_value );
		} else {
			return 0;
		}

		return ( $attachment_id > 0 && wp_attachment_is_image( $attachment_id ) ) ? $attachment_id : 0;
	}

	/**
	 * Restrict a URL strictly to http/https schemes.
	 *
	 * @param string $raw_url Raw URL string.
	 * @return string
	 */
	private function sanitize_http_url( $raw_url ) {
		if ( '' === $raw_url ) {
			return '';
		}
		$clean = esc_url_raw( $raw_url, array( 'http', 'https' ) );
		if ( '' === $clean || ! preg_match( '#^https?://#i', $clean ) ) {
			return '';
		}

		return $clean;
	}

	/**
	 * Read and sanitize social profile links for a crew post.
	 *
	 * @param int $post_id Crew post ID.
	 * @return array<string, string>
	 */
	private function get_sanitized_socials( $post_id ) {
		return array(
			'facebook'  => $this->sanitize_http_url( $this->to_trimmed_string( yachtly_field( 'crew_facebook', $post_id, '' ) ) ),
			'twitter'   => $this->sanitize_http_url( $this->to_trimmed_string( yachtly_field( 'crew_twitter', $post_id, '' ) ) ),
			'youtube'   => $this->sanitize_http_url( $this->to_trimmed_string( yachtly_field( 'crew_youtube', $post_id, '' ) ) ),
			'pinterest' => $this->sanitize_http_url( $this->to_trimmed_string( yachtly_field( 'crew_pinterest', $post_id, '' ) ) ),
			'instagram' => $this->sanitize_http_url( $this->to_trimmed_string( yachtly_field( 'crew_instagram', $post_id, '' ) ) ),
		);
	}

	/**
	 * Normalize skill progress repeater rows into bounded 0..100 values.
	 *
	 * @param array $raw_skills Raw repeater rows.
	 * @return array[]
	 */
	private function normalize_skills( array $raw_skills ) {
		$skills = array();

		foreach ( $raw_skills as $row ) {
			if ( ! is_array( $row ) ) {
				continue;
			}
			$label = isset( $row['label'] ) ? $this->to_trimmed_string( $row['label'] ) : '';
			if ( '' === $label ) {
				continue;
			}
			$raw_percent = isset( $row['percent'] ) && is_scalar( $row['percent'] ) ? (int) $row['percent'] : 0;
			$percent     = max( 0, min( 100, $raw_percent ) );

			$skills[] = array(
				'label'   => $label,
				'percent' => $percent,
			);
		}

		return $skills;
	}
}
