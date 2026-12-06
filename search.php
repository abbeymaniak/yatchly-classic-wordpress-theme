<?php
/**
 * Search results template.
 *
 * @package Yachtly
 */

defined( 'ABSPATH' ) || exit;

get_header();
?>
<main id="primary" class="yachtly-main-content">
	<section class="yachtly-default-section">
		<div class="container">
			<header class="mb-5">
				<h1 class="h2">
					<?php
					printf(
						/* translators: %s: search query. */
						esc_html__( 'Search results for: %s', 'yachtly' ),
						'<span>' . esc_html( get_search_query() ) . '</span>'
					);
					?>
				</h1>
			</header>

			<?php if ( have_posts() ) : ?>
				<div class="row g-4">
					<?php
					while ( have_posts() ) :
						the_post();
						?>
						<div class="col-md-6 col-lg-4">
							<?php get_template_part( 'template-parts/content', 'search' ); ?>
						</div>
						<?php
					endwhile;
					?>
				</div>
				<div class="yachtly-pagination">
					<?php
					the_posts_pagination(
						array(
							'mid_size'  => 2,
							'prev_text' => esc_html__( 'Previous', 'yachtly' ),
							'next_text' => esc_html__( 'Next', 'yachtly' ),
						)
					);
					?>
				</div>
			<?php else : ?>
				<?php get_template_part( 'template-parts/content', 'none' ); ?>
			<?php endif; ?>
		</div>
	</section>
</main>
<?php
get_footer();
