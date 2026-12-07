<?php
/**
 * Testimonials page template body converted from frontend/page-testimonial.html.
 *
 * @package Yachtly
 */

use Yachtly\Pages\Testimonials;
use Yachtly\PostTypes\Testimonial;

defined( 'ABSPATH' ) || exit;

$yachtly_page_id    = get_queried_object_id();
$yachtly_page_title = $yachtly_page_id
	? trim( html_entity_decode( wp_strip_all_tags( get_the_title( $yachtly_page_id ) ), ENT_QUOTES, 'UTF-8' ) )
	: '';

if ( post_password_required( $yachtly_page_id ) ) {
	if ( '' !== $yachtly_page_title ) {
		get_template_part(
			YACHTLY_PARTIALS . '/_page-banner',
			null,
			array(
				'title'            => $yachtly_page_title,
				'breadcrumb_label' => $yachtly_page_title,
				'image_id'         => 0,
			)
		);
	}
	?>
	<section class="testimonial-section yachtly-testimonials-page fix section-padding">
		<div class="container">
			<div class="yachtly-prose">
				<?php echo get_the_password_form( $yachtly_page_id ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Core WordPress password form HTML. ?>
			</div>
		</div>
	</section>
	<?php
	return;
}

$yachtly_contents = Testimonials::get_instance()->get_contents( $yachtly_page_id );
$yachtly_items    = Testimonial::get_instance()->get_testimonials( $yachtly_contents['max_items'] );

$yachtly_banner_title = '' !== $yachtly_contents['banner_title']
	? $yachtly_contents['banner_title']
	: $yachtly_page_title;

$yachtly_banner_crumb = '' !== $yachtly_contents['banner_breadcrumb']
	? $yachtly_contents['banner_breadcrumb']
	: $yachtly_banner_title;

if ( '' !== $yachtly_banner_title ) {
	get_template_part(
		YACHTLY_PARTIALS . '/_page-banner',
		null,
		array(
			'title'            => $yachtly_banner_title,
			'breadcrumb_label' => $yachtly_banner_crumb,
			'image_id'         => $yachtly_contents['banner_image'],
		)
	);
}

$yachtly_has_heading = '' !== $yachtly_contents['title_accent'] || '' !== $yachtly_contents['title_rest'];
$yachtly_has_rating  = '' !== $yachtly_contents['rating_score'] || '' !== $yachtly_contents['rating_note'];
$yachtly_has_left    = '' !== $yachtly_contents['subtitle'] || $yachtly_has_heading || $yachtly_has_rating;
$yachtly_has_image   = $yachtly_contents['feature_image'] > 0;
$yachtly_has_items   = ! empty( $yachtly_items );
$yachtly_total_items = count( $yachtly_items );

if ( $yachtly_has_left || $yachtly_has_image || $yachtly_has_items || '' !== $yachtly_contents['empty_text'] ) :
	$yachtly_quote_icon_url = yachtly_asset_url( 'assets/images/icons/quote-icon-2-1.png' );
	$yachtly_slider_col_cls = ( $yachtly_has_left && $yachtly_has_image )
		? 'col-xl-5 col-lg-8 col-md-7'
		: ( $yachtly_has_left || $yachtly_has_image ? 'col-xl-7 col-lg-7' : 'col-12' );
	?>
	<section
		class="testimonial-section yachtly-testimonials-page fix section-padding"
		<?php echo $yachtly_has_heading ? 'aria-labelledby="yachtly-testimonials-heading"' : 'aria-label="' . esc_attr__( 'Client testimonials', 'yachtly' ) . '"'; ?>
	>
		<div class="container">
			<div class="row justify-content-between align-items-end">
				<?php if ( $yachtly_has_left ) : ?>
					<div class="col-xl-4">
						<div class="testimonial-content-two">
							<?php if ( '' !== $yachtly_contents['subtitle'] || $yachtly_has_heading ) : ?>
								<div class="sec-title mb-0">
									<?php if ( '' !== $yachtly_contents['subtitle'] ) : ?>
										<span class="sub-title"><?php echo esc_html( $yachtly_contents['subtitle'] ); ?></span>
									<?php endif; ?>
									<?php if ( $yachtly_has_heading ) : ?>
										<h2 id="yachtly-testimonials-heading" class="title split-title">
											<?php if ( '' !== $yachtly_contents['title_accent'] ) : ?>
												<span><?php echo esc_html( $yachtly_contents['title_accent'] ); ?></span>
											<?php endif; ?>
											<?php echo esc_html( $yachtly_contents['title_rest'] ); ?>
										</h2>
									<?php endif; ?>
								</div>
							<?php endif; ?>

							<?php if ( $yachtly_has_rating ) : ?>
								<div class="testi-ratting">
									<div class="rattings">
										<?php if ( '' !== $yachtly_contents['rating_score'] ) : ?>
											<div class="h2 ratting-count"><?php echo esc_html( $yachtly_contents['rating_score'] ); ?></div>
										<?php endif; ?>
										<div class="star">
											<?php for ( $yachtly_s = 1; $yachtly_s <= 5; $yachtly_s++ ) : ?>
												<i class="<?php echo $yachtly_s <= $yachtly_contents['rating_stars'] ? 'fa-solid fa-star' : 'fa-regular fa-star'; ?>" aria-hidden="true"></i>
											<?php endfor; ?>
											<span class="screen-reader-text">
												<?php
												printf(
													/* translators: %d: star rating out of 5. */
													esc_html__( 'Rated %d out of 5 stars', 'yachtly' ),
													(int) $yachtly_contents['rating_stars']
												);
												?>
											</span>
										</div>
									</div>
									<?php if ( '' !== $yachtly_contents['rating_note'] ) : ?>
										<div class="testi-line" aria-hidden="true"></div>
										<p><?php echo nl2br( esc_html( $yachtly_contents['rating_note'] ) ); ?></p>
									<?php endif; ?>
								</div>
							<?php endif; ?>
						</div>
					</div>
				<?php endif; ?>

				<?php if ( $yachtly_has_image ) : ?>
					<div class="col-xl-3 col-lg-4 col-md-5">
						<div class="testimonial-image-one">
							<?php
							echo wp_get_attachment_image(
								$yachtly_contents['feature_image'],
								'yachtly-portrait',
								false,
								array(
									'alt' => '',
								)
							);
							?>
						</div>
					</div>
				<?php endif; ?>

				<?php if ( $yachtly_has_items ) : ?>
					<div class="<?php echo esc_attr( $yachtly_slider_col_cls ); ?>">
						<div
							class="testimonial-area-two yachtly-carousel"
							role="region"
							aria-roledescription="carousel"
							aria-label="<?php esc_attr_e( 'Client reviews', 'yachtly' ); ?>"
							data-yachtly-carousel
							data-status-template="<?php echo esc_attr( /* translators: 1: current slide number, 2: total slides. */ __( 'Showing testimonial %1$d of %2$d', 'yachtly' ) ); ?>"
						>
							<?php if ( $yachtly_total_items > 1 ) : ?>
								<div class="array-button">
									<button
										type="button"
										class="array-prev"
										data-carousel-prev
										aria-label="<?php esc_attr_e( 'Previous testimonial', 'yachtly' ); ?>"
									>
										<i class="fa-solid fa-chevron-left" aria-hidden="true"></i>
									</button>
									<button
										type="button"
										class="array-next"
										data-carousel-next
										aria-label="<?php esc_attr_e( 'Next testimonial', 'yachtly' ); ?>"
									>
										<i class="fa-solid fa-chevron-right" aria-hidden="true"></i>
									</button>
								</div>
							<?php endif; ?>

							<div
								class="yachtly-carousel-track"
								tabindex="0"
								role="group"
								aria-label="<?php esc_attr_e( 'Testimonials list', 'yachtly' ); ?>"
								data-carousel-track
							>
								<?php foreach ( $yachtly_items as $yachtly_idx => $yachtly_item ) : ?>
									<?php
									$yachtly_slide_label = sprintf(
										/* translators: 1: slide number, 2: total number of slides. */
										__( '%1$d of %2$d', 'yachtly' ),
										$yachtly_idx + 1,
										$yachtly_total_items
									);
									$yachtly_has_meta  = $yachtly_item['avatar_id'] || '' !== $yachtly_item['author_name'] || '' !== $yachtly_item['author_role'];
									$yachtly_inner_cls = 'inner-box' . ( ! $yachtly_has_meta && $yachtly_total_items > 1 ? ' yachtly-no-meta' : '' );
									?>
									<article
										class="testimonial-block-two yachtly-carousel-slide"
										role="group"
										aria-roledescription="slide"
										aria-label="<?php echo esc_attr( $yachtly_slide_label ); ?>"
										data-carousel-slide
									>
										<div class="<?php echo esc_attr( $yachtly_inner_cls ); ?>">
											<div class="top-items">
												<div class="quote-icon" aria-hidden="true">
													<img
														src="<?php echo esc_url( $yachtly_quote_icon_url ); ?>"
														alt=""
														width="48"
														height="36"
														<?php echo $yachtly_idx > 0 ? 'loading="lazy" ' : ''; ?>decoding="async"
													>
												</div>
												<div class="star">
													<?php for ( $yachtly_star = 1; $yachtly_star <= 5; $yachtly_star++ ) : ?>
														<i class="<?php echo $yachtly_star <= $yachtly_item['rating'] ? 'fa-solid fa-star' : 'fa-regular fa-star'; ?>" aria-hidden="true"></i>
													<?php endfor; ?>
													<span class="screen-reader-text">
														<?php
														printf(
															/* translators: %d: star rating out of 5. */
															esc_html__( 'Rated %d out of 5 stars', 'yachtly' ),
															(int) $yachtly_item['rating']
														);
														?>
													</span>
												</div>
											</div>

											<?php if ( '' !== $yachtly_item['quote'] ) : ?>
												<blockquote class="text">
													<?php echo esc_html( $yachtly_item['quote'] ); ?>
												</blockquote>
											<?php endif; ?>

											<?php if ( $yachtly_has_meta ) : ?>
												<div class="infu">
													<?php if ( $yachtly_item['avatar_id'] ) : ?>
														<div class="image">
															<?php
															echo wp_get_attachment_image(
																$yachtly_item['avatar_id'],
																'yachtly-thumbnail',
																false,
																array(
																	'alt' => '',
																)
															);
															?>
														</div>
													<?php endif; ?>
													<div class="name-info">
														<?php if ( '' !== $yachtly_item['author_name'] ) : ?>
															<div class="h5 name"><?php echo esc_html( $yachtly_item['author_name'] ); ?></div>
														<?php endif; ?>
														<?php if ( '' !== $yachtly_item['author_role'] ) : ?>
															<span><?php echo esc_html( $yachtly_item['author_role'] ); ?></span>
														<?php endif; ?>
													</div>
												</div>
											<?php endif; ?>
										</div>
									</article>
								<?php endforeach; ?>
							</div>

							<?php if ( $yachtly_total_items > 1 ) : ?>
								<nav
									class="yachtly-carousel-markers"
									aria-label="<?php esc_attr_e( 'Choose a testimonial', 'yachtly' ); ?>"
									data-carousel-markers
								>
									<?php foreach ( $yachtly_items as $yachtly_marker_idx => $yachtly_marker_item ) : ?>
										<?php
										$yachtly_btn_label = sprintf(
											/* translators: 1: slide number, 2: reviewer name. */
											__( 'Go to testimonial %1$d: %2$s', 'yachtly' ),
											$yachtly_marker_idx + 1,
											'' !== $yachtly_marker_item['author_name'] ? $yachtly_marker_item['author_name'] : (string) ( $yachtly_marker_idx + 1 )
										);
										?>
										<button
											type="button"
											class="yachtly-carousel-marker"
											data-carousel-marker="<?php echo esc_attr( (string) $yachtly_marker_idx ); ?>"
											aria-label="<?php echo esc_attr( $yachtly_btn_label ); ?>"
											<?php echo 0 === $yachtly_marker_idx ? 'aria-current="true"' : ''; ?>
										></button>
									<?php endforeach; ?>
								</nav>

								<p class="screen-reader-text" role="status" aria-live="polite" data-carousel-status></p>
							<?php endif; ?>
						</div>
					</div>
				<?php elseif ( '' !== $yachtly_contents['empty_text'] ) : ?>
					<div class="<?php echo esc_attr( $yachtly_slider_col_cls ); ?>">
						<p class="yachtly-empty-state mb-0"><?php echo esc_html( $yachtly_contents['empty_text'] ); ?></p>
					</div>
				<?php endif; ?>
			</div>
		</div>
	</section>
<?php endif; ?>
