<?php
/**
 * Our Crew listing page template body converted from frontend/page-team.html.
 *
 * @package Yachtly
 */

use Yachtly\Pages\Crew;
use Yachtly\PostTypes\Crew as CrewPostType;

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
	<section class="team-section yachtly-crew-page section-padding fix">
		<div class="container">
			<div class="yachtly-prose">
				<?php echo get_the_password_form( $yachtly_page_id ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Core WordPress password form HTML. ?>
			</div>
		</div>
	</section>
	<?php
	return;
}

$yachtly_page_service = Crew::get_instance();
$yachtly_contents     = $yachtly_page_service->get_contents( $yachtly_page_id );
$yachtly_social_meta  = $yachtly_page_service->get_social_meta();

$yachtly_crew_page = yachtly_query_param( 'crew_page', 'absint', 0 );
$yachtly_paged     = max(
	1,
	$yachtly_crew_page,
	(int) get_query_var( 'paged' ),
	(int) get_query_var( 'page' )
);

$yachtly_crew = CrewPostType::get_instance()->get_paginated_crew( $yachtly_paged, $yachtly_contents['per_page'] );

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

$yachtly_has_section_heading = '' !== $yachtly_contents['title_accent'] || '' !== $yachtly_contents['title_rest'];
$yachtly_has_intro           = '' !== $yachtly_contents['section_subtitle'] || $yachtly_has_section_heading;
$yachtly_has_items           = ! empty( $yachtly_crew['items'] );
$yachtly_is_out_of_range     = ! $yachtly_has_items && $yachtly_paged > 1;

