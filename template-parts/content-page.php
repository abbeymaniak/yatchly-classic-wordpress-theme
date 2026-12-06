<?php
/**
 * Default page body template part.
 *
 * @package Yachtly
 */

defined( 'ABSPATH' ) || exit;
?>
<article id="post-<?php the_ID(); ?>" <?php post_class(); ?>>
	<header class="mb-4">
		<?php the_title( '<h1 class="h2">', '</h1>' ); ?>
	</header>

	<?php if ( has_post_thumbnail() ) : ?>
		<div class="mb-4">
			<?php yachtly_post_thumbnail( 'large' ); ?>
		</div>
	<?php endif; ?>

	<div class="entry-content yachtly-prose">
		<?php
		the_content();
		wp_link_pages(
			array(
				'before' => '<div class="page-links">' . esc_html__( 'Pages:', 'yachtly' ),
				'after'  => '</div>',
			)
		);
		?>
	</div>
</article>
