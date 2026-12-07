<?php
namespace Yachtly\Pages;

use Yachtly\PostTypes\Package as PackagePostType;
use Yachtly\Traits\Singleton;

defined( 'ABSPATH' ) || exit;

/**
 * Packages page: conditional hover/focus script, SCF content getter, and package CPT collection.
 */
final class Packages {
	use Singleton;

	public const TEMPLATE       = 'template-packages.php';
	private const SCRIPT_HANDLE = 'yachtly-packages';

	/**
	 * Register hooks.
	 */
	protected function hooks() {
		add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_assets' ) );
	}

	/**
	 * Enqueue package row interaction script on the Packages template only.
	 */
	public function enqueue_assets() {
		if ( ! is_page_template( self::TEMPLATE ) || post_password_required() ) {
			return;
		}

		if ( is_readable( YACHTLY_DIR . '/assets/scripts/packages.js' ) ) {
			wp_enqueue_script(
				self::SCRIPT_HANDLE,
				yachtly_asset_url( 'assets/scripts/packages.js' ),
				array(),
				yachtly_asset_version( 'assets/scripts/packages.js' ),
				array(
					'strategy'  => 'defer',
					'in_footer' => true,
				)
			);
		}
	}

	/**
	 * Read Packages page SCF fields with typed fallbacks.
	 *
	 * @param int $page_id Page ID.
	 * @return array
	 */
	public function get_contents( $page_id ) {
		$page_id = absint( $page_id );

		if ( 0 === $page_id ) {
			return array(
				'banner_title'      => '',
				'banner_breadcrumb' => '',
				'banner_image'      => 0,
				'subtitle'          => '',
				'title_accent'      => '',
				'title_rest'        => '',
				'cta'               => array(),
				'max_items'         => 12,
				'empty_text'        => '',
			);
		}

		$raw_banner_id = (int) yachtly_field( 'packages_banner_image', $page_id, 0 );
		$banner_id     = ( $raw_banner_id > 0 && wp_attachment_is_image( $raw_banner_id ) ) ? $raw_banner_id : 0;

		$raw_max   = (int) yachtly_field( 'packages_max_items', $page_id, 12 );
		$max_items = $raw_max > 0 ? min( 24, $raw_max ) : 12;

		$cta = yachtly_field( 'packages_cta', $page_id, array() );

		return array(
			'banner_title'      => trim( (string) yachtly_field( 'packages_banner_title', $page_id, '' ) ),
			'banner_breadcrumb' => trim( (string) yachtly_field( 'packages_banner_breadcrumb', $page_id, '' ) ),
			'banner_image'      => $banner_id,
			'subtitle'          => trim( (string) yachtly_field( 'packages_subtitle', $page_id, '' ) ),
			'title_accent'      => trim( (string) yachtly_field( 'packages_title_accent', $page_id, '' ) ),
			'title_rest'        => trim( (string) yachtly_field( 'packages_title_rest', $page_id, '' ) ),
			'cta'               => is_array( $cta ) ? $cta : array(),
			'max_items'         => $max_items,
			'empty_text'        => trim( (string) yachtly_field( 'packages_empty_text', $page_id, '' ) ),
		);
	}

	/**
	 * Fetch published packages for the Packages listing page.
	 *
	 * @param int $limit Maximum items to fetch.
	 * @return array[]
	 */
	public function get_packages( $limit = 12 ) {
		return PackagePostType::get_instance()->get_packages( $limit );
	}
}
