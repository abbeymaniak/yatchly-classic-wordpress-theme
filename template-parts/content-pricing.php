<?php
/**
 * Pricing page template body converted from frontend/page-pricing.html.
 *
 * @package Yachtly
 */

use Yachtly\Pages\Pricing;

defined( 'ABSPATH' ) || exit;

$yachtly_pricing_page = Pricing::get_instance();
$yachtly_page_id      = get_queried_object_id();
$yachtly_protected    = $yachtly_page_id ? post_password_required( $yachtly_page_id ) : false;
$yachtly_contents     = $yachtly_protected ? array() : $yachtly_pricing_page->get_contents( $yachtly_page_id );

$yachtly_page_title   = $yachtly_page_id ? html_entity_decode( wp_strip_all_tags( get_the_title( $yachtly_page_id ) ), ENT_QUOTES, 'UTF-8' ) : '';
$yachtly_banner_title = ( ! $yachtly_protected && ! empty( $yachtly_contents['banner_title'] ) )
	? $yachtly_contents['banner_title']
	: ( '' !== $yachtly_page_title ? $yachtly_page_title : __( 'Pricing', 'yachtly' ) );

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
	<section class="pricing-section fix section-padding" aria-label="<?php esc_attr_e( 'Protected content', 'yachtly' ); ?>">
		<div class="container">
			<div class="yachtly-prose">
				<?php echo get_the_password_form( $yachtly_page_id ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Core WordPress password form HTML. ?>
			</div>
		</div>
	</section>
	<?php
	return;
endif;

$yachtly_plans          = $yachtly_contents['plans'];
$yachtly_guarantees     = $yachtly_contents['guarantees'];
$yachtly_has_plans      = ! empty( $yachtly_plans );
$yachtly_has_guarantees = ! empty( $yachtly_guarantees );
$yachtly_has_empty      = '' !== $yachtly_contents['empty_text'];
$yachtly_has_heading    = '' !== $yachtly_contents['title_accent'] || '' !== $yachtly_contents['title_rest'];
$yachtly_has_intro      = '' !== $yachtly_contents['subtitle'] || $yachtly_has_heading;

if ( $yachtly_has_plans || $yachtly_has_guarantees || $yachtly_has_empty ) :
	$yachtly_plan_heading_tag = $yachtly_has_heading ? 'h3' : 'h2';
	?>
	<section
		class="pricing-section yachtly-pricing-page fix section-padding"
		<?php echo $yachtly_has_heading ? 'aria-labelledby="yachtly-pricing-heading"' : 'aria-label="' . esc_attr__( 'Pricing plans', 'yachtly' ) . '"'; ?>
	>
		<div class="container">
			<?php if ( $yachtly_has_intro ) : ?>
				<div class="sec-title text-center mb-60">
					<?php if ( '' !== $yachtly_contents['subtitle'] ) : ?>
						<span class="sub-title"><?php echo esc_html( $yachtly_contents['subtitle'] ); ?></span>
					<?php endif; ?>
					<?php if ( $yachtly_has_heading ) : ?>
						<h2 id="yachtly-pricing-heading" class="title split-title">
							<?php if ( '' !== $yachtly_contents['title_accent'] ) : ?>
								<span><?php echo esc_html( $yachtly_contents['title_accent'] ); ?></span>
							<?php endif; ?>
							<?php echo esc_html( $yachtly_contents['title_rest'] ); ?>
						</h2>
					<?php endif; ?>
				</div>
			<?php endif; ?>

			<?php if ( $yachtly_has_plans ) : ?>
				<div class="row g-4">
					<?php foreach ( $yachtly_plans as $yachtly_plan ) : ?>
						<?php
						$yachtly_btn_url   = ! empty( $yachtly_plan['button']['url'] ) ? $yachtly_plan['button']['url'] : '';
						$yachtly_btn_title = isset( $yachtly_plan['button']['title'] ) ? $yachtly_plan['button']['title'] : '';
						$yachtly_has_btn   = '' !== $yachtly_btn_url && '' !== $yachtly_btn_title;
						$yachtly_btn_blank = isset( $yachtly_plan['button']['target'] ) && '_blank' === $yachtly_plan['button']['target'];

						$yachtly_badge_pos = '' !== $yachtly_plan['badge']
							? ( function_exists( 'mb_stripos' )
								? mb_stripos( $yachtly_btn_title, $yachtly_plan['badge'], 0, 'UTF-8' )
								: stripos( $yachtly_btn_title, $yachtly_plan['badge'] ) )
							: 0;

						$yachtly_needs_badge_context = $yachtly_has_btn && '' !== $yachtly_plan['badge'] && false === $yachtly_badge_pos;
						?>
						<div class="col-xl-4 col-lg-6 col-md-6">
							<article class="pricing-block-one<?php echo $yachtly_plan['featured'] ? ' active' : ''; ?>">
								<div class="inner-box mt-0">
									<div class="card-content">
										<div class="price-header">
											<div class="price-header-top">
												<div class="price-title-group">
													<?php if ( '' !== $yachtly_plan['category'] ) : ?>
														<div class="text"><?php echo esc_html( $yachtly_plan['category'] ); ?></div>
													<?php endif; ?>
													<?php if ( '' !== $yachtly_plan['badge'] ) : ?>
														<<?php echo tag_escape( $yachtly_plan_heading_tag ); ?> class="h5 plan-badge">
															<?php echo esc_html( $yachtly_plan['badge'] ); ?>
														</<?php echo tag_escape( $yachtly_plan_heading_tag ); ?>>
													<?php endif; ?>
												</div>
												<?php if ( '' !== $yachtly_plan['savings'] ) : ?>
													<div class="save-text"><?php echo esc_html( $yachtly_plan['savings'] ); ?></div>
												<?php endif; ?>
											</div>

											<?php if ( '' !== $yachtly_plan['price'] ) : ?>
												<div class="price"><span><?php echo esc_html( $yachtly_plan['price'] ); ?></span></div>
											<?php endif; ?>
											<?php if ( '' !== $yachtly_plan['caption'] ) : ?>
												<div class="text-2"><?php echo esc_html( $yachtly_plan['caption'] ); ?></div>
											<?php endif; ?>
										</div>

										<?php if ( ! empty( $yachtly_plan['features'] ) || $yachtly_has_btn ) : ?>
											<div class="pricing-list-wrap">
												<?php if ( ! empty( $yachtly_plan['features'] ) ) : ?>
													<ul class="pricing-list">
														<?php foreach ( $yachtly_plan['features'] as $yachtly_feature_line ) : ?>
															<li>
																<i class="fa-solid fa-circle-check" aria-hidden="true"></i>
																<span><?php echo esc_html( $yachtly_feature_line ); ?></span>
															</li>
														<?php endforeach; ?>
													</ul>
												<?php endif; ?>

												<?php if ( $yachtly_has_btn ) : ?>
													<div class="pricing-button">
														<a
															href="<?php echo esc_url( $yachtly_btn_url ); ?>"
															class="btn-style-one w-100"
															<?php echo $yachtly_btn_blank ? ' target="_blank" rel="noopener noreferrer"' : ''; ?>
														>
															<?php echo esc_html( $yachtly_btn_title ); ?>
															<?php if ( $yachtly_needs_badge_context ) : ?>
																<span class="screen-reader-text"> — <?php echo esc_html( $yachtly_plan['badge'] ); ?></span>
															<?php endif; ?>
															<?php if ( $yachtly_btn_blank ) : ?>
																<span class="screen-reader-text"> <?php esc_html_e( '(opens in a new tab)', 'yachtly' ); ?></span>
															<?php endif; ?>
														</a>
													</div>
												<?php endif; ?>
											</div>
										<?php endif; ?>
									</div>
								</div>
							</article>
						</div>
					<?php endforeach; ?>
				</div>
			<?php elseif ( $yachtly_has_empty ) : ?>
				<p class="text-center yachtly-empty-state">
					<?php echo esc_html( $yachtly_contents['empty_text'] ); ?>
				</p>
			<?php endif; ?>

			<?php if ( $yachtly_has_guarantees ) : ?>
				<ul class="pricing-check-list">
					<?php foreach ( $yachtly_guarantees as $yachtly_guarantee ) : ?>
						<li>
							<i class="fa-solid fa-circle-check" aria-hidden="true"></i>
							<span><?php echo esc_html( $yachtly_guarantee ); ?></span>
						</li>
					<?php endforeach; ?>
				</ul>
			<?php endif; ?>
		</div>
	</section>
<?php endif; ?>
