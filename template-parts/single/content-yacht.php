<?php
/**
 * Single yacht detail template part converted from frontend/page-yacht-details.html.
 *
 * @package Yachtly
 */

use Yachtly\Pages\Yachts;
use Yachtly\PostTypes\Yacht;

defined( 'ABSPATH' ) || exit;

$yachtly_post_id      = get_the_ID();
$yachtly_yacht_model  = Yacht::get_instance();
$yachtly_page_service = Yachts::get_instance();

$yachtly_details      = $yachtly_yacht_model->get_single_details( $yachtly_post_id );
$yachtly_listing_page = $yachtly_page_service->get_listing_page();
$yachtly_related      = $yachtly_yacht_model->get_related_yachts( $yachtly_post_id, 3 );
$yachtly_share_links  = $yachtly_details['show_share'] ? $yachtly_page_service->get_share_links( $yachtly_post_id ) : array();

$yachtly_title        = html_entity_decode( wp_strip_all_tags( get_the_title( $yachtly_post_id ) ), ENT_QUOTES, 'UTF-8' );
$yachtly_banner_title = '' !== $yachtly_details['banner_title']
	? $yachtly_details['banner_title']
	: ( '' !== $yachtly_title ? $yachtly_title : __( 'Yacht Details', 'yachtly' ) );
$yachtly_crumb_title  = '' !== $yachtly_title ? $yachtly_title : $yachtly_banner_title;

$yachtly_banner_image = $yachtly_details['banner_image'];
if ( ! $yachtly_banner_image && ! empty( $yachtly_listing_page['banner_image'] ) ) {
	$yachtly_banner_image = (int) $yachtly_listing_page['banner_image'];
}
if ( ! $yachtly_banner_image ) {
	$yachtly_thumb_id = (int) get_post_thumbnail_id( $yachtly_post_id );
	if ( $yachtly_thumb_id > 0 && wp_attachment_is_image( $yachtly_thumb_id ) ) {
		$yachtly_banner_image = $yachtly_thumb_id;
	}
}

get_template_part(
	YACHTLY_PARTIALS . '/_page-banner',
	null,
	array(
		'title'            => $yachtly_banner_title,
		'breadcrumb_label' => $yachtly_crumb_title,
		'parent_label'     => $yachtly_listing_page['title'],
		'parent_url'       => $yachtly_listing_page['url'],
		'image_id'         => $yachtly_banner_image,
	)
);

