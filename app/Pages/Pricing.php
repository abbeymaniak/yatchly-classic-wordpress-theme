<?php
namespace Yachtly\Pages;

use Yachtly\Traits\Singleton;

defined( 'ABSPATH' ) || exit;

/**
 * Pricing page: typed SCF content getter and repeater normalization.
 */
final class Pricing {
	use Singleton;

	public const TEMPLATE = 'template-pricing.php';

	/**
	 * Register hooks.
	 */
	protected function hooks() {
		// No page-specific scripts required; styles live in theme-overrides.css.
	}

	/**
	 * Read Pricing page SCF fields with typed, sanitized fallbacks.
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
				'plans'             => array(),
				'guarantees'        => array(),
				'empty_text'        => '',
			);
		}

		$raw_banner    = yachtly_field( 'pricing_page_banner_image', $page_id, 0 );
		$raw_banner_id = is_scalar( $raw_banner ) ? (int) $raw_banner : 0;
		$banner_id     = ( $raw_banner_id > 0 && wp_attachment_is_image( $raw_banner_id ) ) ? $raw_banner_id : 0;

		$raw_plans      = yachtly_field( 'pricing_page_plans', $page_id, array() );
		$raw_guarantees = yachtly_field( 'pricing_page_guarantees', $page_id, array() );

		return array(
			'banner_title'      => $this->to_trimmed_string( yachtly_field( 'pricing_page_banner_title', $page_id, '' ) ),
			'banner_breadcrumb' => $this->to_trimmed_string( yachtly_field( 'pricing_page_banner_breadcrumb', $page_id, '' ) ),
			'banner_image'      => $banner_id,
			'subtitle'          => $this->to_trimmed_string( yachtly_field( 'pricing_page_subtitle', $page_id, '' ) ),
			'title_accent'      => $this->to_trimmed_string( yachtly_field( 'pricing_page_title_accent', $page_id, '' ) ),
			'title_rest'        => $this->to_trimmed_string( yachtly_field( 'pricing_page_title_rest', $page_id, '' ) ),
			'plans'             => $this->normalize_plans( is_array( $raw_plans ) ? $raw_plans : array() ),
			'guarantees'        => $this->normalize_guarantees( is_array( $raw_guarantees ) ? $raw_guarantees : array() ),
			'empty_text'        => $this->to_trimmed_string( yachtly_field( 'pricing_page_empty_text', $page_id, '' ) ),
		);
	}

	/**
	 * Safely convert a scalar value to a trimmed string, returning empty string for non-scalars.
	 *
	 * @param mixed $value Raw field value.
	 * @return string
	 */
	private function to_trimmed_string( $value ) {
		return is_scalar( $value ) ? trim( (string) $value ) : '';
	}

	/**
	 * Normalize pricing plan repeater rows and filter empty items.
	 *
	 * @param array $raw_plans Raw repeater array.
	 * @return array[]
	 */
	private function normalize_plans( array $raw_plans ) {
		$plans = array();

		foreach ( $raw_plans as $row ) {
			if ( ! is_array( $row ) ) {
				continue;
			}

			$category = isset( $row['category'] ) ? $this->to_trimmed_string( $row['category'] ) : '';
			$badge    = isset( $row['badge'] ) ? $this->to_trimmed_string( $row['badge'] ) : '';
			$price    = isset( $row['price'] ) ? $this->to_trimmed_string( $row['price'] ) : '';
			$caption  = isset( $row['caption'] ) ? $this->to_trimmed_string( $row['caption'] ) : '';
			$savings  = isset( $row['savings'] ) ? $this->to_trimmed_string( $row['savings'] ) : '';
			$featured = ! empty( $row['featured'] );

			$raw_features = ( isset( $row['features'] ) && is_scalar( $row['features'] ) ) ? (string) $row['features'] : '';
			$split_lines  = preg_split( '/\r\n|\r|\n/', $raw_features );
			$features     = array();
			if ( is_array( $split_lines ) ) {
				foreach ( $split_lines as $line ) {
					$trimmed = trim( $line );
					if ( '' !== $trimmed ) {
						$features[] = $trimmed;
					}
				}
			}

			$raw_button = isset( $row['button'] ) && is_array( $row['button'] ) ? $row['button'] : array();
			$btn_url    = isset( $raw_button['url'] ) ? esc_url_raw( $this->to_trimmed_string( $raw_button['url'] ) ) : '';
			$btn_title  = isset( $raw_button['title'] ) ? $this->to_trimmed_string( $raw_button['title'] ) : '';
			$btn_target = ( isset( $raw_button['target'] ) && '_blank' === $raw_button['target'] ) ? '_blank' : '';

			$button = ( '' !== $btn_url && '' !== $btn_title )
				? array(
					'url'    => $btn_url,
					'title'  => $btn_title,
					'target' => $btn_target,
				)
				: array();

			if ( '' === $category && '' === $badge && '' === $price && '' === $caption && '' === $savings && empty( $features ) && empty( $button ) ) {
				continue;
			}

			$plans[] = array(
				'category' => $category,
				'badge'    => $badge,
				'price'    => $price,
				'caption'  => $caption,
				'savings'  => $savings,
				'featured' => $featured,
				'features' => $features,
				'button'   => $button,
			);
		}

		return $plans;
	}

	/**
	 * Normalize bottom guarantee rows into a flat list of non-empty strings.
	 *
	 * @param array $raw_guarantees Raw repeater array.
	 * @return string[]
	 */
	private function normalize_guarantees( array $raw_guarantees ) {
		$items = array();

		foreach ( $raw_guarantees as $row ) {
			if ( ! is_array( $row ) || ! isset( $row['text'] ) ) {
				continue;
			}
			$text = $this->to_trimmed_string( $row['text'] );
			if ( '' !== $text ) {
				$items[] = $text;
			}
		}

		return $items;
	}
}
