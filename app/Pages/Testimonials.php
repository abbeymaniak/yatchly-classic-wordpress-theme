<?php
namespace Yachtly\Pages;

use Yachtly\Traits\Singleton;

defined( 'ABSPATH' ) || exit;

/**
 * Testimonials page: conditional carousel script and typed SCF content getter.
 */
final class Testimonials {
	use Singleton;

	public const TEMPLATE       = 'template-testimonials.php';
	private const SCRIPT_HANDLE = 'yachtly-testimonials';

	/**
	 * Register hooks.
	 */
	protected function hooks() {
		add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_assets' ) );
	}

	/**
	 * Enqueue the native scroll-snap carousel script only on unlocked Testimonials pages.
	 */
	public function enqueue_assets() {
		if ( ! is_page_template( self::TEMPLATE ) || post_password_required() ) {
			return;
		}

		if ( is_readable( YACHTLY_DIR . '/assets/scripts/testimonials.js' ) ) {
			wp_enqueue_script(
				self::SCRIPT_HANDLE,
				yachtly_asset_url( 'assets/scripts/testimonials.js' ),
				array(),
				yachtly_asset_version( 'assets/scripts/testimonials.js' ),
				array(
					'strategy'  => 'defer',
					'in_footer' => true,
				)
			);
		}
	}

	/**
	 * Read Testimonials page SCF fields with typed, sanitized fallbacks.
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
				'rating_score'      => '',
				'rating_stars'      => 5,
				'rating_note'       => '',
				'feature_image'     => 0,
				'max_items'         => 6,
				'empty_text'        => '',
			);
		}

		$raw_stars    = yachtly_field( 'testimonials_page_rating_stars', $page_id, 5 );
		$rating_stars = ( is_scalar( $raw_stars ) && '' !== trim( (string) $raw_stars ) )
			? max( 1, min( 5, (int) $raw_stars ) )
			: 5;

		$raw_max_val = yachtly_field( 'testimonials_page_max_items', $page_id, 6 );
		$raw_max     = is_scalar( $raw_max_val ) ? (int) $raw_max_val : 6;
		$max_items   = $raw_max > 0 ? min( 24, $raw_max ) : 6;

		return array(
			'banner_title'      => $this->to_trimmed_string( yachtly_field( 'testimonials_page_banner_title', $page_id, '' ) ),
			'banner_breadcrumb' => $this->to_trimmed_string( yachtly_field( 'testimonials_page_banner_breadcrumb', $page_id, '' ) ),
			'banner_image'      => $this->resolve_image_id( yachtly_field( 'testimonials_page_banner_image', $page_id, 0 ) ),
			'subtitle'          => $this->to_trimmed_string( yachtly_field( 'testimonials_page_subtitle', $page_id, '' ) ),
			'title_accent'      => $this->to_trimmed_string( yachtly_field( 'testimonials_page_title_accent', $page_id, '' ) ),
			'title_rest'        => $this->to_trimmed_string( yachtly_field( 'testimonials_page_title_rest', $page_id, '' ) ),
			'rating_score'      => $this->to_trimmed_string( yachtly_field( 'testimonials_page_rating_score', $page_id, '' ) ),
			'rating_stars'      => $rating_stars,
			'rating_note'       => $this->to_trimmed_string( yachtly_field( 'testimonials_page_rating_note', $page_id, '' ) ),
			'feature_image'     => $this->resolve_image_id( yachtly_field( 'testimonials_page_feature_image', $page_id, 0 ) ),
			'max_items'         => $max_items,
			'empty_text'        => $this->to_trimmed_string( yachtly_field( 'testimonials_page_empty_text', $page_id, '' ) ),
		);
	}

	/**
	 * Validate an image attachment ID from scalar or ACF image array formats.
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
	 * Safely convert a scalar value to a trimmed string.
	 *
	 * @param mixed $value Raw value.
	 * @return string
	 */
	private function to_trimmed_string( $value ) {
		return is_scalar( $value ) ? trim( (string) $value ) : '';
	}
}
