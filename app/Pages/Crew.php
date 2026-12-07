<?php
namespace Yachtly\Pages;

use WP_Query;
use Yachtly\Traits\Singleton;

defined( 'ABSPATH' ) || exit;

/**
 * Our Crew listing page and single-crew helper service.
 */
final class Crew {
	use Singleton;

	public const TEMPLATE = 'template-crew.php';

	/**
	 * Per-request language-keyed cache for get_listing_page().
	 *
	 * @var array<string, array>
	 */
	private $listing_page_cache = array();

	/**
	 * Register hooks.
	 */
	protected function hooks() {
		// No page-specific scripts required; native <progress> meters and CF7 handle interactivity cleanly.
	}

	/**
	 * Read Crew listing page SCF fields with typed, sanitized fallbacks.
	 *
	 * @param int $page_id Listing page ID.
	 * @return array
	 */
	public function get_contents( $page_id ) {
		$page_id = absint( $page_id );

		if ( 0 === $page_id ) {
			return array(
				'banner_title'      => '',
				'banner_breadcrumb' => '',
				'banner_image'      => 0,
				'section_subtitle'  => '',
				'title_accent'      => '',
				'title_rest'        => '',
				'per_page'          => 8,
				'empty_text'        => '',
			);
		}

		$banner_id = $this->resolve_image_id( yachtly_field( 'crew_page_banner_image', $page_id, 0 ) );

		$raw_per_page_val = yachtly_field( 'crew_page_per_page', $page_id, 8 );
		$raw_per_page     = is_scalar( $raw_per_page_val ) ? absint( $raw_per_page_val ) : 8;
		$per_page         = $raw_per_page > 0 ? min( 24, $raw_per_page ) : 8;

		return array(
			'banner_title'      => $this->to_trimmed_string( yachtly_field( 'crew_page_banner_title', $page_id, '' ) ),
			'banner_breadcrumb' => $this->to_trimmed_string( yachtly_field( 'crew_page_banner_breadcrumb', $page_id, '' ) ),
			'banner_image'      => $banner_id,
			'section_subtitle'  => $this->to_trimmed_string( yachtly_field( 'crew_page_subtitle', $page_id, '' ) ),
			'title_accent'      => $this->to_trimmed_string( yachtly_field( 'crew_page_title_accent', $page_id, '' ) ),
			'title_rest'        => $this->to_trimmed_string( yachtly_field( 'crew_page_title_rest', $page_id, '' ) ),
			'per_page'          => $per_page,
			'empty_text'        => $this->to_trimmed_string( yachtly_field( 'crew_page_empty_text', $page_id, '' ) ),
		);
	}

	/**
	 * Locate the published Crew listing page in the active language for breadcrumbs and banner fallbacks.
	 *
	 * @return array{id:int,title:string,url:string,banner_image:int}
	 */
	public function get_listing_page() {
		$lang_key = function_exists( 'pll_current_language' ) ? (string) pll_current_language() : 'default';
		if ( '' === $lang_key ) {
			$lang_key = 'default';
		}

		if ( isset( $this->listing_page_cache[ $lang_key ] ) ) {
			return $this->listing_page_cache[ $lang_key ];
		}

		$base_query_args = array(
			'post_type'              => 'page',
			'post_status'            => 'publish',
			'has_password'           => false,
			'posts_per_page'         => 1,
			'fields'                 => 'ids',
			// phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- Bounded single-row lookup of the page assigned to template-crew.php.
			'meta_key'               => '_wp_page_template',
			// phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value -- Bounded single-row lookup of the page assigned to template-crew.php.
			'meta_value'             => self::TEMPLATE,
			'no_found_rows'          => true,
			'update_post_term_cache' => false,
		);

		$page_id = 0;
		if ( 'default' !== $lang_key ) {
			$lang_query = new WP_Query( array_merge( $base_query_args, array( 'lang' => $lang_key ) ) );
			if ( ! empty( $lang_query->posts ) ) {
				$page_id = (int) $lang_query->posts[0];
			}
		}

		if ( 0 === $page_id ) {
			$fallback_query = new WP_Query( array_merge( $base_query_args, array( 'lang' => '' ) ) );
			$page_id        = ! empty( $fallback_query->posts ) ? yachtly_translate_page_id( (int) $fallback_query->posts[0] ) : 0;
		}

		if ( ! $page_id || 'publish' !== get_post_status( $page_id ) || post_password_required( $page_id ) ) {
			$this->listing_page_cache[ $lang_key ] = array(
				'id'           => 0,
				'title'        => '',
				'url'          => '',
				'banner_image' => 0,
			);
			return $this->listing_page_cache[ $lang_key ];
		}

		$banner_id = $this->resolve_image_id( yachtly_field( 'crew_page_banner_image', $page_id, 0 ) );

		$this->listing_page_cache[ $lang_key ] = array(
			'id'           => $page_id,
			'title'        => trim( html_entity_decode( wp_strip_all_tags( get_the_title( $page_id ) ), ENT_QUOTES, 'UTF-8' ) ),
			'url'          => (string) get_permalink( $page_id ),
			'banner_image' => $banner_id,
		);
		return $this->listing_page_cache[ $lang_key ];
	}

	/**
	 * Reset the per-request listing page cache (useful in tests).
	 */
	public function reset_cache() {
		$this->listing_page_cache = array();
	}

	/**
	 * Social profile icon metadata shared across crew listing and detail templates.
	 *
	 * @return array<string, array{label:string,icon:string}>
	 */
	public function get_social_meta() {
		return array(
			'facebook'  => array(
				'label' => __( 'Facebook', 'yachtly' ),
				'icon'  => 'fa-brands fa-facebook-f',
			),
			'twitter'   => array(
				'label' => __( 'X (Twitter)', 'yachtly' ),
				'icon'  => 'fa-brands fa-x-twitter',
			),
			'youtube'   => array(
				'label' => __( 'YouTube', 'yachtly' ),
				'icon'  => 'fa-brands fa-youtube',
			),
			'pinterest' => array(
				'label' => __( 'Pinterest', 'yachtly' ),
				'icon'  => 'fa-brands fa-pinterest-p',
			),
			'instagram' => array(
				'label' => __( 'Instagram', 'yachtly' ),
				'icon'  => 'fa-brands fa-instagram',
			),
		);
	}

	/**
	 * Validate an image attachment ID from scalar or ACF image array formats.
	 *
	 * @param mixed $raw_value Raw attachment ID or array containing ID.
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
	 * Safely convert a scalar value to a trimmed string.
	 *
	 * @param mixed $value Raw value.
	 * @return string
	 */
	private function to_trimmed_string( $value ) {
		return is_scalar( $value ) ? trim( (string) $value ) : '';
	}
}
