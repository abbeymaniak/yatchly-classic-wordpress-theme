<?php
namespace Yachtly\Pages;

use Yachtly\Traits\Singleton;

defined( 'ABSPATH' ) || exit;

/**
 * FAQ page: typed SCF content getter, item normalization, and conditional accordion script.
 */
final class Faq {
	use Singleton;

	public const TEMPLATE       = 'template-faq.php';
	private const SCRIPT_HANDLE = 'yachtly-faq';

	/**
	 * Register hooks.
	 */
	protected function hooks() {
		add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_assets' ) );
	}

	/**
	 * Enqueue FAQ accordion script only on the FAQ page template when unlocked.
	 */
	public function enqueue_assets() {
		if ( ! is_page_template( self::TEMPLATE ) || post_password_required() ) {
			return;
		}

		if ( is_readable( YACHTLY_DIR . '/assets/scripts/faq.js' ) ) {
			wp_enqueue_script(
				self::SCRIPT_HANDLE,
				yachtly_asset_url( 'assets/scripts/faq.js' ),
				array(),
				yachtly_asset_version( 'assets/scripts/faq.js' ),
				array(
					'in_footer' => true,
					'strategy'  => 'defer',
				)
			);
		}
	}

	/**
	 * Read FAQ page SCF fields with typed, sanitized fallbacks.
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
				'items'             => array(),
				'empty_text'        => '',
			);
		}

		$raw_items = yachtly_field( 'faq_page_items', $page_id, array() );

		return array(
			'banner_title'      => $this->to_trimmed_string( yachtly_field( 'faq_page_banner_title', $page_id, '' ) ),
			'banner_breadcrumb' => $this->to_trimmed_string( yachtly_field( 'faq_page_banner_breadcrumb', $page_id, '' ) ),
			'banner_image'      => $this->resolve_image_id( yachtly_field( 'faq_page_banner_image', $page_id, 0 ) ),
			'subtitle'          => $this->to_trimmed_string( yachtly_field( 'faq_page_subtitle', $page_id, '' ) ),
			'title_accent'      => $this->to_trimmed_string( yachtly_field( 'faq_page_title_accent', $page_id, '' ) ),
			'title_rest'        => $this->to_trimmed_string( yachtly_field( 'faq_page_title_rest', $page_id, '' ) ),
			'items'             => $this->normalize_items( is_array( $raw_items ) ? $raw_items : array() ),
			'empty_text'        => $this->to_trimmed_string( yachtly_field( 'faq_page_empty_text', $page_id, '' ) ),
		);
	}

	/**
	 * Safely convert a scalar value to a trimmed string.
	 *
	 * @param mixed $value Raw field value.
	 * @return string
	 */
	private function to_trimmed_string( $value ) {
		return is_scalar( $value ) ? trim( (string) $value ) : '';
	}

	/**
	 * Resolve a scalar or ACF image-array field value into a verified image attachment ID.
	 *
	 * @param mixed $raw_value Raw image field value.
	 * @return int
	 */
	private function resolve_image_id( $raw_value ) {
		$attachment_id = 0;

		if ( is_scalar( $raw_value ) ) {
			$attachment_id = (int) $raw_value;
		} elseif ( is_array( $raw_value ) && isset( $raw_value['ID'] ) && is_scalar( $raw_value['ID'] ) ) {
			$attachment_id = (int) $raw_value['ID'];
		}

		return ( $attachment_id > 0 && wp_attachment_is_image( $attachment_id ) ) ? $attachment_id : 0;
	}

	/**
	 * Normalize FAQ repeater rows, dropping items missing either a question or an answer.
	 *
	 * @param array $raw_items Raw repeater array.
	 * @return array[]
	 */
	private function normalize_items( array $raw_items ) {
		$items = array();

		foreach ( $raw_items as $row ) {
			if ( ! is_array( $row ) ) {
				continue;
			}

			$question = isset( $row['question'] ) ? $this->to_trimmed_string( $row['question'] ) : '';
			$answer   = isset( $row['answer'] ) ? $this->to_trimmed_string( $row['answer'] ) : '';

			if ( '' === $question || '' === $answer ) {
				continue;
			}

			$paragraphs  = array();
			$split_lines = preg_split( '/\r\n|\r|\n/', $answer );
			if ( is_array( $split_lines ) ) {
				foreach ( $split_lines as $line ) {
					$trimmed = trim( $line );
					if ( '' !== $trimmed ) {
						$paragraphs[] = $trimmed;
					}
				}
			}

			if ( empty( $paragraphs ) ) {
				continue;
			}

			$items[] = array(
				'question'   => $question,
				'paragraphs' => $paragraphs,
				'open'       => ! empty( $row['open_by_default'] ),
			);
		}

		return $items;
	}
}
