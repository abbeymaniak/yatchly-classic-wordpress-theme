<?php
/**
 * Template helpers.
 *
 * @package Yachtly
 */

defined( 'ABSPATH' ) || exit;

if ( ! function_exists( 'yachtly_field' ) ) {
	/**
	 * ACF/SCF-safe field read.
	 *
	 * @param string    $selector Field name.
	 * @param int|false $post_id  Post ID, or false for the current post.
	 * @param mixed     $fallback Returned when ACF/SCF is inactive or the value is null.
	 * @param bool      $format   False returns the raw stored value.
	 * @return mixed
	 */
	function yachtly_field( $selector, $post_id = false, $fallback = null, $format = true ) {
		$value = $fallback;
		if ( function_exists( 'get_field' ) ) {
			$raw_value = get_field( $selector, $post_id, $format );
			$value     = null === $raw_value ? $fallback : $raw_value;
		}
		return apply_filters( 'yachtly_field_value', $value, $selector, $post_id, $fallback );
	}
}

if ( ! function_exists( 'yachtly_asset_version' ) ) {
	/**
	 * Cache-busting version: file mtime, or the theme version if missing.
	 *
	 * @param string $relative_path Path from the theme root.
	 * @return string
	 */
	function yachtly_asset_version( $relative_path ) {
		$file = YACHTLY_DIR . '/' . ltrim( $relative_path, '/' );
		return is_readable( $file ) ? (string) filemtime( $file ) : YACHTLY_VERSION;
	}
}

if ( ! function_exists( 'yachtly_asset_url' ) ) {
	/**
	 * Theme asset URL.
	 *
	 * @param string $relative_path Path from the theme root.
	 * @return string
	 */
	function yachtly_asset_url( $relative_path ) {
		return YACHTLY_URI . '/' . ltrim( $relative_path, '/' );
	}
}

if ( ! function_exists( 'yachtly_query_param' ) ) {
	/**
	 * Read-only scalar from the query string, unslashed and sanitized. Never use to authorize changes.
	 *
	 * @param string   $key       Query-string key.
	 * @param callable $sanitizer Sanitizer for the value.
	 * @param mixed    $fallback  Returned when missing or not a scalar.
	 * @return mixed
	 */
	function yachtly_query_param( $key, $sanitizer = 'sanitize_text_field', $fallback = '' ) {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only public filter.
		if ( ! isset( $_GET[ $key ] ) || ! is_scalar( $_GET[ $key ] ) ) {
			return $fallback;
		}
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- sanitized via $sanitizer.
		return call_user_func( $sanitizer, wp_unslash( $_GET[ $key ] ) );
	}
}

if ( ! function_exists( 'yachtly_mod' ) ) {
	/**
	 * Theme mod with its registered default (and Polylang translation for text keys). Escape at output.
	 *
	 * @param string $key Theme mod name.
	 * @return mixed
	 */
	function yachtly_mod( $key ) {
		return \Yachtly\Core\AdminCustomizer::get( $key );
	}
}

if ( ! function_exists( 'yachtly_the_link' ) ) {
	/**
	 * Echo an ACF/SCF Link field as an <a>. Prints nothing unless label and URL are both set.
	 *
	 * @param array|string $link      ACF Link value (url, title, target).
	 * @param string       $css_class Classes for the <a>.
	 */
	function yachtly_the_link( $link, $css_class = '' ) {
		if ( ! is_array( $link ) || empty( $link['url'] ) || empty( $link['title'] ) ) {
			return;
		}
		$new_tab = isset( $link['target'] ) && '_blank' === $link['target'];
		printf(
			'<a href="%1$s" class="%2$s"%3$s>%4$s%5$s</a>',
			esc_url( $link['url'] ),
			esc_attr( $css_class ),
			$new_tab ? ' target="_blank" rel="noopener noreferrer"' : '',
			esc_html( $link['title'] ),
			$new_tab ? '<span class="screen-reader-text"> ' . esc_html__( '(opens in a new tab)', 'yachtly' ) . '</span>' : ''
		);
	}
}

if ( ! function_exists( 'yachtly_truncate' ) ) {
	/**
	 * Multibyte-safe truncation for plain text.
	 *
	 * @param string $text   Text.
	 * @param int    $length Maximum characters.
	 * @param string $more   Appended when truncated.
	 * @return string
	 */
	function yachtly_truncate( $text, $length = 100, $more = '…' ) {
		$text = wp_strip_all_tags( (string) $text );
		return mb_strlen( $text ) > $length ? rtrim( mb_substr( $text, 0, $length ) ) . $more : $text;
	}
}

if ( ! function_exists( 'yachtly_translate_page_id' ) ) {
	/**
	 * Resolve a page ID to the current Polylang language when a translation exists.
	 *
	 * @param int $page_id Stored page ID.
	 * @return int
	 */
	function yachtly_translate_page_id( $page_id ) {
		$page_id = absint( $page_id );
		if ( ! $page_id ) {
			return 0;
		}
		$translated_page_id = function_exists( 'pll_get_post' ) ? (int) pll_get_post( $page_id ) : 0;
		return $translated_page_id ? $translated_page_id : $page_id;
	}
}

if ( ! function_exists( 'yachtly_phone_href' ) ) {
	/**
	 * Build a sanitized tel: URI from a phone string.
	 *
	 * @param string $phone Display phone number.
	 * @return string
	 */
	function yachtly_phone_href( $phone ) {
		$digits = preg_replace( '/[^0-9+]/', '', (string) $phone );
		return '' !== $digits ? 'tel:' . $digits : '';
	}
}

if ( ! function_exists( 'yachtly_home_url' ) ) {
	/**
	 * Return the active Polylang language home URL, falling back to home_url( '/' ).
	 *
	 * @return string
	 */
	function yachtly_home_url() {
		if ( function_exists( 'pll_home_url' ) ) {
			$lang_home = (string) pll_home_url();
			if ( '' !== $lang_home ) {
				return $lang_home;
			}
		}

		return home_url( '/' );
	}
}

if ( ! function_exists( 'yachtly_search_url' ) ) {
	/**
	 * Return the active Polylang language search endpoint URL (e.g. /fr/ rather than /fr/accueil/),
	 * falling back to home_url( '/' ).
	 *
	 * @return string
	 */
	function yachtly_search_url() {
		if ( function_exists( 'PLL' ) && isset( PLL()->curlang ) && is_object( PLL()->curlang ) && method_exists( PLL()->curlang, 'get_search_url' ) ) {
			$search_url = (string) PLL()->curlang->get_search_url();
			if ( '' !== $search_url ) {
				return $search_url;
			}
		}

		return home_url( '/' );
	}
}
