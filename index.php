<?php
/**
 * Main fallback index template.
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
					if ( is_home() && ! is_front_page() ) {
						single_post_title();
					} else {
						esc_html_e( 'Latest News', 'yachtly' );
					}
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
							<?php get_template_part( 'template-parts/content', get_post_type() ); ?>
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
