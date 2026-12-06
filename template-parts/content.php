<?php
/**
 * Default archive card template part.
 *
 * @package Yachtly
 */

defined( 'ABSPATH' ) || exit;
?>
<article id="post-<?php the_ID(); ?>" <?php post_class( 'yachtly-entry-card' ); ?>>
	<?php yachtly_post_thumbnail( 'yachtly-card' ); ?>

	<div class="yachtly-entry-card__body">
		<?php if ( 'post' === get_post_type() ) : ?>
			<div class="yachtly-entry-card__meta">
				<?php
				yachtly_posted_on();
				yachtly_posted_by();
				?>
			</div>
		<?php endif; ?>

		<?php
		the_title(
			'<h2 class="yachtly-entry-card__title"><a href="' . esc_url( get_permalink() ) . '" rel="bookmark">',
			'</a></h2>'
		);
		?>

		<div class="entry-summary yachtly-prose">
			<?php the_excerpt(); ?>
		</div>
	</div>
</article>
