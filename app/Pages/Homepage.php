<?php
namespace Yachtly\Pages;

use WP_Post;
use WP_Query;
use Yachtly\Core\AdminCustomizer;
use Yachtly\PostTypes\Crew;
use Yachtly\PostTypes\Destination;
use Yachtly\PostTypes\Package;
use Yachtly\PostTypes\Testimonial;
use Yachtly\PostTypes\Yacht;
use Yachtly\Traits\Singleton;

defined( 'ABSPATH' ) || exit;

/**
 * Homepage: conditional assets, SCF content getter, and latest posts query.
 */
final class Homepage {
	use Singleton;

	private const SWIPER_HANDLE = 'yachtly-swiper';
	private const SCRIPT_HANDLE = 'yachtly-home';
	private const MAX_POSTS     = 6;

	/**
	 * Register hooks.
	 */
	protected function hooks() {
		add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_assets' ) );
	}

	/**
	 * Enqueue Homepage-only carousel and tab scripts on the static front page only.
	 */
	public function enqueue_assets() {
		if ( ! is_front_page() || is_home() || post_password_required() ) {
			return;
		}

		$defer_args = array(
			'strategy'  => 'defer',
			'in_footer' => true,
		);

		$deps = array();
		if ( is_readable( YACHTLY_DIR . '/assets/vendor/swiper/swiper.min.js' ) ) {
			wp_enqueue_script(
				self::SWIPER_HANDLE,
				yachtly_asset_url( 'assets/vendor/swiper/swiper.min.js' ),
				array(),
				yachtly_asset_version( 'assets/vendor/swiper/swiper.min.js' ),
				$defer_args
			);
			$deps[] = self::SWIPER_HANDLE;
		}

		if ( is_readable( YACHTLY_DIR . '/assets/scripts/home.js' ) ) {
			wp_enqueue_script(
				self::SCRIPT_HANDLE,
				yachtly_asset_url( 'assets/scripts/home.js' ),
				$deps,
				yachtly_asset_version( 'assets/scripts/home.js' ),
				$defer_args
			);
		}
	}

