<?php
/**
 * Single post dispatcher. Routes each post type to template-parts/single/content-{post-type}.php.
 *
 * @package Yachtly
 */

defined( 'ABSPATH' ) || exit;

get_header();
?>
<main id="primary" class="yachtly-main-content">
	<?php
	while ( have_posts() ) :
		the_post();
		get_template_part( 'template-parts/single/content', get_post_type() );
	endwhile;
	?>
</main>
<?php
get_footer();
