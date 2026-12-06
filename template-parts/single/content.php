<?php
/**
 * Default single post body (fallback when no post-type-specific single part exists).
 *
 * @package Yachtly
 */

defined( 'ABSPATH' ) || exit;
?>
<article id="post-<?php the_ID(); ?>" <?php post_class( 'yachtly-default-section' ); ?>>
	<div class="container">
		<div class="row g-5">
			<div class="col-lg-8">
				<header class="mb-4">
					<?php the_title( '<h1 class="h2 mb-3">', '</h1>' ); ?>
					<div class="yachtly-entry-card__meta">
						<?php
						yachtly_posted_on();
						yachtly_posted_by();
						?>
					</div>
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

				<?php
				if ( comments_open() || get_comments_number() ) {
					comments_template();
				}
				?>
			</div>

			<div class="col-lg-4">
				<?php get_sidebar(); ?>
			</div>
		</div>
	</div>
</article>
