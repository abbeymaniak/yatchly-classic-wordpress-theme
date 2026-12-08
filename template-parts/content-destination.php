<?php
/**
 * Destinations page template body converted from frontend/page-destination.html.
 *
 * @package Yachtly
 */

use Yachtly\Pages\Destination;

defined( 'ABSPATH' ) || exit;

$yachtly_dest_page = Destination::get_instance();
$yachtly_page_id   = get_queried_object_id();
$yachtly_protected = $yachtly_page_id ? post_password_required( $yachtly_page_id ) : false;
$yachtly_contents  = $yachtly_protected ? array() : $yachtly_dest_page->get_contents( $yachtly_page_id );

$yachtly_page_title   = $yachtly_page_id ? html_entity_decode( wp_strip_all_tags( get_the_title( $yachtly_page_id ) ), ENT_QUOTES, 'UTF-8' ) : '';
$yachtly_banner_title = ( ! $yachtly_protected && ! empty( $yachtly_contents['banner_title'] ) )
	? $yachtly_contents['banner_title']
	: ( '' !== $yachtly_page_title ? $yachtly_page_title : __( 'Destination', 'yachtly' ) );

$yachtly_banner_crumb = ( ! $yachtly_protected && ! empty( $yachtly_contents['banner_breadcrumb'] ) )
	? $yachtly_contents['banner_breadcrumb']
	: $yachtly_banner_title;

get_template_part(
	YACHTLY_PARTIALS . '/_page-banner',
	null,
	array(
		'title'            => $yachtly_banner_title,
		'breadcrumb_label' => $yachtly_banner_crumb,
		'image_id'         => $yachtly_protected ? 0 : (int) $yachtly_contents['banner_image'],
	)
);

