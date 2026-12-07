<?php
namespace Yachtly\Pages;

use Yachtly\PostTypes\Destination as DestinationPostType;
use Yachtly\Traits\Singleton;

defined( 'ABSPATH' ) || exit;

/**
 * Destinations page: conditional tabs script, SCF content getter, and destination CPT collection.
 */
final class Destination {
	use Singleton;

	public const TEMPLATE       = 'template-destination.php';
	private const SCRIPT_HANDLE = 'yachtly-destination';

	/**
	 * Register hooks.
	 */
	protected function hooks() {
		add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_assets' ) );
	}

	/**
	 * Enqueue ARIA destination tabs script on the Destinations template only.
	 */
	public function enqueue_assets() {
		if ( ! is_page_template( self::TEMPLATE ) || post_password_required() ) {
			return;
		}

		if ( is_readable( YACHTLY_DIR . '/assets/scripts/destination.js' ) ) {
			wp_enqueue_script(
				self::SCRIPT_HANDLE,
				yachtly_asset_url( 'assets/scripts/destination.js' ),
				array(),
				yachtly_asset_version( 'assets/scripts/destination.js' ),
				array(
					'strategy'  => 'defer',
					'in_footer' => true,
				)
			);
		}
	}

	/**
	 * Read Destinations page SCF fields with typed fallbacks.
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
				'max_items'         => 6,
				'empty_text'        => '',
			);
		}

		$raw_banner_id = (int) yachtly_field( 'destination_banner_image', $page_id, 0 );
		$banner_id     = ( $raw_banner_id > 0 && wp_attachment_is_image( $raw_banner_id ) ) ? $raw_banner_id : 0;

		$raw_max   = (int) yachtly_field( 'destination_max_items', $page_id, 6 );
		$max_items = $raw_max > 0 ? min( 24, $raw_max ) : 6;

		return array(
			'banner_title'      => (string) yachtly_field( 'destination_banner_title', $page_id, '' ),
			'banner_breadcrumb' => (string) yachtly_field( 'destination_banner_breadcrumb', $page_id, '' ),
			'banner_image'      => $banner_id,
			'subtitle'          => (string) yachtly_field( 'destination_subtitle', $page_id, '' ),
			'title_accent'      => (string) yachtly_field( 'destination_title_accent', $page_id, '' ),
			'title_rest'        => (string) yachtly_field( 'destination_title_rest', $page_id, '' ),
			'max_items'         => $max_items,
			'empty_text'        => (string) yachtly_field( 'destination_empty_text', $page_id, '' ),
		);
	}

	/**
	 * Fetch published destinations for the showcase tabs.
	 *
	 * @param int $limit Maximum items to fetch.
	 * @return array[]
	 */
	public function get_destinations( $limit = 6 ) {
		return DestinationPostType::get_instance()->get_destinations( $limit );
	}
}
