<?php
/**
 * Archive template (categories, tags, author, and date archives) using the Yachtly News Grid layout.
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
