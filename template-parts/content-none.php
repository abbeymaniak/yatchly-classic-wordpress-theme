<?php
/**
 * Empty state template part when no posts match the query.
 *
 * @package Yachtly
 */

defined( 'ABSPATH' ) || exit;
?>
<section class="no-results not-found py-4">
	<header class="mb-3">
		<h2 class="h4"><?php esc_html_e( 'Nothing Found', 'yachtly' ); ?></h2>
	</header>

	<div class="page-content yachtly-prose">
		<?php if ( is_search() ) : ?>
			<p><?php esc_html_e( 'Sorry, nothing matched your search terms. Please try again with different keywords.', 'yachtly' ); ?></p>
		<?php else : ?>
			<p><?php esc_html_e( 'It seems we cannot find what you are looking for. Perhaps searching can help.', 'yachtly' ); ?></p>
		<?php endif; ?>

		<?php get_search_form(); ?>
	</div>
</section>
