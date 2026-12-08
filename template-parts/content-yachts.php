<?php
/**
 * Yachts listing page template body converted from frontend/page-yacht-sell.html.
 *
 * @package Yachtly
 */

use Yachtly\Pages\Yachts;
use Yachtly\PostTypes\Yacht;

defined( 'ABSPATH' ) || exit;

$yachtly_page_service = Yachts::get_instance();
$yachtly_page_id      = get_queried_object_id();
$yachtly_protected    = $yachtly_page_id ? post_password_required( $yachtly_page_id ) : false;
$yachtly_contents     = $yachtly_protected ? array() : $yachtly_page_service->get_contents( $yachtly_page_id );

$yachtly_page_title   = $yachtly_page_id ? html_entity_decode( wp_strip_all_tags( get_the_title( $yachtly_page_id ) ), ENT_QUOTES, 'UTF-8' ) : '';
$yachtly_banner_title = ( ! $yachtly_protected && ! empty( $yachtly_contents['banner_title'] ) )
	? $yachtly_contents['banner_title']
	: $yachtly_page_title;

$yachtly_banner_crumb = ( ! $yachtly_protected && ! empty( $yachtly_contents['banner_breadcrumb'] ) )
	? $yachtly_contents['banner_breadcrumb']
	: $yachtly_banner_title;

if ( '' !== $yachtly_banner_title ) {
	get_template_part(
		YACHTLY_PARTIALS . '/_page-banner',
		null,
		array(
			'title'            => $yachtly_banner_title,
			'breadcrumb_label' => $yachtly_banner_crumb,
			'image_id'         => $yachtly_protected ? 0 : (int) $yachtly_contents['banner_image'],
		)
	);
}

