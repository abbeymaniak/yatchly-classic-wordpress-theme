<?php
/**
 * Polylang language switcher partial.
 *
 * @package Yachtly
 */

defined( 'ABSPATH' ) || exit;

$yachtly_languages = function_exists( 'pll_the_languages' ) ? pll_the_languages( array( 'raw' => true ) ) : array();
if ( ! is_array( $yachtly_languages ) || count( $yachtly_languages ) < 2 ) {
	return;
}

$yachtly_nav_label = isset( $args['aria_label'] ) && '' !== $args['aria_label']
	? (string) $args['aria_label']
	: __( 'Language switcher', 'yachtly' );
?>
<nav class="yachtly-lang-switcher" aria-label="<?php echo esc_attr( $yachtly_nav_label ); ?>">
	<ul class="yachtly-lang-switcher__list">
		<?php foreach ( $yachtly_languages as $yachtly_language ) : ?>
			<li>
				<a
					class="yachtly-lang-switcher__link"
					href="<?php echo esc_url( $yachtly_language['url'] ); ?>"
					lang="<?php echo esc_attr( $yachtly_language['slug'] ); ?>"
					hreflang="<?php echo esc_attr( $yachtly_language['slug'] ); ?>"
					<?php echo ! empty( $yachtly_language['current_lang'] ) ? ' aria-current="true"' : ''; ?>
				>
					<?php echo esc_html( $yachtly_language['name'] ); ?>
				</a>
			</li>
		<?php endforeach; ?>
	</ul>
</nav>