if ( $yachtly_protected ) :
	?>
	<section class="destination-section m-0 fix" aria-label="<?php esc_attr_e( 'Protected content', 'yachtly' ); ?>">
		<div class="bg-white destination-area section-padding">
			<div class="auto-container">
				<div class="yachtly-prose">
					<?php echo get_the_password_form( $yachtly_page_id ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Core WordPress password form HTML. ?>
				</div>
			</div>
		</div>
	</section>
	<?php
	return;
endif;

$yachtly_destinations = $yachtly_dest_page->get_destinations( $yachtly_contents['max_items'] );
$yachtly_has_items    = ! empty( $yachtly_destinations );
$yachtly_has_heading  = '' !== $yachtly_contents['title_accent'] || '' !== $yachtly_contents['title_rest'];
$yachtly_has_intro    = '' !== $yachtly_contents['subtitle'] || $yachtly_has_heading;
$yachtly_has_empty    = '' !== $yachtly_contents['empty_text'];

if ( $yachtly_has_items || $yachtly_has_empty ) :
	$yachtly_map_line = yachtly_asset_url( 'assets/images/icons/map-line-1-1.png' );
	?>
	<section
		class="destination-section m-0 fix"
		<?php echo $yachtly_has_heading ? 'aria-labelledby="yachtly-destinations-heading"' : 'aria-label="' . esc_attr__( 'Coastal destinations', 'yachtly' ) . '"'; ?>
	>
		<div class="bg-white destination-area section-padding">
			<div class="auto-container">
				<div class="outer-box tabs-box">
					<?php if ( $yachtly_has_intro || $yachtly_has_items ) : ?>
						<div class="row align-items-center mb-40">
							<?php if ( $yachtly_has_intro ) : ?>
								<div class="content-column <?php echo esc_attr( $yachtly_has_items ? 'col-xl-6 col-lg-5' : 'col-12 text-center' ); ?>">
									<div class="inner-column">
										<div class="sec-title mb-0">
											<?php if ( '' !== $yachtly_contents['subtitle'] ) : ?>
												<span class="sub-title"><?php echo esc_html( $yachtly_contents['subtitle'] ); ?></span>
											<?php endif; ?>
											<?php if ( $yachtly_has_heading ) : ?>
												<h2 id="yachtly-destinations-heading" class="title split-title">
													<?php if ( '' !== $yachtly_contents['title_accent'] ) : ?>
														<span><?php echo esc_html( $yachtly_contents['title_accent'] ); ?></span>
													<?php endif; ?>
													<?php echo esc_html( $yachtly_contents['title_rest'] ); ?>
												</h2>
											<?php endif; ?>
										</div>
									</div>
								</div>
							<?php endif; ?>

							<?php if ( $yachtly_has_items ) : ?>
								<div class="content-column <?php echo esc_attr( $yachtly_has_intro ? 'col-xl-6 col-lg-7' : 'col-12' ); ?>">
									<div class="inner-column">
										<div class="default-tabs">
											<div class="tab-buttons clearfix" role="tablist" aria-label="<?php esc_attr_e( 'Coastal destinations', 'yachtly' ); ?>">
												<?php foreach ( $yachtly_destinations as $yachtly_dest_index => $yachtly_destination ) : ?>
													<?php $yachtly_is_first = 0 === $yachtly_dest_index; ?>
													<button
														type="button"
														id="yachtly-dest-page-tab-<?php echo esc_attr( (string) $yachtly_destination['id'] ); ?>"
														class="tab-btn<?php echo $yachtly_is_first ? ' active-btn' : ''; ?>"
														role="tab"
														aria-selected="<?php echo $yachtly_is_first ? 'true' : 'false'; ?>"
														aria-controls="yachtly-dest-page-panel-<?php echo esc_attr( (string) $yachtly_destination['id'] ); ?>"
														tabindex="<?php echo $yachtly_is_first ? '0' : '-1'; ?>"
													>
														<span class="title"><?php echo esc_html( $yachtly_destination['title'] ); ?></span>
													</button>
												<?php endforeach; ?>
											</div>
										</div>
									</div>
								</div>
							<?php endif; ?>
						</div>
					<?php endif; ?>

					<?php if ( $yachtly_has_items ) : ?>
						<div class="tabs-content">
							<div class="icon-wheel-compass-3" aria-hidden="true"></div>
							<?php foreach ( $yachtly_destinations as $yachtly_dest_index => $yachtly_destination ) : ?>
								<?php
								$yachtly_is_first = 0 === $yachtly_dest_index;
								$yachtly_map_id   = (int) $yachtly_destination['map_bg_id'];
								$yachtly_map_url  = $yachtly_map_id > 0
									? (string) wp_get_attachment_image_url( $yachtly_map_id, 'yachtly-hero' )
									: '';
								$yachtly_prim_id  = (int) $yachtly_destination['primary_image_id'];
								$yachtly_sec_id   = (int) $yachtly_destination['secondary_image_id'];
								$yachtly_region   = (string) $yachtly_destination['region'];
								?>
								<div
									id="yachtly-dest-page-panel-<?php echo esc_attr( (string) $yachtly_destination['id'] ); ?>"
									class="tab<?php echo $yachtly_is_first ? ' active-tab' : ''; ?>"
									role="tabpanel"
									aria-labelledby="yachtly-dest-page-tab-<?php echo esc_attr( (string) $yachtly_destination['id'] ); ?>"
									<?php echo $yachtly_is_first ? 'tabindex="0"' : 'hidden'; ?>
								>
									<div class="tab-block">
										<?php if ( '' !== $yachtly_map_url ) : ?>
											<div class="bg-image" style="background-image: url('<?php echo esc_url( $yachtly_map_url ); ?>');" aria-hidden="true"></div>
										<?php endif; ?>
										<div class="bg-image-2" style="background-image: url('<?php echo esc_url( $yachtly_map_line ); ?>');" aria-hidden="true"></div>

										<?php if ( $yachtly_prim_id > 0 ) : ?>
											<div class="image-box">
												<figure class="image overlay-anim">
													<?php echo wp_get_attachment_image( $yachtly_prim_id, 'yachtly-thumbnail', false, array( 'alt' => '' ) ); ?>
												</figure>
												<span><?php echo esc_html( $yachtly_destination['title'] ); ?></span>
											</div>
										<?php endif; ?>

										<div class="name-box">
											<div class="name"><?php echo esc_html( $yachtly_destination['title'] ); ?></div>
										</div>

										<?php if ( $yachtly_sec_id > 0 || '' !== $yachtly_region ) : ?>
											<div class="image-box pull-down">
												<?php if ( $yachtly_sec_id > 0 ) : ?>
													<figure class="image overlay-anim">
														<?php echo wp_get_attachment_image( $yachtly_sec_id, 'yachtly-thumbnail', false, array( 'alt' => '' ) ); ?>
													</figure>
												<?php endif; ?>
												<?php if ( '' !== $yachtly_region ) : ?>
													<span><?php echo esc_html( $yachtly_region ); ?></span>
												<?php endif; ?>
											</div>
										<?php endif; ?>
									</div>
								</div>
							<?php endforeach; ?>
						</div>
					<?php elseif ( $yachtly_has_empty ) : ?>
						<p class="text-center yachtly-empty-state">
							<?php echo esc_html( $yachtly_contents['empty_text'] ); ?>
						</p>
					<?php endif; ?>
				</div>
			</div>
		</div>
	</section>
<?php endif; ?>
