<?php
/**
 * Static front page template. Thin wrapper around template-parts/content-home.php.
 *
 * @package Yachtly
 */

defined( 'ABSPATH' ) || exit;

if ( is_home() ) {
	get_template_part( 'index' );
	return;
}

get_header();
?>
<main id="primary" class="yachtly-main-content">
	<?php get_template_part( 'template-parts/content', 'home' ); ?>
</main>
<?php
get_footer();