if ( post_password_required( $yachtly_post_id ) ) :
	?>
	<section class="blog-details fix section-padding">
		<div class="container">
			<div class="yachtly-prose">
				<?php echo get_the_password_form( $yachtly_post_id ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Core WordPress password form HTML. ?>
			</div>
		</div>
	</section>
	<?php
	return;
endif;

$yachtly_cf7_available  = shortcode_exists( 'contact-form-7' );
$yachtly_raw_content    = (string) get_post_field( 'post_content', $yachtly_post_id );
$yachtly_has_content    = '' !== trim( wp_strip_all_tags( $yachtly_raw_content ) );
$yachtly_has_gallery    = ! empty( $yachtly_details['gallery'] );
$yachtly_has_specs      = ! empty( $yachtly_details['specs'] );
$yachtly_has_additional = '' !== trim( $yachtly_details['additional_description'] );
$yachtly_has_overview   = '' !== $yachtly_details['overview_heading'] || $yachtly_has_content || $yachtly_has_specs || $yachtly_has_additional;
$yachtly_has_reqs       = ! empty( $yachtly_details['requirements'] );
$yachtly_has_share      = ! empty( $yachtly_share_links );
$yachtly_has_question   = $yachtly_cf7_available && '' !== $yachtly_details['question_shortcode'];
$yachtly_has_booking    = $yachtly_cf7_available && '' !== $yachtly_details['booking_shortcode'];
$yachtly_has_related    = ! empty( $yachtly_related );
$yachtly_has_sidebar    = $yachtly_has_booking || $yachtly_has_related;
$yachtly_has_main       = $yachtly_has_gallery || $yachtly_has_overview || $yachtly_has_reqs || $yachtly_has_share || $yachtly_has_question;
$yachtly_req_tag        = '' !== $yachtly_details['overview_heading'] ? 'h3' : 'h2';

if ( $yachtly_has_main || $yachtly_has_sidebar ) :
	$yachtly_main_col_class = $yachtly_has_sidebar ? 'col-xl-8 col-lg-7' : 'col-12';
	?>
	<section class="blog-details fix section-padding">
		<div class="container">
			<div class="row g-4">
				<?php if ( $yachtly_has_main ) : ?>
					<div class="<?php echo esc_attr( $yachtly_main_col_class ); ?> product-details rd-page">
						<?php if ( $yachtly_has_gallery ) : ?>
							<?php
							$yachtly_first_id   = (int) $yachtly_details['gallery'][0];
							$yachtly_first_src  = (string) wp_get_attachment_image_url( $yachtly_first_id, 'large' );
							$yachtly_first_full = (string) wp_get_attachment_image_url( $yachtly_first_id, 'full' );
							$yachtly_first_alt  = trim( (string) get_post_meta( $yachtly_first_id, '_wp_attachment_image_alt', true ) );
							if ( '' === $yachtly_first_alt ) {
								$yachtly_first_alt = $yachtly_title;
							}
							?>
							<?php if ( '' !== $yachtly_first_src ) : ?>
								<div class="bxslider yachtly-gallery" data-yachtly-gallery>
									<div class="slider-content">
										<figure class="image-box">
											<button
												type="button"
												class="yachtly-gallery-trigger"
												data-yachtly-gallery-open
												data-full-src="<?php echo esc_url( '' !== $yachtly_first_full ? $yachtly_first_full : $yachtly_first_src ); ?>"
												aria-label="<?php echo esc_attr( sprintf( /* translators: %s: yacht name. */ __( 'View full-size photo of %s', 'yachtly' ), $yachtly_title ) ); ?>"
											>
												<img
													src="<?php echo esc_url( $yachtly_first_src ); ?>"
													alt="<?php echo esc_attr( $yachtly_first_alt ); ?>"
													class="yachtly-gallery-main-img"
													data-yachtly-gallery-main
													decoding="async"
												>
											</button>
										</figure>

										<?php if ( count( $yachtly_details['gallery'] ) > 1 ) : ?>
											<div class="slider-pager">
												<ul class="thumb-box list-unstyled" role="list">
													<?php foreach ( $yachtly_details['gallery'] as $yachtly_idx => $yachtly_img_id ) : ?>
														<?php
														$yachtly_img_large = (string) wp_get_attachment_image_url( $yachtly_img_id, 'large' );
														$yachtly_img_full  = (string) wp_get_attachment_image_url( $yachtly_img_id, 'full' );
														$yachtly_img_thumb = (string) wp_get_attachment_image_url( $yachtly_img_id, 'thumbnail' );
														if ( '' === $yachtly_img_large ) {
															continue;
														}
														$yachtly_img_alt = trim( (string) get_post_meta( $yachtly_img_id, '_wp_attachment_image_alt', true ) );
														if ( '' === $yachtly_img_alt ) {
															/* translators: 1: yacht name, 2: photo number. */
															$yachtly_img_alt = sprintf( __( '%1$s photo %2$d', 'yachtly' ), $yachtly_title, $yachtly_idx + 1 );
														}
														$yachtly_is_active = 0 === $yachtly_idx;
														?>
														<li class="mb-0">
															<button
																type="button"
																class="yachtly-gallery-thumb<?php echo $yachtly_is_active ? ' active' : ''; ?>"
																data-yachtly-gallery-thumb
																data-large-src="<?php echo esc_url( $yachtly_img_large ); ?>"
																data-full-src="<?php echo esc_url( '' !== $yachtly_img_full ? $yachtly_img_full : $yachtly_img_large ); ?>"
																data-alt="<?php echo esc_attr( $yachtly_img_alt ); ?>"
																aria-pressed="<?php echo $yachtly_is_active ? 'true' : 'false'; ?>"
																aria-label="<?php echo esc_attr( sprintf( /* translators: %d: image number. */ __( 'Show yacht photo %d', 'yachtly' ), $yachtly_idx + 1 ) ); ?>"
															>
																<img
																	src="<?php echo esc_url( '' !== $yachtly_img_thumb ? $yachtly_img_thumb : $yachtly_img_large ); ?>"
																	alt=""
																	aria-hidden="true"
																	loading="lazy"
																	decoding="async"
																>
															</button>
														</li>
													<?php endforeach; ?>
												</ul>
											</div>
										<?php endif; ?>
									</div>

									<dialog
										class="yachtly-lightbox"
										data-yachtly-lightbox
										aria-label="<?php esc_attr_e( 'Yacht photo preview', 'yachtly' ); ?>"
									>
										<div class="yachtly-lightbox__inner">
											<button
												type="button"
												class="yachtly-lightbox__close"
												data-yachtly-lightbox-close
												aria-label="<?php esc_attr_e( 'Close photo preview', 'yachtly' ); ?>"
											>
												<i class="fa-solid fa-xmark" aria-hidden="true"></i>
											</button>
											<img
												src="<?php echo esc_url( '' !== $yachtly_first_full ? $yachtly_first_full : $yachtly_first_src ); ?>"
												alt="<?php echo esc_attr( $yachtly_first_alt ); ?>"
												class="yachtly-lightbox__img"
												data-yachtly-lightbox-img
											>
										</div>
									</dialog>
								</div>
							<?php endif; ?>
						<?php endif; ?>

						<div class="room-details__left">
							<?php if ( $yachtly_has_overview ) : ?>
								<div class="wrapper">
									<?php if ( '' !== $yachtly_details['overview_heading'] ) : ?>
										<h2><?php echo esc_html( $yachtly_details['overview_heading'] ); ?></h2>
									<?php endif; ?>

									<?php if ( $yachtly_has_content ) : ?>
										<div class="text yachtly-prose">
											<?php the_content(); ?>
										</div>
									<?php endif; ?>

									<?php if ( $yachtly_has_specs ) : ?>
										<div class="row justify-content-center">
											<div class="col-xl-12">
												<div class="room-details__content-right mb-40 mt-20">
													<div class="room-details__details-box">
														<dl class="row mb-0">
															<?php foreach ( $yachtly_details['specs'] as $yachtly_spec ) : ?>
																<div class="col-sm-6 d-sm-flex justify-content-sm-between mb-20 mb-sm-30">
																	<dt class="mb-0 h6"><?php echo esc_html( $yachtly_spec['label'] ); ?></dt>
																	<dd class="text mb-0"><?php echo esc_html( $yachtly_spec['value'] ); ?></dd>
																</div>
															<?php endforeach; ?>
														</dl>
													</div>
												</div>
											</div>
										</div>
									<?php endif; ?>

									<?php if ( $yachtly_has_additional ) : ?>
										<p class="text">
											<?php echo nl2br( esc_html( $yachtly_details['additional_description'] ) ); ?>
										</p>
									<?php endif; ?>
								</div>
							<?php endif; ?>

							<?php if ( $yachtly_has_reqs ) : ?>
								<div class="mt-40">
									<?php if ( '' !== $yachtly_details['requirements_heading'] ) : ?>
										<<?php echo tag_escape( $yachtly_req_tag ); ?> class="h3"><?php echo esc_html( $yachtly_details['requirements_heading'] ); ?></<?php echo tag_escape( $yachtly_req_tag ); ?>>
									<?php endif; ?>
									<ul class="list-style mb-50">
										<?php foreach ( $yachtly_details['requirements'] as $yachtly_requirement ) : ?>
											<li><?php echo esc_html( $yachtly_requirement ); ?></li>
										<?php endforeach; ?>
									</ul>
								</div>
							<?php endif; ?>

							<?php if ( $yachtly_has_share ) : ?>
								<div class="d-sm-flex align-items-sm-center justify-content-sm-between pt-40 pb-40 border-top">
									<div class="h6 my-sm-0"><?php esc_html_e( 'Share Details', 'yachtly' ); ?></div>
									<div class="blog-details__social-list">
										<?php foreach ( $yachtly_share_links as $yachtly_share ) : ?>
											<a
												href="<?php echo esc_url( $yachtly_share['url'] ); ?>"
												target="_blank"
												rel="noopener noreferrer"
											>
												<i class="<?php echo esc_attr( $yachtly_share['icon'] ); ?>" aria-hidden="true"></i>
												<span class="screen-reader-text">
													<?php
													echo esc_html(
														$yachtly_share['label'] . ' ' . __( '(opens in a new tab)', 'yachtly' )
													);
													?>
												</span>
											</a>
										<?php endforeach; ?>
									</div>
								</div>
							<?php endif; ?>

							<?php if ( $yachtly_has_question ) : ?>
								<div class="p-4 p-lg-5 bg-white yachtly-question-card">
									<?php if ( '' !== $yachtly_details['question_heading'] ) : ?>
										<h2 class="h4 mt-0 mb-30"><?php echo esc_html( $yachtly_details['question_heading'] ); ?></h2>
									<?php endif; ?>
									<?php echo do_shortcode( $yachtly_details['question_shortcode'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Validated CF7 shortcode output. ?>
								</div>
							<?php endif; ?>
						</div>
					</div>
				<?php endif; ?>

				<?php if ( $yachtly_has_sidebar ) : ?>
					<div class="col-xl-4 col-lg-5">
						<aside class="sidebar" aria-label="<?php esc_attr_e( 'Yacht booking and related fleet', 'yachtly' ); ?>">
							<?php if ( $yachtly_has_booking ) : ?>
								<div class="sidebar__post mb-30">
									<?php if ( '' !== $yachtly_details['booking_heading'] ) : ?>
										<h2 class="sidebar__title"><?php echo esc_html( $yachtly_details['booking_heading'] ); ?></h2>
									<?php endif; ?>
									<div class="reservation-form">
										<?php echo do_shortcode( $yachtly_details['booking_shortcode'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Validated CF7 shortcode output. ?>
									</div>
								</div>
							<?php endif; ?>

							<?php if ( $yachtly_has_related ) : ?>
								<div class="sidebar__single sidebar__post">
									<h2 class="sidebar__title">
										<?php
										echo esc_html(
											'' !== $yachtly_details['compare_heading']
												? $yachtly_details['compare_heading']
												: __( 'Compare Yachts', 'yachtly' )
										);
										?>
									</h2>
									<ul class="sidebar__post-list list-unstyled">
										<?php foreach ( $yachtly_related as $yachtly_item ) : ?>
											<?php
											$yachtly_item_sub = '' !== $yachtly_item['price']
												? $yachtly_item['price']
												: trim( implode( ' · ', array_filter( array( $yachtly_item['length'], $yachtly_item['guests'] ) ) ) );
											?>
											<li>
												<?php if ( ! empty( $yachtly_item['image_id'] ) ) : ?>
													<div class="sidebar__post-image">
														<?php
														echo wp_get_attachment_image(
															$yachtly_item['image_id'],
															'thumbnail',
															false,
															array(
																'alt' => '',
															)
														);
														?>
													</div>
												<?php endif; ?>
												<div class="sidebar__post-content">
													<h3>
														<a href="<?php echo esc_url( $yachtly_item['url'] ); ?>">
															<span class="sidebar__post-content-meta">
																<i class="fa-solid fa-anchor" aria-hidden="true"></i>
																<?php echo esc_html( $yachtly_item['title'] ); ?>
															</span>
															<?php if ( '' !== $yachtly_item_sub ) : ?>
																<span class="yachtly-compare-price"><?php echo esc_html( $yachtly_item_sub ); ?></span>
															<?php endif; ?>
														</a>
													</h3>
												</div>
											</li>
										<?php endforeach; ?>
									</ul>
								</div>
							<?php endif; ?>
						</aside>
					</div>
				<?php endif; ?>
			</div>
		</div>
	</section>
<?php endif; ?>