if ( $yachtly_protected ) :
	?>
	<section class="yacht-section-2 yachtly-fleet-page fix section-padding" aria-label="<?php esc_attr_e( 'Protected content', 'yachtly' ); ?>">
		<div class="container">
			<div class="yachtly-prose">
				<?php echo get_the_password_form( $yachtly_page_id ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Core WordPress password form HTML. ?>
			</div>
		</div>
	</section>
	<?php
	return;
endif;

$yachtly_fleet_page = yachtly_query_param( 'fleet_page', 'absint', 0 );
$yachtly_paged      = max(
	1,
	$yachtly_fleet_page,
	(int) get_query_var( 'paged' ),
	(int) get_query_var( 'page' )
);

$yachtly_fleet = Yacht::get_instance()->get_paginated_yachts( $yachtly_paged, $yachtly_contents['per_page'] );

$yachtly_has_section_heading = '' !== $yachtly_contents['title_accent'] || '' !== $yachtly_contents['title_rest'];
$yachtly_has_intro           = '' !== $yachtly_contents['section_subtitle'] || $yachtly_has_section_heading;
$yachtly_has_items           = ! empty( $yachtly_fleet['items'] );
$yachtly_is_out_of_range     = ! $yachtly_has_items && $yachtly_paged > 1;

if ( $yachtly_has_items || $yachtly_is_out_of_range || $yachtly_has_intro || '' !== $yachtly_contents['empty_text'] ) :
	$yachtly_card_heading_tag = $yachtly_has_section_heading ? 'h3' : 'h2';
	$yachtly_icon_beds        = yachtly_asset_url( 'assets/images/icons/service-icon1-1.png' );
	$yachtly_icon_guests      = yachtly_asset_url( 'assets/images/icons/service-icon1-2.png' );
	$yachtly_icon_length      = yachtly_asset_url( 'assets/images/icons/service-icon1-3.png' );
	?>
	<section
		class="service-section fix m-0 section-padding"
		<?php echo $yachtly_has_section_heading ? 'aria-labelledby="yachtly-fleet-list-heading"' : 'aria-label="' . esc_attr__( 'Yacht fleet', 'yachtly' ) . '"'; ?>
	>
		<div class="container">
			<?php if ( $yachtly_has_intro ) : ?>
				<div class="sec-title text-center mb-5">
					<?php if ( '' !== $yachtly_contents['section_subtitle'] ) : ?>
						<span class="sub-title"><?php echo esc_html( $yachtly_contents['section_subtitle'] ); ?></span>
					<?php endif; ?>
					<?php if ( $yachtly_has_section_heading ) : ?>
						<h2 id="yachtly-fleet-list-heading" class="title">
							<?php if ( '' !== $yachtly_contents['title_accent'] ) : ?>
								<span><?php echo esc_html( $yachtly_contents['title_accent'] ); ?></span>
							<?php endif; ?>
							<?php echo esc_html( $yachtly_contents['title_rest'] ); ?>
						</h2>
					<?php endif; ?>
				</div>
			<?php endif; ?>

			<?php if ( $yachtly_has_items ) : ?>
				<div class="row g-4">
					<?php foreach ( $yachtly_fleet['items'] as $yachtly_yacht ) : ?>
						<div class="col-xl-4 col-md-6">
							<article class="service-block-one mt-0 h-100">
								<div class="inner-block mt-0 h-100 d-flex flex-column">
									<?php if ( ! empty( $yachtly_yacht['image_id'] ) ) : ?>
										<div class="image-block">
											<a href="<?php echo esc_url( $yachtly_yacht['url'] ); ?>" tabindex="-1" aria-hidden="true">
												<?php
												echo wp_get_attachment_image(
													$yachtly_yacht['image_id'],
													'yachtly-card',
													false,
													array(
														'alt' => '',
													)
												);
												?>
											</a>
										</div>
									<?php endif; ?>

									<div class="content-block flex-grow-1 d-flex flex-column">
										<div class="content flex-grow-1">
											<<?php echo tag_escape( $yachtly_card_heading_tag ); ?> class="h4 title">
												<a href="<?php echo esc_url( $yachtly_yacht['url'] ); ?>">
													<?php echo esc_html( $yachtly_yacht['title'] ); ?>
												</a>
											</<?php echo tag_escape( $yachtly_card_heading_tag ); ?>>

											<?php if ( '' !== $yachtly_yacht['price'] ) : ?>
												<p class="yachtly-card-price mb-2">
													<?php echo esc_html( $yachtly_yacht['price'] ); ?>
												</p>
											<?php endif; ?>

											<?php if ( '' !== $yachtly_yacht['excerpt'] ) : ?>
												<div class="text">
													<?php echo esc_html( $yachtly_yacht['excerpt'] ); ?>
												</div>
											<?php endif; ?>

											<?php if ( '' !== $yachtly_yacht['beds'] || '' !== $yachtly_yacht['guests'] || '' !== $yachtly_yacht['length'] ) : ?>
												<div class="icon-list-items">
													<?php if ( '' !== $yachtly_yacht['beds'] ) : ?>
														<div class="icon-items">
															<div class="icon">
																<img src="<?php echo esc_url( $yachtly_icon_beds ); ?>" alt="" aria-hidden="true" width="24" height="24">
															</div>
															<span><?php echo esc_html( $yachtly_yacht['beds'] ); ?></span>
														</div>
													<?php endif; ?>

													<?php if ( '' !== $yachtly_yacht['guests'] ) : ?>
														<div class="icon-items">
															<div class="icon">
																<img src="<?php echo esc_url( $yachtly_icon_guests ); ?>" alt="" aria-hidden="true" width="24" height="24">
															</div>
															<span><?php echo esc_html( $yachtly_yacht['guests'] ); ?></span>
														</div>
													<?php endif; ?>

													<?php if ( '' !== $yachtly_yacht['length'] ) : ?>
														<div class="icon-items">
															<div class="icon">
																<img src="<?php echo esc_url( $yachtly_icon_length ); ?>" alt="" aria-hidden="true" width="24" height="24">
															</div>
															<span><?php echo esc_html( $yachtly_yacht['length'] ); ?></span>
														</div>
													<?php endif; ?>
												</div>
											<?php endif; ?>
										</div>

										<a href="<?php echo esc_url( $yachtly_yacht['url'] ); ?>" class="link-btns">
											<?php esc_html_e( 'Learn More', 'yachtly' ); ?>
											<span class="screen-reader-text">
												<?php
												/* translators: %s: yacht name. */
												echo esc_html( sprintf( __( 'about %s', 'yachtly' ), $yachtly_yacht['title'] ) );
												?>
											</span>
											<i class="fa-regular fa-arrow-right" aria-hidden="true"></i>
										</a>
									</div>
								</div>
							</article>
						</div>
					<?php endforeach; ?>
				</div>

				<?php if ( $yachtly_fleet['max_num_pages'] > 1 ) : ?>
					<?php
					$yachtly_page_base_url    = $yachtly_page_id ? (string) get_permalink( $yachtly_page_id ) : home_url( '/' );
					$yachtly_pagination_links = paginate_links(
						array(
							'base'      => esc_url_raw( add_query_arg( 'fleet_page', '%#%', $yachtly_page_base_url ) ),
							'format'    => '',
							'current'   => $yachtly_fleet['current_page'],
							'total'     => $yachtly_fleet['max_num_pages'],
							'prev_text' => esc_html__( 'Previous', 'yachtly' ),
							'next_text' => esc_html__( 'Next', 'yachtly' ),
						)
					);
					?>
					<?php if ( $yachtly_pagination_links ) : ?>
						<nav class="navigation pagination yachtly-pagination" aria-label="<?php esc_attr_e( 'Yachts pagination', 'yachtly' ); ?>">
							<div class="nav-links justify-content-center">
								<?php echo wp_kses_post( $yachtly_pagination_links ); ?>
							</div>
						</nav>
					<?php endif; ?>
				<?php endif; ?>
			<?php elseif ( $yachtly_is_out_of_range ) : ?>
				<div class="text-center yachtly-empty-state">
					<p class="mb-3"><?php esc_html_e( 'No yachts were found on this page.', 'yachtly' ); ?></p>
					<a href="<?php echo esc_url( $yachtly_page_id ? get_permalink( $yachtly_page_id ) : home_url( '/' ) ); ?>" class="btn-style-one">
						<span class="btn-title"><?php esc_html_e( 'Back to first page', 'yachtly' ); ?></span>
					</a>
				</div>
			<?php elseif ( '' !== $yachtly_contents['empty_text'] ) : ?>
				<p class="text-center yachtly-empty-state">
					<?php echo esc_html( $yachtly_contents['empty_text'] ); ?>
				</p>
			<?php endif; ?>
		</div>
	</section>
<?php endif; ?>