if ( $yachtly_has_items || $yachtly_is_out_of_range || $yachtly_has_intro || '' !== $yachtly_contents['empty_text'] ) :
	$yachtly_card_heading_tag = $yachtly_has_section_heading ? 'h3' : 'h2';
	?>
	<section
		class="team-section yachtly-crew-page section-padding fix"
		<?php echo $yachtly_has_section_heading ? 'aria-labelledby="yachtly-crew-list-heading"' : 'aria-label="' . esc_attr__( 'Our crew', 'yachtly' ) . '"'; ?>
	>
		<div class="container">
			<?php if ( $yachtly_has_intro ) : ?>
				<div class="sec-title text-center mb-5">
					<?php if ( '' !== $yachtly_contents['section_subtitle'] ) : ?>
						<span class="sub-title"><?php echo esc_html( $yachtly_contents['section_subtitle'] ); ?></span>
					<?php endif; ?>
					<?php if ( $yachtly_has_section_heading ) : ?>
						<h2 id="yachtly-crew-list-heading" class="title">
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
					<?php foreach ( $yachtly_crew['items'] as $yachtly_member ) : ?>
						<div class="col-xl-3 col-lg-4 col-md-6 col-sm-6">
							<article class="team-block-one h-100">
								<div class="inner-block mt-0 h-100 d-flex flex-column">
									<?php $yachtly_member_links = array_filter( $yachtly_member['socials'] ); ?>
									<?php if ( ! empty( $yachtly_member['image_id'] ) ) : ?>
										<div class="image-box">
											<a href="<?php echo esc_url( $yachtly_member['url'] ); ?>" tabindex="-1" aria-hidden="true">
												<?php
												echo wp_get_attachment_image(
													$yachtly_member['image_id'],
													'yachtly-portrait',
													false,
													array(
														'alt' => '',
													)
												);
												?>
											</a>
											<?php if ( ! empty( $yachtly_member_links ) ) : ?>
												<div class="social-icon">
													<?php foreach ( $yachtly_member_links as $yachtly_social_key => $yachtly_social_url ) : ?>
														<?php if ( isset( $yachtly_social_meta[ $yachtly_social_key ] ) ) : ?>
															<a href="<?php echo esc_url( $yachtly_social_url ); ?>" target="_blank" rel="noopener noreferrer">
																<i class="<?php echo esc_attr( $yachtly_social_meta[ $yachtly_social_key ]['icon'] ); ?>" aria-hidden="true"></i>
																<span class="screen-reader-text">
																	<?php
																	printf(
																		/* translators: 1: crew member name, 2: social network name. */
																		esc_html__( '%1$s on %2$s (opens in a new tab)', 'yachtly' ),
																		esc_html( $yachtly_member['name'] ),
																		esc_html( $yachtly_social_meta[ $yachtly_social_key ]['label'] )
																	);
																	?>
																</span>
															</a>
														<?php endif; ?>
													<?php endforeach; ?>
												</div>
											<?php endif; ?>
										</div>
									<?php endif; ?>

									<div class="content-box flex-grow-1">
										<<?php echo tag_escape( $yachtly_card_heading_tag ); ?> class="h5 title">
											<a href="<?php echo esc_url( $yachtly_member['url'] ); ?>">
												<?php echo esc_html( $yachtly_member['name'] ); ?>
											</a>
										</<?php echo tag_escape( $yachtly_card_heading_tag ); ?>>
										<?php if ( '' !== $yachtly_member['role'] ) : ?>
											<div class="text"><?php echo esc_html( $yachtly_member['role'] ); ?></div>
										<?php endif; ?>
										<?php if ( empty( $yachtly_member['image_id'] ) && ! empty( $yachtly_member_links ) ) : ?>
											<div class="social-icon social-icon--inline">
												<?php foreach ( $yachtly_member_links as $yachtly_social_key => $yachtly_social_url ) : ?>
													<?php if ( isset( $yachtly_social_meta[ $yachtly_social_key ] ) ) : ?>
														<a href="<?php echo esc_url( $yachtly_social_url ); ?>" target="_blank" rel="noopener noreferrer">
															<i class="<?php echo esc_attr( $yachtly_social_meta[ $yachtly_social_key ]['icon'] ); ?>" aria-hidden="true"></i>
															<span class="screen-reader-text">
																<?php
																printf(
																	/* translators: 1: crew member name, 2: social network name. */
																	esc_html__( '%1$s on %2$s (opens in a new tab)', 'yachtly' ),
																	esc_html( $yachtly_member['name'] ),
																	esc_html( $yachtly_social_meta[ $yachtly_social_key ]['label'] )
																);
																?>
															</span>
														</a>
													<?php endif; ?>
												<?php endforeach; ?>
											</div>
										<?php endif; ?>
									</div>

									<div class="arrow-shape" aria-hidden="true">
										<svg width="25" height="25" viewBox="0 0 25 25" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true" focusable="false">
											<path d="M25 25H0L25 0V25Z" fill="#F3F6FD"/>
										</svg>
									</div>
								</div>
							</article>
						</div>
					<?php endforeach; ?>
				</div>

				<?php if ( $yachtly_crew['max_num_pages'] > 1 ) : ?>
					<?php
					$yachtly_page_base_url    = $yachtly_page_id ? (string) get_permalink( $yachtly_page_id ) : home_url( '/' );
					$yachtly_pagination_links = paginate_links(
						array(
							'base'      => esc_url_raw( add_query_arg( 'crew_page', '%#%', $yachtly_page_base_url ) ),
							'format'    => '',
							'current'   => $yachtly_crew['current_page'],
							'total'     => $yachtly_crew['max_num_pages'],
							'prev_text' => esc_html__( 'Previous', 'yachtly' ),
							'next_text' => esc_html__( 'Next', 'yachtly' ),
						)
					);
					?>
					<?php if ( $yachtly_pagination_links ) : ?>
						<nav class="navigation pagination yachtly-pagination" aria-label="<?php esc_attr_e( 'Crew pagination', 'yachtly' ); ?>">
							<div class="nav-links justify-content-center">
								<?php echo wp_kses_post( $yachtly_pagination_links ); ?>
							</div>
						</nav>
					<?php endif; ?>
				<?php endif; ?>
			<?php elseif ( $yachtly_is_out_of_range ) : ?>
				<div class="text-center yachtly-empty-state">
					<p class="mb-3"><?php esc_html_e( 'No crew members were found on this page.', 'yachtly' ); ?></p>
					<a href="<?php echo esc_url( $yachtly_page_id ? get_permalink( $yachtly_page_id ) : home_url( '/' ) ); ?>" class="btn-style-one">
						<span class="btn-title"><?php esc_html_e( 'Back to first page', 'yachtly' ); ?></span>
					</a>
				</div>
			<?php elseif ( '' !== $yachtly_contents['empty_text'] ) : ?>
				<p class="text-center yachtly-empty-state mb-0">
					<?php echo esc_html( $yachtly_contents['empty_text'] ); ?>
				</p>
			<?php endif; ?>
		</div>
	</section>
<?php endif; ?>
