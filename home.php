<?php
/**
 * Blog index template (News Grid) converted from frontend/news-grid.html.
 *
 * @package Yachtly
 */

defined( 'ABSPATH' ) || exit;

get_header();
?>
<main id="primary" class="yachtly-main-content">
	<?php get_template_part( 'template-parts/content', 'news' ); ?>
</main>
<?php
get_footer();
