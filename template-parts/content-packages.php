<?php
/**
 * Packages page template body converted from frontend/page-packages.html.
 *
 * @package Yachtly
 */

use Yachtly\Pages\Packages;

defined( 'ABSPATH' ) || exit;

$yachtly_packages_page = Packages::get_instance();
$yachtly_page_id       = get_queried_object_id();
$yachtly_protected     = $yachtly_page_id ? post_password_required( $yachtly_page_id ) : false;
$yachtly_contents      = $yachtly_protected ? array() : $yachtly_packages_page->get_contents( $yachtly_page_id );

$yachtly_page_title   = $yachtly_page_id ? html_entity_decode( wp_strip_all_tags( get_the_title( $yachtly_page_id ) ), ENT_QUOTES, 'UTF-8' ) : '';
$yachtly_banner_title = ( ! $yachtly_protected && ! empty( $yachtly_contents['banner_title'] ) )
	? $yachtly_contents['banner_title']
	: ( '' !== $yachtly_page_title ? $yachtly_page_title : __( 'Packages', 'yachtly' ) );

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
	<section class="package-section fix section-padding" aria-label="<?php esc_attr_e( 'Protected content', 'yachtly' ); ?>">
		<div class="container">
			<div class="yachtly-prose">
				<?php echo get_the_password_form( $yachtly_page_id ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Core WordPress password form HTML. ?>
			</div>
		</div>
	</section>
	<?php
	return;
endif;

$yachtly_packages    = $yachtly_packages_page->get_packages( $yachtly_contents['max_items'] );
$yachtly_has_items   = ! empty( $yachtly_packages );
$yachtly_has_heading = '' !== $yachtly_contents['title_accent'] || '' !== $yachtly_contents['title_rest'];
$yachtly_has_intro   = '' !== $yachtly_contents['subtitle'] || $yachtly_has_heading;
$yachtly_cta_url     = ! empty( $yachtly_contents['cta']['url'] ) ? esc_url( (string) $yachtly_contents['cta']['url'] ) : '';
$yachtly_cta_title   = isset( $yachtly_contents['cta']['title'] ) ? trim( (string) $yachtly_contents['cta']['title'] ) : '';
$yachtly_has_cta     = '' !== $yachtly_cta_url && '' !== $yachtly_cta_title;
$yachtly_has_empty   = '' !== $yachtly_contents['empty_text'];

if ( $yachtly_has_items || $yachtly_has_empty ) :
	$yachtly_item_tag   = $yachtly_has_heading ? 'h3' : 'h2';
	$yachtly_arrow_icon = yachtly_asset_url( 'assets/images/icons/arrow-icon2.png' );
	?>
	<section
		class="package-section fix section-padding"
		<?php echo $yachtly_has_heading ? 'aria-labelledby="yachtly-packages-heading"' : 'aria-label="' . esc_attr__( 'Charter packages', 'yachtly' ) . '"'; ?>
	>
		<div class="container">
			<?php if ( $yachtly_has_intro || $yachtly_has_cta ) : ?>
				<div class="row g-4 sec-title justify-content-between align-items-end mb-60 text-center text-lg-start">
					<?php if ( $yachtly_has_intro ) : ?>
						<div class="<?php echo esc_attr( $yachtly_has_cta ? 'col-lg-8' : 'col-12' ); ?>">
							<?php if ( '' !== $yachtly_contents['subtitle'] ) : ?>
								<span class="sub-title"><?php echo esc_html( $yachtly_contents['subtitle'] ); ?></span>
							<?php endif; ?>
							<?php if ( $yachtly_has_heading ) : ?>
								<h2 id="yachtly-packages-heading" class="title split-title">
									<?php if ( '' !== $yachtly_contents['title_accent'] ) : ?>
										<span><?php echo esc_html( $yachtly_contents['title_accent'] ); ?></span>
									<?php endif; ?>
									<?php echo esc_html( $yachtly_contents['title_rest'] ); ?>
								</h2>
							<?php endif; ?>
						</div>
					<?php endif; ?>

					<?php if ( $yachtly_has_cta ) : ?>
						<?php $yachtly_cta_blank = isset( $yachtly_contents['cta']['target'] ) && '_blank' === $yachtly_contents['cta']['target']; ?>
						<div class="<?php echo esc_attr( $yachtly_has_intro ? 'col-lg-4 text-center text-lg-end' : 'col-12 text-center text-lg-end' ); ?>">
							<a
								href="<?php echo esc_url( $yachtly_cta_url ); ?>"
								class="btn-style-two"
								<?php echo $yachtly_cta_blank ? ' target="_blank" rel="noopener noreferrer"' : ''; ?>
							>
								<span class="btn-arrow-left" aria-hidden="true"><i class="fa-regular fa-arrow-right"></i></span>
								<span class="btn-title">
									<?php echo esc_html( $yachtly_cta_title ); ?>
									<?php if ( $yachtly_cta_blank ) : ?>
										<span class="screen-reader-text"> <?php esc_html_e( '(opens in a new tab)', 'yachtly' ); ?></span>
									<?php endif; ?>
								</span>
								<span class="btn-arrow-right" aria-hidden="true"><i class="fa-regular fa-arrow-right"></i></span>
							</a>
						</div>
					<?php endif; ?>
				</div>
			<?php endif; ?>

			<?php if ( $yachtly_has_items ) : ?>
				<?php foreach ( $yachtly_packages as $yachtly_package_index => $yachtly_package ) : ?>
					<article class="package-block-one">
						<div class="inner-box<?php echo 0 === $yachtly_package_index ? ' active' : ''; ?>">
							<div class="content-box">
								<<?php echo tag_escape( $yachtly_item_tag ); ?> class="h3 title">
									<?php echo esc_html( $yachtly_package['title'] ); ?>
								</<?php echo tag_escape( $yachtly_item_tag ); ?>>
								<?php if ( '' !== $yachtly_package['description'] ) : ?>
									<div class="text"><?php echo esc_html( $yachtly_package['description'] ); ?></div>
								<?php endif; ?>
							</div>

							<?php
							$yachtly_has_price = '' !== $yachtly_package['price'];
							$yachtly_pkg_url   = ! empty( $yachtly_package['link']['url'] ) ? esc_url( (string) $yachtly_package['link']['url'] ) : '';
							$yachtly_has_link  = '' !== $yachtly_pkg_url;
							if ( $yachtly_has_price || $yachtly_has_link ) :
								?>
								<div class="pricing-box">
									<?php if ( $yachtly_has_price ) : ?>
										<div class="h2 price">
											<?php echo esc_html( $yachtly_package['price'] ); ?>
											<?php if ( '' !== $yachtly_package['period'] ) : ?>
												<sub><?php echo esc_html( $yachtly_package['period'] ); ?></sub>
											<?php endif; ?>
										</div>
									<?php endif; ?>

									<?php if ( $yachtly_has_link ) : ?>
										<?php
										$yachtly_raw_pkg_title = isset( $yachtly_package['link']['title'] ) ? trim( (string) $yachtly_package['link']['title'] ) : '';
										$yachtly_pkg_label     = '' !== $yachtly_raw_pkg_title
											? $yachtly_raw_pkg_title
											: sprintf(
												/* translators: %s: package title. */
												__( 'Explore %s', 'yachtly' ),
												$yachtly_package['title']
											);
										$yachtly_pkg_new_tab = isset( $yachtly_package['link']['target'] ) && '_blank' === $yachtly_package['link']['target'];
										if ( $yachtly_pkg_new_tab ) {
											$yachtly_pkg_label .= ' ' . __( '(opens in a new tab)', 'yachtly' );
										}
										?>
										<a
											href="<?php echo esc_url( $yachtly_pkg_url ); ?>"
											class="arrow-icon"
											<?php echo $yachtly_pkg_new_tab ? ' target="_blank" rel="noopener noreferrer"' : ''; ?>
										>
											<span class="screen-reader-text"><?php echo esc_html( $yachtly_pkg_label ); ?></span>
											<img src="<?php echo esc_url( $yachtly_arrow_icon ); ?>" alt="" width="24" height="24" loading="lazy">
										</a>
									<?php endif; ?>
								</div>
							<?php endif; ?>

							<?php if ( $yachtly_package['image_id'] > 0 ) : ?>
								<div class="hover-image d-none d-lg-block" aria-hidden="true">
									<?php echo wp_get_attachment_image( $yachtly_package['image_id'], 'yachtly-card', false, array( 'alt' => '' ) ); ?>
								</div>
							<?php endif; ?>
						</div>
					</article>
				<?php endforeach; ?>
			<?php elseif ( $yachtly_has_empty ) : ?>
				<p class="text-center yachtly-empty-state">
					<?php echo esc_html( $yachtly_contents['empty_text'] ); ?>
				</p>
			<?php endif; ?>
		</div>
	</section>
<?php endif; ?>
