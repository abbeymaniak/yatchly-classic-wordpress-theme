<?php
namespace Yachtly\Pages;

use Yachtly\Core\AdminCustomizer;
use Yachtly\Traits\Singleton;

defined( 'ABSPATH' ) || exit;

/**
 * Contact Us page: typed SCF content getter, CF7 shortcode sanitization, and strict Google Maps embed URL allowlist.
 */
final class Contact {
	use Singleton;

	public const TEMPLATE = 'template-contact.php';

	/**
	 * Allowed HTTPS hosts for Google Maps iframe embeds.
	 */
	private const ALLOWED_MAP_HOSTS = array(
		'www.google.com',
		'maps.google.com',
		'google.com',
	);

	/**
	 * Register hooks.
	 */
	protected function hooks() {
		// No page-specific scripts required; Contact Form 7 and native HTML constraints handle form interaction.
	}

	/**
	 * Read Contact page SCF fields with typed, sanitized fallbacks.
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
				'form_subtitle'     => '',
				'form_heading'      => '',
				'form_shortcode'    => '',
				'info_subtitle'     => '',
				'info_heading'      => '',
				'info_text'         => '',
				'phone_label'       => '',
				'phone_prefix'      => '',
				'phone_number'      => '',
				'phone_href'        => '',
				'email_label'       => '',
				'email_address'     => '',
				'address_label'     => '',
				'address_text'      => '',
				'map_embed_url'     => '',
				'map_title'         => '',
				'empty_text'        => '',
			);
		}

		$raw_shortcode  = $this->to_trimmed_string( yachtly_field( 'contact_form_shortcode', $page_id, '' ) );
		$form_shortcode = AdminCustomizer::sanitize_cf7_shortcode( $raw_shortcode );

		$phone_number = $this->to_trimmed_string( yachtly_field( 'contact_phone_number', $page_id, '' ) );
		$phone_href   = ( '' !== $phone_number && preg_match( '/\d/', $phone_number ) ) ? yachtly_phone_href( $phone_number ) : '';

		$raw_email     = $this->to_trimmed_string( yachtly_field( 'contact_email_address', $page_id, '' ) );
		$clean_email   = '' !== $raw_email ? sanitize_email( $raw_email ) : '';
		$email_address = ( '' !== $clean_email && is_email( $clean_email ) ) ? $clean_email : '';

		$raw_map_url   = $this->to_trimmed_string( yachtly_field( 'contact_map_embed_url', $page_id, '' ) );
		$map_embed_url = self::sanitize_map_embed_url( $raw_map_url );

		return array(
			'banner_title'      => $this->to_trimmed_string( yachtly_field( 'contact_page_banner_title', $page_id, '' ) ),
			'banner_breadcrumb' => $this->to_trimmed_string( yachtly_field( 'contact_page_banner_breadcrumb', $page_id, '' ) ),
			'banner_image'      => $this->resolve_image_id( yachtly_field( 'contact_page_banner_image', $page_id, 0 ) ),
			'form_subtitle'     => $this->to_trimmed_string( yachtly_field( 'contact_form_subtitle', $page_id, '' ) ),
			'form_heading'      => $this->to_trimmed_string( yachtly_field( 'contact_form_heading', $page_id, '' ) ),
			'form_shortcode'    => $form_shortcode,
			'info_subtitle'     => $this->to_trimmed_string( yachtly_field( 'contact_info_subtitle', $page_id, '' ) ),
			'info_heading'      => $this->to_trimmed_string( yachtly_field( 'contact_info_heading', $page_id, '' ) ),
			'info_text'         => $this->to_trimmed_string( yachtly_field( 'contact_info_text', $page_id, '' ) ),
			'phone_label'       => $this->to_trimmed_string( yachtly_field( 'contact_phone_label', $page_id, '' ) ),
			'phone_prefix'      => $this->to_trimmed_string( yachtly_field( 'contact_phone_prefix', $page_id, '' ) ),
			'phone_number'      => $phone_number,
			'phone_href'        => $phone_href,
			'email_label'       => $this->to_trimmed_string( yachtly_field( 'contact_email_label', $page_id, '' ) ),
			'email_address'     => $email_address,
			'address_label'     => $this->to_trimmed_string( yachtly_field( 'contact_address_label', $page_id, '' ) ),
			'address_text'      => $this->to_trimmed_string( yachtly_field( 'contact_address_text', $page_id, '' ) ),
			'map_embed_url'     => $map_embed_url,
			'map_title'         => $this->to_trimmed_string( yachtly_field( 'contact_map_title', $page_id, '' ) ),
			'empty_text'        => $this->to_trimmed_string( yachtly_field( 'contact_page_empty_text', $page_id, '' ) ),
		);
	}

	/**
	 * Strictly allowlist HTTPS Google Maps embed URLs for the Contact page iframe.
	 *
	 * Accepts:
	 * - https://(www.|maps.)?google.com/maps/embed...
	 * - https://(www.|maps.)?google.com/maps?...&output=embed
	 *
	 * @param string $raw_url Raw URL string.
	 * @return string Sanitized URL or empty string if rejected.
	 */
	public static function sanitize_map_embed_url( $raw_url ) {
		if ( ! is_scalar( $raw_url ) || is_bool( $raw_url ) ) {
			return '';
		}

		$raw_url = trim( (string) $raw_url );
		if ( '' === $raw_url ) {
			return '';
		}

		$clean_url = esc_url_raw( $raw_url, array( 'https' ) );
		if ( '' === $clean_url ) {
			return '';
		}

		$parts = wp_parse_url( $clean_url );
		if ( ! is_array( $parts ) ) {
			return '';
		}

		$scheme = isset( $parts['scheme'] ) ? strtolower( (string) $parts['scheme'] ) : '';
		$host   = isset( $parts['host'] ) ? strtolower( (string) $parts['host'] ) : '';
		$path   = isset( $parts['path'] ) ? (string) $parts['path'] : '';

		if ( 'https' !== $scheme || ! in_array( $host, self::ALLOWED_MAP_HOSTS, true ) ) {
			return '';
		}

		if ( isset( $parts['user'] ) || isset( $parts['pass'] ) || isset( $parts['port'] ) ) {
			return '';
		}

		$decoded_path = rawurldecode( $path );
		if (
			false !== strpos( $path, '..' )
			|| false !== strpos( $decoded_path, '..' )
			|| false !== strpos( $path, '\\' )
			|| false !== strpos( $decoded_path, '\\' )
		) {
			return '';
		}

		if ( '/maps/embed' === $path || 0 === strpos( $path, '/maps/embed/' ) ) {
			return $clean_url;
		}

		if ( '/maps' === $path || '/maps/' === $path ) {
			$query_args = array();
			if ( isset( $parts['query'] ) ) {
				parse_str( (string) $parts['query'], $query_args );
			}
			if ( isset( $query_args['output'] ) && is_string( $query_args['output'] ) && 'embed' === strtolower( $query_args['output'] ) ) {
				return $clean_url;
			}
		}

		return '';
	}

	/**
	 * Safely convert a scalar value to a trimmed string.
	 *
	 * @param mixed $value Raw field value.
	 * @return string
	 */
	private function to_trimmed_string( $value ) {
		return ( is_scalar( $value ) && ! is_bool( $value ) ) ? trim( (string) $value ) : '';
	}

	/**
	 * Resolve a scalar or ACF image-array field value into a verified image attachment ID.
	 *
	 * @param mixed $raw_value Raw image field value.
	 * @return int
	 */
	private function resolve_image_id( $raw_value ) {
		$attachment_id = 0;

		if ( is_scalar( $raw_value ) && ! is_bool( $raw_value ) ) {
			$attachment_id = absint( $raw_value );
		} elseif ( is_array( $raw_value ) && isset( $raw_value['ID'] ) && is_scalar( $raw_value['ID'] ) && ! is_bool( $raw_value['ID'] ) ) {
			$attachment_id = absint( $raw_value['ID'] );
		}

		return ( $attachment_id > 0 && wp_attachment_is_image( $attachment_id ) ) ? $attachment_id : 0;
	}
}