	/**
	 * Read all Homepage SCF fields with typed fallbacks.
	 *
	 * @param int $page_id Front page ID.
	 * @return array
	 */
	public function get_contents( $page_id ) {
		$page_id = absint( $page_id );

		if ( 0 === $page_id ) {
			return array(
				'hero_image'                => 0,
				'hero_title_accent'         => '',
				'hero_title_rest'           => '',
				'hero_cta'                  => array(),
				'hero_card_image'           => 0,
				'hero_card_badge'           => '',
				'hero_card_title'           => '',
				'hero_card_link'            => array(),
				'services_items'            => array(),
				'about_subtitle'            => '',
				'about_title_accent'        => '',
				'about_title_rest'          => '',
				'about_text'                => '',
				'about_small_image'         => 0,
				'about_highlights'          => array(),
				'about_cta'                 => array(),
				'about_image_1'             => 0,
				'about_image_2'             => 0,
				'about_image_3'             => 0,
				'about_year_label'          => '',
				'about_year_prefix'         => '',
				'about_year_suffix'         => '',
				'fleet_bg_image'            => 0,
				'fleet_subtitle'            => '',
				'fleet_title_accent'        => '',
				'fleet_title_rest'          => '',
				'fleet_info_text'           => '',
				'fleet_info_link'           => array(),
				'packages_subtitle'         => '',
				'packages_title_accent'     => '',
				'packages_title_rest'       => '',
				'packages_cta'              => array(),
				'destinations_subtitle'     => '',
				'destinations_title_accent' => '',
				'destinations_title_rest'   => '',
				'why_bg_image'              => 0,
				'why_subtitle'              => '',
				'why_title_accent'          => '',
				'why_title_rest'            => '',
				'why_items'                 => array(),
				'marquee_bg_image'          => 0,
				'marquee_items'             => array(),
				'pricing_subtitle'          => '',
				'pricing_title_accent'      => '',
				'pricing_title_rest'        => '',
				'pricing_plans'             => array(),
				'pricing_guarantees'        => array(),
				'amenities_image'           => 0,
				'amenities_subtitle'        => '',
				'amenities_title_accent'    => '',
				'amenities_title_rest'      => '',
				'amenities_items'           => array(),
				'crew_subtitle'             => '',
				'crew_title_accent'         => '',
				'crew_title_rest'           => '',
				'crew_cta_avatar'           => 0,
				'crew_cta_text'             => '',
				'crew_cta_link'             => array(),
				'gallery_items'             => array(),
				'brands_title'              => '',
				'brands_items'              => array(),
				'testimonials_rating'       => '',
				'testimonials_rating_note'  => '',
				'testimonials_image'        => 0,
				'testimonials_subtitle'     => '',
				'testimonials_title_accent' => '',
				'testimonials_title_rest'   => '',
				'booking_image'             => 0,
				'booking_watermark'         => '',
				'booking_subtitle'          => '',
				'booking_title_accent'      => '',
				'booking_title_rest'        => '',
				'booking_office_label'      => '',
				'booking_office_address'    => '',
				'booking_contact_label'     => '',
				'booking_phone'             => '',
				'booking_email'             => '',
				'booking_form_title'        => '',
				'booking_form_shortcode'    => '',
				'news_subtitle'             => '',
				'news_title_accent'         => '',
				'news_title_rest'           => '',
				'news_cta'                  => array(),
			);
		}

		$hero_cta           = yachtly_field( 'hero_cta', $page_id );
		$hero_card_link     = yachtly_field( 'hero_card_link', $page_id );
		$services_items     = yachtly_field( 'services_items', $page_id );
		$about_highlights   = yachtly_field( 'about_highlights', $page_id );
		$about_cta          = yachtly_field( 'about_cta', $page_id );
		$fleet_info_link    = yachtly_field( 'fleet_info_link', $page_id );
		$packages_cta       = yachtly_field( 'packages_cta', $page_id );
		$why_items          = yachtly_field( 'why_items', $page_id );
		$marquee_items      = yachtly_field( 'marquee_items', $page_id );
		$pricing_plans      = yachtly_field( 'pricing_plans', $page_id );
		$pricing_guarantees = yachtly_field( 'pricing_guarantees', $page_id );
		$amenities_items    = yachtly_field( 'amenities_items', $page_id );
		$crew_cta_link      = yachtly_field( 'crew_cta_link', $page_id );
		$gallery_items      = yachtly_field( 'gallery_items', $page_id );
		$brands_items       = yachtly_field( 'brands_items', $page_id );
		$news_cta           = yachtly_field( 'news_cta', $page_id );
		$booking_shortcode  = AdminCustomizer::sanitize_cf7_shortcode( (string) yachtly_field( 'booking_form_shortcode', $page_id, '' ) );

		return array(
			'hero_image'                => (int) yachtly_field( 'hero_image', $page_id, 0 ),
			'hero_title_accent'         => (string) yachtly_field( 'hero_title_accent', $page_id, '' ),
			'hero_title_rest'           => (string) yachtly_field( 'hero_title_rest', $page_id, '' ),
			'hero_cta'                  => is_array( $hero_cta ) ? $hero_cta : array(),
			'hero_card_image'           => (int) yachtly_field( 'hero_card_image', $page_id, 0 ),
			'hero_card_badge'           => (string) yachtly_field( 'hero_card_badge', $page_id, '' ),
			'hero_card_title'           => (string) yachtly_field( 'hero_card_title', $page_id, '' ),
			'hero_card_link'            => is_array( $hero_card_link ) ? $hero_card_link : array(),

			'services_items'            => is_array( $services_items ) ? $services_items : array(),

			'about_subtitle'            => (string) yachtly_field( 'about_subtitle', $page_id, '' ),
			'about_title_accent'        => (string) yachtly_field( 'about_title_accent', $page_id, '' ),
			'about_title_rest'          => (string) yachtly_field( 'about_title_rest', $page_id, '' ),
			'about_text'                => (string) yachtly_field( 'about_text', $page_id, '' ),
			'about_small_image'         => (int) yachtly_field( 'about_small_image', $page_id, 0 ),
			'about_highlights'          => is_array( $about_highlights ) ? $about_highlights : array(),
			'about_cta'                 => is_array( $about_cta ) ? $about_cta : array(),
			'about_image_1'             => (int) yachtly_field( 'about_image_1', $page_id, 0 ),
			'about_image_2'             => (int) yachtly_field( 'about_image_2', $page_id, 0 ),
			'about_image_3'             => (int) yachtly_field( 'about_image_3', $page_id, 0 ),
			'about_year_label'          => (string) yachtly_field( 'about_year_label', $page_id, '' ),
			'about_year_prefix'         => (string) yachtly_field( 'about_year_prefix', $page_id, '' ),
			'about_year_suffix'         => (string) yachtly_field( 'about_year_suffix', $page_id, '' ),

			'fleet_bg_image'            => (int) yachtly_field( 'fleet_bg_image', $page_id, 0 ),
			'fleet_subtitle'            => (string) yachtly_field( 'fleet_subtitle', $page_id, '' ),
			'fleet_title_accent'        => (string) yachtly_field( 'fleet_title_accent', $page_id, '' ),
			'fleet_title_rest'          => (string) yachtly_field( 'fleet_title_rest', $page_id, '' ),
			'fleet_info_text'           => (string) yachtly_field( 'fleet_info_text', $page_id, '' ),
			'fleet_info_link'           => is_array( $fleet_info_link ) ? $fleet_info_link : array(),

			'packages_subtitle'         => (string) yachtly_field( 'packages_subtitle', $page_id, '' ),
			'packages_title_accent'     => (string) yachtly_field( 'packages_title_accent', $page_id, '' ),
			'packages_title_rest'       => (string) yachtly_field( 'packages_title_rest', $page_id, '' ),
			'packages_cta'              => is_array( $packages_cta ) ? $packages_cta : array(),

			'destinations_subtitle'     => (string) yachtly_field( 'destinations_subtitle', $page_id, '' ),
			'destinations_title_accent' => (string) yachtly_field( 'destinations_title_accent', $page_id, '' ),
			'destinations_title_rest'   => (string) yachtly_field( 'destinations_title_rest', $page_id, '' ),

			'why_bg_image'              => (int) yachtly_field( 'why_bg_image', $page_id, 0 ),
			'why_subtitle'              => (string) yachtly_field( 'why_subtitle', $page_id, '' ),
			'why_title_accent'          => (string) yachtly_field( 'why_title_accent', $page_id, '' ),
			'why_title_rest'            => (string) yachtly_field( 'why_title_rest', $page_id, '' ),
			'why_items'                 => is_array( $why_items ) ? $why_items : array(),

			'marquee_bg_image'          => (int) yachtly_field( 'marquee_bg_image', $page_id, 0 ),
			'marquee_items'             => is_array( $marquee_items ) ? $marquee_items : array(),

			'pricing_subtitle'          => (string) yachtly_field( 'pricing_subtitle', $page_id, '' ),
			'pricing_title_accent'      => (string) yachtly_field( 'pricing_title_accent', $page_id, '' ),
			'pricing_title_rest'        => (string) yachtly_field( 'pricing_title_rest', $page_id, '' ),
			'pricing_plans'             => is_array( $pricing_plans ) ? $pricing_plans : array(),
			'pricing_guarantees'        => is_array( $pricing_guarantees ) ? $pricing_guarantees : array(),

			'amenities_image'           => (int) yachtly_field( 'amenities_image', $page_id, 0 ),
			'amenities_subtitle'        => (string) yachtly_field( 'amenities_subtitle', $page_id, '' ),
			'amenities_title_accent'    => (string) yachtly_field( 'amenities_title_accent', $page_id, '' ),
			'amenities_title_rest'      => (string) yachtly_field( 'amenities_title_rest', $page_id, '' ),
			'amenities_items'           => is_array( $amenities_items ) ? $amenities_items : array(),

			'crew_subtitle'             => (string) yachtly_field( 'crew_subtitle', $page_id, '' ),
			'crew_title_accent'         => (string) yachtly_field( 'crew_title_accent', $page_id, '' ),
			'crew_title_rest'           => (string) yachtly_field( 'crew_title_rest', $page_id, '' ),
			'crew_cta_avatar'           => (int) yachtly_field( 'crew_cta_avatar', $page_id, 0 ),
			'crew_cta_text'             => (string) yachtly_field( 'crew_cta_text', $page_id, '' ),
			'crew_cta_link'             => is_array( $crew_cta_link ) ? $crew_cta_link : array(),

			'gallery_items'             => is_array( $gallery_items ) ? $gallery_items : array(),

			'brands_title'              => (string) yachtly_field( 'brands_title', $page_id, '' ),
			'brands_items'              => is_array( $brands_items ) ? $brands_items : array(),

			'testimonials_rating'       => (string) yachtly_field( 'testimonials_rating', $page_id, '' ),
			'testimonials_rating_note'  => (string) yachtly_field( 'testimonials_rating_note', $page_id, '' ),
			'testimonials_image'        => (int) yachtly_field( 'testimonials_image', $page_id, 0 ),
			'testimonials_subtitle'     => (string) yachtly_field( 'testimonials_subtitle', $page_id, '' ),
			'testimonials_title_accent' => (string) yachtly_field( 'testimonials_title_accent', $page_id, '' ),
			'testimonials_title_rest'   => (string) yachtly_field( 'testimonials_title_rest', $page_id, '' ),

			'booking_image'             => (int) yachtly_field( 'booking_image', $page_id, 0 ),
			'booking_watermark'         => (string) yachtly_field( 'booking_watermark', $page_id, '' ),
			'booking_subtitle'          => (string) yachtly_field( 'booking_subtitle', $page_id, '' ),
			'booking_title_accent'      => (string) yachtly_field( 'booking_title_accent', $page_id, '' ),
			'booking_title_rest'        => (string) yachtly_field( 'booking_title_rest', $page_id, '' ),
			'booking_office_label'      => (string) yachtly_field( 'booking_office_label', $page_id, '' ),
			'booking_office_address'    => (string) yachtly_field( 'booking_office_address', $page_id, '' ),
			'booking_contact_label'     => (string) yachtly_field( 'booking_contact_label', $page_id, '' ),
			'booking_phone'             => (string) yachtly_field( 'booking_phone', $page_id, '' ),
			'booking_email'             => (string) yachtly_field( 'booking_email', $page_id, '' ),
			'booking_form_title'        => (string) yachtly_field( 'booking_form_title', $page_id, '' ),
			'booking_form_shortcode'    => $booking_shortcode,

			'news_subtitle'             => (string) yachtly_field( 'news_subtitle', $page_id, '' ),
			'news_title_accent'         => (string) yachtly_field( 'news_title_accent', $page_id, '' ),
			'news_title_rest'           => (string) yachtly_field( 'news_title_rest', $page_id, '' ),
			'news_cta'                  => is_array( $news_cta ) ? $news_cta : array(),
		);
	}

