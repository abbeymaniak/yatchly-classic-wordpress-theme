<?php
namespace Yachtly\Pages;

use Yachtly\PostTypes\Crew;
use Yachtly\PostTypes\Package;
use Yachtly\PostTypes\Yacht;
use Yachtly\Traits\Singleton;

defined( 'ABSPATH' ) || exit;

/**
 * About Us page: conditional assets, SCF content getter, and reused CPT collections.
 */
final class About {
	use Singleton;

	public const TEMPLATE       = 'template-about.php';
	private const SWIPER_HANDLE = 'yachtly-swiper';
	private const SCRIPT_HANDLE = 'yachtly-about';

	/**
	 * Register hooks.
	 */
	protected function hooks() {
		add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_assets' ) );
	}

	/**
	 * Enqueue About-page slider and package interaction scripts on the About template only.
	 */
	public function enqueue_assets() {
		if ( ! is_page_template( self::TEMPLATE ) || post_password_required() ) {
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

		if ( is_readable( YACHTLY_DIR . '/assets/scripts/about.js' ) ) {
			wp_enqueue_script(
				self::SCRIPT_HANDLE,
				yachtly_asset_url( 'assets/scripts/about.js' ),
				$deps,
				yachtly_asset_version( 'assets/scripts/about.js' ),
				$defer_args
			);
		}
	}

	/**
	 * Read all About page SCF fields with typed fallbacks.
	 *
	 * @param int $page_id About page ID.
	 * @return array
	 */
	public function get_contents( $page_id ) {
		$page_id = absint( $page_id );

		if ( 0 === $page_id ) {
			return array(
				'banner_title'          => '',
				'banner_image'          => 0,
				'about_subtitle'        => '',
				'about_title_accent'    => '',
				'about_title_rest'      => '',
				'about_text'            => '',
				'about_small_image'     => 0,
				'about_highlights'      => array(),
				'about_cta'             => array(),
				'about_image_1'         => 0,
				'about_image_2'         => 0,
				'about_image_3'         => 0,
				'about_year_label'      => '',
				'about_year_prefix'     => '',
				'about_year_suffix'     => '',
				'fleet_bg_image'        => 0,
				'fleet_subtitle'        => '',
				'fleet_title_accent'    => '',
				'fleet_title_rest'      => '',
				'fleet_info_text'       => '',
				'fleet_info_link'       => array(),
				'packages_subtitle'     => '',
				'packages_title_accent' => '',
				'packages_title_rest'   => '',
				'packages_cta'          => array(),
				'video_image'           => 0,
				'video_url'             => '',
				'video_label'           => '',
				'why_subtitle'          => '',
				'why_title_prefix'      => '',
				'why_title_accent'      => '',
				'why_items'             => array(),
				'crew_watermark'        => '',
				'crew_subtitle'         => '',
				'crew_title_prefix'     => '',
				'crew_title_accent'     => '',
				'crew_cta_avatar'       => 0,
				'crew_cta_text'         => '',
				'crew_cta_link'         => array(),
			);
		}

		$about_highlights = yachtly_field( 'about_highlights', $page_id );
		$about_cta        = yachtly_field( 'about_cta', $page_id );
		$fleet_info_link  = yachtly_field( 'about_fleet_info_link', $page_id );
		$packages_cta     = yachtly_field( 'about_packages_cta', $page_id );
		$why_items        = yachtly_field( 'about_why_items', $page_id );
		$crew_cta_link    = yachtly_field( 'about_crew_cta_link', $page_id );

		return array(
			'banner_title'          => (string) yachtly_field( 'about_banner_title', $page_id, '' ),
			'banner_image'          => (int) yachtly_field( 'about_banner_image', $page_id, 0 ),

			'about_subtitle'        => (string) yachtly_field( 'about_intro_subtitle', $page_id, '' ),
			'about_title_accent'    => (string) yachtly_field( 'about_intro_title_accent', $page_id, '' ),
			'about_title_rest'      => (string) yachtly_field( 'about_intro_title_rest', $page_id, '' ),
			'about_text'            => (string) yachtly_field( 'about_intro_text', $page_id, '' ),
			'about_small_image'     => (int) yachtly_field( 'about_intro_small_image', $page_id, 0 ),
			'about_highlights'      => is_array( $about_highlights ) ? $about_highlights : array(),
			'about_cta'             => is_array( $about_cta ) ? $about_cta : array(),
			'about_image_1'         => (int) yachtly_field( 'about_intro_image_1', $page_id, 0 ),
			'about_image_2'         => (int) yachtly_field( 'about_intro_image_2', $page_id, 0 ),
			'about_image_3'         => (int) yachtly_field( 'about_intro_image_3', $page_id, 0 ),
			'about_year_label'      => (string) yachtly_field( 'about_intro_year_label', $page_id, '' ),
			'about_year_prefix'     => (string) yachtly_field( 'about_intro_year_prefix', $page_id, '' ),
			'about_year_suffix'     => (string) yachtly_field( 'about_intro_year_suffix', $page_id, '' ),

			'fleet_bg_image'        => (int) yachtly_field( 'about_fleet_bg_image', $page_id, 0 ),
			'fleet_subtitle'        => (string) yachtly_field( 'about_fleet_subtitle', $page_id, '' ),
			'fleet_title_accent'    => (string) yachtly_field( 'about_fleet_title_accent', $page_id, '' ),
			'fleet_title_rest'      => (string) yachtly_field( 'about_fleet_title_rest', $page_id, '' ),
			'fleet_info_text'       => (string) yachtly_field( 'about_fleet_info_text', $page_id, '' ),
			'fleet_info_link'       => is_array( $fleet_info_link ) ? $fleet_info_link : array(),

			'packages_subtitle'     => (string) yachtly_field( 'about_packages_subtitle', $page_id, '' ),
			'packages_title_accent' => (string) yachtly_field( 'about_packages_title_accent', $page_id, '' ),
			'packages_title_rest'   => (string) yachtly_field( 'about_packages_title_rest', $page_id, '' ),
			'packages_cta'          => is_array( $packages_cta ) ? $packages_cta : array(),

			'video_image'           => (int) yachtly_field( 'about_video_image', $page_id, 0 ),
			'video_url'             => (string) yachtly_field( 'about_video_url', $page_id, '' ),
			'video_label'           => (string) yachtly_field( 'about_video_label', $page_id, '' ),

			'why_subtitle'          => (string) yachtly_field( 'about_why_subtitle', $page_id, '' ),
			'why_title_prefix'      => (string) yachtly_field( 'about_why_title_prefix', $page_id, '' ),
			'why_title_accent'      => (string) yachtly_field( 'about_why_title_accent', $page_id, '' ),
			'why_items'             => is_array( $why_items ) ? $why_items : array(),

			'crew_watermark'        => (string) yachtly_field( 'about_crew_watermark', $page_id, '' ),
			'crew_subtitle'         => (string) yachtly_field( 'about_crew_subtitle', $page_id, '' ),
			'crew_title_prefix'     => (string) yachtly_field( 'about_crew_title_prefix', $page_id, '' ),
			'crew_title_accent'     => (string) yachtly_field( 'about_crew_title_accent', $page_id, '' ),
			'crew_cta_avatar'       => (int) yachtly_field( 'about_crew_cta_avatar', $page_id, 0 ),
			'crew_cta_text'         => (string) yachtly_field( 'about_crew_cta_text', $page_id, '' ),
			'crew_cta_link'         => is_array( $crew_cta_link ) ? $crew_cta_link : array(),
		);
	}

	/**
	 * Shared CPT collections reused on the About Us page.
	 *
	 * @return array
	 */
	public function get_collections() {
		return array(
			'yachts'   => Yacht::get_instance()->get_yachts( 8 ),
			'packages' => Package::get_instance()->get_packages( 4 ),
			'crew'     => Crew::get_instance()->get_crew( 4 ),
		);
	}
}
