<?php
/**
 * Template Name: Pricing Page
 *
 * @package Yachtly
 */

defined( 'ABSPATH' ) || exit;

get_header();
?>
<main id="primary" class="yachtly-main-content">
	<?php get_template_part( 'template-parts/content', 'pricing' ); ?>
</main>
<?php
get_footer();