	/**
	 * Shared collections displayed on the Homepage, sourced from each owning CPT class.
	 *
	 * @return array
	 */
	public function get_collections() {
		return array(
			'yachts'       => Yacht::get_instance()->get_yachts( 8 ),
			'packages'     => Package::get_instance()->get_packages( 4 ),
			'destinations' => Destination::get_instance()->get_destinations( 6 ),
			'crew'         => Crew::get_instance()->get_crew( 4 ),
			'testimonials' => Testimonial::get_instance()->get_testimonials( 6 ),
			'posts'        => $this->get_latest_posts( 3 ),
		);
	}

	/**
	 * Bounded list of latest blog posts with primed category term cache (no N+1 queries).
	 *
	 * @param int $limit Number of posts to fetch.
	 * @return array[]
	 */
	public function get_latest_posts( $limit = 3 ) {
		$bounded_limit = max( 1, min( self::MAX_POSTS, absint( $limit ) ) );
		$posts_query   = new WP_Query(
			array(
				'post_type'              => 'post',
				'post_status'            => 'publish',
				'has_password'           => false,
				'posts_per_page'         => $bounded_limit,
				'ignore_sticky_posts'    => true,
				'no_found_rows'          => true,
				'update_post_term_cache' => true,
			)
		);
		update_post_thumbnail_cache( $posts_query );

		$items = array();
		foreach ( $posts_query->posts as $article_post ) {
			if ( ! ( $article_post instanceof WP_Post ) ) {
				continue;
			}
			$categories    = get_the_category( $article_post->ID );
			$category_name = ! empty( $categories ) ? $categories[0]->name : '';
			$category_url  = ! empty( $categories ) ? get_category_link( $categories[0]->term_id ) : '';

			$items[] = array(
				'id'            => $article_post->ID,
				'title'         => html_entity_decode( wp_strip_all_tags( get_the_title( $article_post ) ), ENT_QUOTES, 'UTF-8' ),
				'url'           => (string) get_permalink( $article_post ),
				'date'          => (string) wp_date( get_option( 'date_format' ), (int) get_post_timestamp( $article_post ) ),
				'date_iso'      => (string) get_the_date( DATE_W3C, $article_post ),
				'image_id'      => (int) get_post_thumbnail_id( $article_post ),
				'category_name' => (string) $category_name,
				'category_url'  => is_string( $category_url ) ? $category_url : '',
			);
		}

		return $items;
	}
}
