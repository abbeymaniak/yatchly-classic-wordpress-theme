<?php
/**
 * Template Name: Yachts Page
 *
 * @package Yachtly
 */

defined( 'ABSPATH' ) || exit;

get_header();
?>
<main id="primary" class="yachtly-main-content">
	<?php get_template_part( 'template-parts/content', 'yachts' ); ?>
</main>
<?php
get_footer();
