<?php
/**
 * 404 Not Found template matching frontend/page-404.html.
 *
 * @package Yachtly
 */

defined( 'ABSPATH' ) || exit;

$yachtly_404_image  = (int) yachtly_mod( 'yachtly_404_image' );
$yachtly_404_title  = (string) yachtly_mod( 'yachtly_404_title' );
$yachtly_404_text   = (string) yachtly_mod( 'yachtly_404_text' );
$yachtly_404_button = (string) yachtly_mod( 'yachtly_404_button_label' );

if ( '' === $yachtly_404_title ) {
	$yachtly_404_title = __( 'Page not found!', 'yachtly' );
}
if ( '' === $yachtly_404_text ) {
	$yachtly_404_text = __( 'Sorry we could not find that page. It may have been moved or removed.', 'yachtly' );
}
if ( '' === $yachtly_404_button ) {
	$yachtly_404_button = __( 'Back to Home', 'yachtly' );
}

get_header();
?>
<main id="primary" class="yachtly-main-content bg-white">
	<section class="auto-container pt-120 pb-70" aria-labelledby="yachtly-404-heading">
		<div class="row">
			<div class="col-xl-12">
				<div class="error-page__inner">
					<div class="error-page__title-box">
						<?php if ( $yachtly_404_image ) : ?>
							<?php
							echo wp_get_attachment_image(
								$yachtly_404_image,
								'large',
								false,
								array(
									'alt' => '',
								)
							);
							?>
						<?php endif; ?>
						<h1 id="yachtly-404-heading" class="h3 error-page__sub-title">
							<?php echo esc_html( $yachtly_404_title ); ?>
						</h1>
					</div>

					<p class="error-page__text">
						<?php echo nl2br( esc_html( $yachtly_404_text ) ); ?>
					</p>

					<form class="error-page__form" role="search" method="get" action="<?php echo esc_url( yachtly_search_url() ); ?>">
						<div class="error-page__form-input">
							<label for="yachtly-404-search" class="screen-reader-text">
								<?php esc_html_e( 'Search this site', 'yachtly' ); ?>
							</label>
							<input
								id="yachtly-404-search"
								type="search"
								name="s"
								value="<?php echo esc_attr( get_search_query() ); ?>"
								placeholder="<?php esc_attr_e( 'Search here', 'yachtly' ); ?>"
							>
							<button type="submit" aria-label="<?php esc_attr_e( 'Submit search', 'yachtly' ); ?>">
								<i class="lnr lnr-icon-magnifier" aria-hidden="true"></i>
							</button>
						</div>
					</form>

					<a href="<?php echo esc_url( yachtly_home_url() ); ?>" class="btn-style-two">
						<span class="btn-arrow-left" aria-hidden="true"><i class="fa-regular fa-arrow-right"></i></span>
						<span class="btn-title"><?php echo esc_html( $yachtly_404_button ); ?></span>
						<span class="btn-arrow-right" aria-hidden="true"><i class="fa-regular fa-arrow-right"></i></span>
					</a>
				</div>
			</div>
		</div>
	</section>
</main>
<?php
get_footer();
