<?php
namespace Yachtly\Pages;

use WP_Query;
use Yachtly\PostTypes\Yacht;
use Yachtly\Traits\Singleton;

defined( 'ABSPATH' ) || exit;

/**
 * Yachts listing and single-yacht detail assets, SCF getters, and helpers.
 */
final class Yachts {
	use Singleton;

	public const TEMPLATE       = 'template-yachts.php';
	private const SCRIPT_HANDLE = 'yachtly-yacht-details';

	/**
	 * Register hooks.
	 */
	protected function hooks() {
		add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_assets' ) );
	}

	/**
	 * Enqueue the gallery switcher and lightbox script on single yacht pages only.
	 */
	public function enqueue_assets() {
		if ( ! is_singular( Yacht::POST_TYPE ) || post_password_required() ) {
			return;
		}

		if ( is_readable( YACHTLY_DIR . '/assets/scripts/yacht-details.js' ) ) {
			wp_enqueue_script(
				self::SCRIPT_HANDLE,
				yachtly_asset_url( 'assets/scripts/yacht-details.js' ),
				array(),
				yachtly_asset_version( 'assets/scripts/yacht-details.js' ),
				array(
					'strategy'  => 'defer',
					'in_footer' => true,
				)
			);
		}
	}

	/**
	 * Read Yachts listing page SCF fields with typed fallbacks.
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
				'per_page'          => 9,
				'empty_text'        => '',
			);
		}

		$raw_per_page = absint( yachtly_field( 'yachts_per_page', $page_id, 9 ) );
		$per_page     = $raw_per_page > 0 ? min( 24, $raw_per_page ) : 9;

		return array(
			'banner_title'      => (string) yachtly_field( 'yachts_banner_title', $page_id, '' ),
			'banner_breadcrumb' => (string) yachtly_field( 'yachts_banner_breadcrumb', $page_id, '' ),
			'banner_image'      => (int) yachtly_field( 'yachts_banner_image', $page_id, 0 ),
			'section_subtitle'  => (string) yachtly_field( 'yachts_section_subtitle', $page_id, '' ),
			'title_accent'      => (string) yachtly_field( 'yachts_section_title_accent', $page_id, '' ),
			'title_rest'        => (string) yachtly_field( 'yachts_section_title_rest', $page_id, '' ),
			'per_page'          => $per_page,
			'empty_text'        => (string) yachtly_field( 'yachts_empty_text', $page_id, '' ),
		);
	}

	/**
	 * Per-request language-keyed cache for get_listing_page().
	 *
	 * @var array<string, array>
	 */
	private $listing_page_cache = array();

	/**
	 * Locate the published Yachts listing page in the active language for breadcrumbs and fallbacks.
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

		$query = new WP_Query(
			array(
				'post_type'              => 'page',
				'post_status'            => 'publish',
				'has_password'           => false,
				'posts_per_page'         => 1,
				'fields'                 => 'ids',
				'lang'                   => '',
				// phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- Bounded single-row lookup of the page assigned to template-yachts.php.
				'meta_key'               => '_wp_page_template',
				// phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value -- Bounded single-row lookup of the page assigned to template-yachts.php.
				'meta_value'             => self::TEMPLATE,
				'no_found_rows'          => true,
				'update_post_term_cache' => false,
			)
		);

		$page_id = ! empty( $query->posts ) ? yachtly_translate_page_id( (int) $query->posts[0] ) : 0;
		if ( ! $page_id || 'publish' !== get_post_status( $page_id ) || post_password_required( $page_id ) ) {
			$this->listing_page_cache[ $lang_key ] = array(
				'id'           => 0,
				'title'        => '',
				'url'          => '',
				'banner_image' => 0,
			);
			return $this->listing_page_cache[ $lang_key ];
		}

		$raw_banner_id = (int) yachtly_field( 'yachts_banner_image', $page_id, 0 );
		$banner_id     = ( $raw_banner_id > 0 && wp_attachment_is_image( $raw_banner_id ) ) ? $raw_banner_id : 0;

		$this->listing_page_cache[ $lang_key ] = array(
			'id'           => $page_id,
			'title'        => html_entity_decode( wp_strip_all_tags( get_the_title( $page_id ) ), ENT_QUOTES, 'UTF-8' ),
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
	 * Build external share links for a yacht post.
	 *
	 * @param int $post_id Yacht post ID.
	 * @return array[]
	 */
	public function get_share_links( $post_id ) {
		$post_id = absint( $post_id );
		$url     = $post_id ? (string) get_permalink( $post_id ) : '';
		if ( '' === $url ) {
			return array();
		}

		$title         = html_entity_decode( wp_strip_all_tags( get_the_title( $post_id ) ), ENT_QUOTES, 'UTF-8' );
		$encoded_url   = rawurlencode( $url );
		$encoded_title = rawurlencode( $title );
		$thumb_url     = (string) get_the_post_thumbnail_url( $post_id, 'large' );

		return array(
			array(
				'url'   => 'https://x.com/intent/tweet?url=' . $encoded_url . '&text=' . $encoded_title,
				'icon'  => 'fa-brands fa-x-twitter',
				'label' => __( 'Share on X', 'yachtly' ),
			),
			array(
				'url'   => 'https://www.facebook.com/sharer/sharer.php?u=' . $encoded_url,
				'icon'  => 'fa-brands fa-facebook-f',
				'label' => __( 'Share on Facebook', 'yachtly' ),
			),
			array(
				'url'   => 'https://pinterest.com/pin/create/button/?url=' . $encoded_url
					. ( '' !== $thumb_url ? '&media=' . rawurlencode( $thumb_url ) : '' )
					. '&description=' . $encoded_title,
				'icon'  => 'fa-brands fa-pinterest-p',
				'label' => __( 'Share on Pinterest', 'yachtly' ),
			),
			array(
				'url'   => 'https://www.linkedin.com/sharing/share-offsite/?url=' . $encoded_url,
				'icon'  => 'fa-brands fa-linkedin-in',
				'label' => __( 'Share on LinkedIn', 'yachtly' ),
			),
		);
	}
}
