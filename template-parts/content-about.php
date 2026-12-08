<?php
/**
 * About Us page template body converted from frontend/page-about.html.
 *
 * @package Yachtly
 */

use Yachtly\Pages\About;
use Yachtly\Pages\Crew;

defined( 'ABSPATH' ) || exit;

$yachtly_about     = About::get_instance();
$yachtly_page_id   = get_queried_object_id();
$yachtly_protected = $yachtly_page_id ? post_password_required( $yachtly_page_id ) : false;
$yachtly_contents  = $yachtly_protected ? array() : $yachtly_about->get_contents( $yachtly_page_id );

$yachtly_page_title   = $yachtly_page_id ? html_entity_decode( wp_strip_all_tags( get_the_title( $yachtly_page_id ) ), ENT_QUOTES, 'UTF-8' ) : '';
$yachtly_banner_title = ( ! $yachtly_protected && ! empty( $yachtly_contents['banner_title'] ) )
	? $yachtly_contents['banner_title']
	: $yachtly_page_title;

if ( '' !== $yachtly_banner_title ) {
	get_template_part(
		YACHTLY_PARTIALS . '/_page-banner',
		null,
		array(
			'title'            => $yachtly_banner_title,
			'breadcrumb_label' => $yachtly_banner_title,
			'image_id'         => $yachtly_protected ? 0 : (int) $yachtly_contents['banner_image'],
		)
	);
}

if ( $yachtly_protected ) :
	?>
	<section class="about-section-2 fix section-padding" aria-label="<?php esc_attr_e( 'Protected content', 'yachtly' ); ?>">
		<div class="container">
			<div class="yachtly-prose">
				<?php echo get_the_password_form( $yachtly_page_id ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Core WordPress password form HTML. ?>
			</div>
		</div>
	</section>
	<?php
	return;
endif;

$yachtly_collections = $yachtly_about->get_collections();
?>

<?php
$yachtly_has_intro_title = '' !== $yachtly_contents['about_title_accent'] || '' !== $yachtly_contents['about_title_rest'];
if ( $yachtly_has_intro_title || '' !== $yachtly_contents['about_text'] ) :
	?>
	<section class="about-section-2 fix section-padding"<?php echo $yachtly_has_intro_title ? ' aria-labelledby="yachtly-about-intro-heading"' : ''; ?>>
		<div class="container">
			<div class="row">
				<div class="col-lg-6">
					<div class="about-content-box-two">
						<div class="sec-title mb-0">
							<?php if ( '' !== $yachtly_contents['about_subtitle'] ) : ?>
								<span class="sub-title"><?php echo esc_html( $yachtly_contents['about_subtitle'] ); ?></span>
							<?php endif; ?>
							<?php if ( $yachtly_has_intro_title ) : ?>
								<h2 id="yachtly-about-intro-heading" class="title split-title">
									<?php if ( '' !== $yachtly_contents['about_title_accent'] ) : ?>
										<span><?php echo esc_html( $yachtly_contents['about_title_accent'] ); ?></span>
									<?php endif; ?>
									<?php echo esc_html( $yachtly_contents['about_title_rest'] ); ?>
								</h2>
							<?php endif; ?>
						</div>

						<?php if ( '' !== $yachtly_contents['about_text'] ) : ?>
							<div class="text">
								<?php echo nl2br( esc_html( $yachtly_contents['about_text'] ) ); ?>
							</div>
						<?php endif; ?>

						<div class="about-list-items">
							<?php if ( $yachtly_contents['about_small_image'] ) : ?>
								<div class="small-image">
									<?php echo wp_get_attachment_image( $yachtly_contents['about_small_image'], 'yachtly-card', false, array( 'alt' => '' ) ); ?>
								</div>
							<?php endif; ?>

							<div class="about-right-box">
								<?php if ( ! empty( $yachtly_contents['about_highlights'] ) ) : ?>
									<ul class="about-list">
										<?php foreach ( $yachtly_contents['about_highlights'] as $yachtly_highlight ) : ?>
											<?php $yachtly_highlight_text = isset( $yachtly_highlight['text'] ) ? (string) $yachtly_highlight['text'] : ''; ?>
											<?php if ( '' !== $yachtly_highlight_text ) : ?>
												<li><?php echo esc_html( $yachtly_highlight_text ); ?></li>
											<?php endif; ?>
										<?php endforeach; ?>
									</ul>
								<?php endif; ?>

								<?php if ( ! empty( $yachtly_contents['about_cta']['url'] ) && ! empty( $yachtly_contents['about_cta']['title'] ) ) : ?>
									<?php $yachtly_intro_cta_blank = isset( $yachtly_contents['about_cta']['target'] ) && '_blank' === $yachtly_contents['about_cta']['target']; ?>
									<a
										href="<?php echo esc_url( $yachtly_contents['about_cta']['url'] ); ?>"
										class="btn-style-two"
										<?php echo $yachtly_intro_cta_blank ? ' target="_blank" rel="noopener noreferrer"' : ''; ?>
									>
										<span class="btn-arrow-left" aria-hidden="true"><i class="fa-regular fa-arrow-right"></i></span>
										<span class="btn-title">
											<?php echo esc_html( $yachtly_contents['about_cta']['title'] ); ?>
											<?php if ( $yachtly_intro_cta_blank ) : ?>
												<span class="screen-reader-text"> <?php esc_html_e( '(opens in a new tab)', 'yachtly' ); ?></span>
											<?php endif; ?>
										</span>
										<span class="btn-arrow-right" aria-hidden="true"><i class="fa-regular fa-arrow-right"></i></span>
									</a>
								<?php endif; ?>
							</div>
						</div>
					</div>
				</div>

				<div class="col-lg-6">
					<div class="about-image-box-two">
						<div class="row g-4">
							<?php if ( $yachtly_contents['about_image_1'] ) : ?>
								<div class="col-md-7 col-sm-6 col-6">
									<div class="thumb-one">
										<?php echo wp_get_attachment_image( $yachtly_contents['about_image_1'], 'yachtly-portrait', false, array( 'alt' => '' ) ); ?>
									</div>
								</div>
							<?php endif; ?>

							<?php if ( $yachtly_contents['about_image_2'] || $yachtly_contents['about_image_3'] ) : ?>
								<div class="col-md-5 col-sm-6 col-6">
									<?php if ( $yachtly_contents['about_image_2'] ) : ?>
										<div class="thumb-two">
											<?php echo wp_get_attachment_image( $yachtly_contents['about_image_2'], 'yachtly-card', false, array( 'alt' => '' ) ); ?>
										</div>
									<?php endif; ?>
									<?php if ( $yachtly_contents['about_image_3'] ) : ?>
										<div class="thumb-three">
											<?php echo wp_get_attachment_image( $yachtly_contents['about_image_3'], 'yachtly-card', false, array( 'alt' => '' ) ); ?>
										</div>
									<?php endif; ?>
								</div>
							<?php endif; ?>
						</div>

						<?php if ( '' !== $yachtly_contents['about_year_prefix'] || '' !== $yachtly_contents['about_year_suffix'] ) : ?>
							<div class="year-text">
								<?php if ( '' !== $yachtly_contents['about_year_label'] ) : ?>
									<div class="text"><?php echo esc_html( $yachtly_contents['about_year_label'] ); ?></div>
								<?php endif; ?>
								<div class="h2 title">
									<?php echo esc_html( $yachtly_contents['about_year_prefix'] ); ?><span><?php echo esc_html( $yachtly_contents['about_year_suffix'] ); ?></span>
									<?php if ( is_readable( YACHTLY_ASSETS_DIR . '/images/icons/dot.png' ) ) : ?>
										<span class="dot-shape" aria-hidden="true">
											<img src="<?php echo esc_url( yachtly_asset_url( 'assets/images/icons/dot.png' ) ); ?>" alt="" width="24" height="24" loading="lazy">
										</span>
									<?php endif; ?>
								</div>
							</div>
						<?php endif; ?>
					</div>
				</div>
			</div>
		</div>
	</section>
<?php endif; ?>

<?php if ( ! empty( $yachtly_collections['yachts'] ) && ( '' !== $yachtly_contents['fleet_title_accent'] || '' !== $yachtly_contents['fleet_title_rest'] ) ) : ?>
	<?php $yachtly_fleet_bg_url = $yachtly_contents['fleet_bg_image'] ? wp_get_attachment_image_url( $yachtly_contents['fleet_bg_image'], 'yachtly-hero' ) : ''; ?>
	<section
		class="service-section fix section-padding bg-cover"
		aria-labelledby="yachtly-about-fleet-heading"
		<?php if ( $yachtly_fleet_bg_url ) : ?>
			style="background-image: url('<?php echo esc_url( $yachtly_fleet_bg_url ); ?>');"
		<?php endif; ?>
	>
		<div class="container">
			<div class="sec-title text-center">
				<?php if ( '' !== $yachtly_contents['fleet_subtitle'] ) : ?>
					<span class="sub-title"><?php echo esc_html( $yachtly_contents['fleet_subtitle'] ); ?></span>
				<?php endif; ?>
				<h2 id="yachtly-about-fleet-heading" class="title split-title">
					<?php if ( '' !== $yachtly_contents['fleet_title_accent'] ) : ?>
						<span><?php echo esc_html( $yachtly_contents['fleet_title_accent'] ); ?></span>
					<?php endif; ?>
					<?php echo esc_html( $yachtly_contents['fleet_title_rest'] ); ?>
				</h2>
			</div>

			<div class="swiper service-slider-one">
				<div class="swiper-wrapper">
					<?php foreach ( $yachtly_collections['yachts'] as $yachtly_yacht ) : ?>
						<div class="swiper-slide">
							<article class="service-block-one">
								<div class="inner-block">
									<?php if ( $yachtly_yacht['image_id'] ) : ?>
										<div class="image-block">
											<?php echo wp_get_attachment_image( $yachtly_yacht['image_id'], 'yachtly-card', false, array( 'alt' => '' ) ); ?>
										</div>
									<?php endif; ?>

									<div class="content-block">
										<div class="content">
											<h3 class="h4 title">
												<a href="<?php echo esc_url( $yachtly_yacht['url'] ); ?>">
													<?php echo esc_html( $yachtly_yacht['title'] ); ?>
												</a>
											</h3>

											<?php if ( '' !== $yachtly_yacht['excerpt'] ) : ?>
												<div class="text"><?php echo esc_html( $yachtly_yacht['excerpt'] ); ?></div>
											<?php endif; ?>

											<?php if ( '' !== $yachtly_yacht['beds'] || '' !== $yachtly_yacht['guests'] || '' !== $yachtly_yacht['length'] ) : ?>
												<div class="icon-list-items">
													<?php if ( '' !== $yachtly_yacht['beds'] ) : ?>
														<div class="icon-items">
															<div class="icon" aria-hidden="true">
																<img src="<?php echo esc_url( yachtly_asset_url( 'assets/images/icons/service-icon1-1.png' ) ); ?>" alt="" width="20" height="20" loading="lazy">
															</div>
															<span><?php echo esc_html( $yachtly_yacht['beds'] ); ?></span>
														</div>
													<?php endif; ?>
													<?php if ( '' !== $yachtly_yacht['guests'] ) : ?>
														<div class="icon-items">
															<div class="icon" aria-hidden="true">
																<img src="<?php echo esc_url( yachtly_asset_url( 'assets/images/icons/service-icon1-2.png' ) ); ?>" alt="" width="20" height="20" loading="lazy">
															</div>
															<span><?php echo esc_html( $yachtly_yacht['guests'] ); ?></span>
														</div>
													<?php endif; ?>
													<?php if ( '' !== $yachtly_yacht['length'] ) : ?>
														<div class="icon-items">
															<div class="icon" aria-hidden="true">
																<img src="<?php echo esc_url( yachtly_asset_url( 'assets/images/icons/service-icon1-3.png' ) ); ?>" alt="" width="20" height="20" loading="lazy">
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
												printf(
													/* translators: %s: yacht title. */
													esc_html_x( 'about %s', 'yacht link suffix', 'yachtly' ),
													esc_html( $yachtly_yacht['title'] )
												);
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
			</div>

			<div class="swiper-dot">
				<div class="dot"></div>
			</div>

			<?php
			$yachtly_has_fleet_link = ! empty( $yachtly_contents['fleet_info_link']['url'] ) && ! empty( $yachtly_contents['fleet_info_link']['title'] );
			if ( '' !== $yachtly_contents['fleet_info_text'] || $yachtly_has_fleet_link ) :
				?>
				<div class="text-center">
					<div class="info-box">
						<div class="icon" aria-hidden="true">
							<svg width="30" height="15" viewBox="0 0 30 15" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true" focusable="false">
								<path d="M0.246094 13.4279C8.46234 7.54419 15.4819 2.97081 20.8578 3.1829L17.3247 0C10.6608 3.569 4.9678 8.04487 0.246094 13.4279Z" fill="white"/>
								<path d="M30 3.72552L22.8029 14.5684C24.8168 10.5743 26.2056 7.94938 27.6697 5.2574C18.7422 5.18975 9.47915 9.94323 0 13.6941C9.09124 8.66397 18.7422 5.18975 30 3.72552Z" fill="white"/>
							</svg>
						</div>
						<p>
							<?php echo esc_html( $yachtly_contents['fleet_info_text'] ); ?>
							<?php if ( $yachtly_has_fleet_link ) : ?>
								<?php $yachtly_fleet_new_tab = isset( $yachtly_contents['fleet_info_link']['target'] ) && '_blank' === $yachtly_contents['fleet_info_link']['target']; ?>
								<a
									href="<?php echo esc_url( $yachtly_contents['fleet_info_link']['url'] ); ?>"
									<?php echo $yachtly_fleet_new_tab ? ' target="_blank" rel="noopener noreferrer"' : ''; ?>
								>
									<?php echo esc_html( $yachtly_contents['fleet_info_link']['title'] ); ?>
									<?php if ( $yachtly_fleet_new_tab ) : ?>
										<span class="screen-reader-text"> <?php esc_html_e( '(opens in a new tab)', 'yachtly' ); ?></span>
									<?php endif; ?>
									<img src="<?php echo esc_url( yachtly_asset_url( 'assets/images/icons/arrow-icon.png' ) ); ?>" alt="" width="14" height="14" loading="lazy">
								</a>
							<?php endif; ?>
						</p>
					</div>
				</div>
			<?php endif; ?>
		</div>
	</section>
<?php endif; ?>

<?php if ( ! empty( $yachtly_collections['packages'] ) && ( '' !== $yachtly_contents['packages_title_accent'] || '' !== $yachtly_contents['packages_title_rest'] ) ) : ?>
	<section class="package-section fix section-padding" aria-labelledby="yachtly-about-packages-heading">
		<div class="container">
			<div class="row g-4 sec-title justify-content-between align-items-end mb-60 text-center text-lg-start">
				<div class="col-lg-7">
					<?php if ( '' !== $yachtly_contents['packages_subtitle'] ) : ?>
						<span class="sub-title"><?php echo esc_html( $yachtly_contents['packages_subtitle'] ); ?></span>
					<?php endif; ?>
					<h2 id="yachtly-about-packages-heading" class="title split-title">
						<?php if ( '' !== $yachtly_contents['packages_title_accent'] ) : ?>
							<span><?php echo esc_html( $yachtly_contents['packages_title_accent'] ); ?></span>
						<?php endif; ?>
						<?php echo esc_html( $yachtly_contents['packages_title_rest'] ); ?>
					</h2>
				</div>

				<?php if ( ! empty( $yachtly_contents['packages_cta']['url'] ) && ! empty( $yachtly_contents['packages_cta']['title'] ) ) : ?>
					<?php $yachtly_pkg_cta_blank = isset( $yachtly_contents['packages_cta']['target'] ) && '_blank' === $yachtly_contents['packages_cta']['target']; ?>
					<div class="col-lg-3 text-center text-lg-end">
						<a
							href="<?php echo esc_url( $yachtly_contents['packages_cta']['url'] ); ?>"
							class="btn-style-two"
							<?php echo $yachtly_pkg_cta_blank ? ' target="_blank" rel="noopener noreferrer"' : ''; ?>
						>
							<span class="btn-arrow-left" aria-hidden="true"><i class="fa-regular fa-arrow-right"></i></span>
							<span class="btn-title">
								<?php echo esc_html( $yachtly_contents['packages_cta']['title'] ); ?>
								<?php if ( $yachtly_pkg_cta_blank ) : ?>
									<span class="screen-reader-text"> <?php esc_html_e( '(opens in a new tab)', 'yachtly' ); ?></span>
								<?php endif; ?>
							</span>
							<span class="btn-arrow-right" aria-hidden="true"><i class="fa-regular fa-arrow-right"></i></span>
						</a>
					</div>
				<?php endif; ?>
			</div>

			<?php foreach ( $yachtly_collections['packages'] as $yachtly_package_index => $yachtly_package ) : ?>
				<div class="package-block-one">
					<div class="inner-box<?php echo 0 === $yachtly_package_index ? ' active' : ''; ?>">
						<div class="content-box">
							<h3 class="h3 title"><?php echo esc_html( $yachtly_package['title'] ); ?></h3>
							<?php if ( '' !== $yachtly_package['description'] ) : ?>
								<div class="text"><?php echo esc_html( $yachtly_package['description'] ); ?></div>
							<?php endif; ?>
						</div>

						<div class="pricing-box">
							<?php if ( '' !== $yachtly_package['price'] ) : ?>
								<div class="h2 price">
									<?php echo esc_html( $yachtly_package['price'] ); ?>
									<?php if ( '' !== $yachtly_package['period'] ) : ?>
										<sub><?php echo esc_html( $yachtly_package['period'] ); ?></sub>
									<?php endif; ?>
								</div>
							<?php endif; ?>

							<?php if ( ! empty( $yachtly_package['link']['url'] ) ) : ?>
								<?php
								$yachtly_pkg_label = ! empty( $yachtly_package['link']['title'] )
									? (string) $yachtly_package['link']['title']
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
									href="<?php echo esc_url( $yachtly_package['link']['url'] ); ?>"
									class="arrow-icon"
									aria-label="<?php echo esc_attr( $yachtly_pkg_label ); ?>"
									<?php echo $yachtly_pkg_new_tab ? ' target="_blank" rel="noopener noreferrer"' : ''; ?>
								>
									<img src="<?php echo esc_url( yachtly_asset_url( 'assets/images/icons/arrow-icon2.png' ) ); ?>" alt="" width="24" height="24" loading="lazy">
								</a>
							<?php endif; ?>
						</div>

						<?php if ( $yachtly_package['image_id'] ) : ?>
							<div class="hover-image d-none d-lg-block" aria-hidden="true">
								<?php echo wp_get_attachment_image( $yachtly_package['image_id'], 'yachtly-card', false, array( 'alt' => '' ) ); ?>
							</div>
						<?php endif; ?>
					</div>
				</div>
			<?php endforeach; ?>
		</div>
	</section>
<?php endif; ?>

<?php if ( $yachtly_contents['video_image'] || '' !== $yachtly_contents['video_url'] ) : ?>
	<section class="video-banner-section scale-up-img fix" aria-label="<?php esc_attr_e( 'Featured Film', 'yachtly' ); ?>">
		<div class="video-thumb">
			<?php
			if ( $yachtly_contents['video_image'] ) {
				echo wp_get_attachment_image(
					$yachtly_contents['video_image'],
					'yachtly-hero',
					false,
					array(
						'class' => 'scale-up yachtly-cover-img',
						'alt'   => '',
					)
				);
			}
			?>

			<?php if ( '' !== $yachtly_contents['video_url'] ) : ?>
				<?php
				$yachtly_video_aria  = '' !== $yachtly_contents['video_label']
					? $yachtly_contents['video_label']
					: __( 'Watch featured video', 'yachtly' );
				$yachtly_video_aria .= ' ' . __( '(opens in a new tab)', 'yachtly' );
				?>
				<a
					href="<?php echo esc_url( $yachtly_contents['video_url'] ); ?>"
					class="play-now"
					target="_blank"
					rel="noopener noreferrer"
					aria-label="<?php echo esc_attr( $yachtly_video_aria ); ?>"
				>
					<i class="fa-solid fa-play" aria-hidden="true"></i>
					<span class="ripple" aria-hidden="true"></span>
				</a>
			<?php endif; ?>

			<?php if ( is_readable( YACHTLY_ASSETS_DIR . '/images/icons/arrow-shape.png' ) ) : ?>
				<div class="arrow-shape d-none d-xxl-block" aria-hidden="true">
					<img src="<?php echo esc_url( yachtly_asset_url( 'assets/images/icons/arrow-shape.png' ) ); ?>" alt="" width="120" height="80" loading="lazy">
				</div>
			<?php endif; ?>
		</div>
	</section>
<?php endif; ?>

<?php
$yachtly_valid_why_items = array();
foreach ( $yachtly_contents['why_items'] as $yachtly_why_item ) {
	$yachtly_why_icon  = isset( $yachtly_why_item['icon'] ) ? (int) $yachtly_why_item['icon'] : 0;
	$yachtly_why_title = isset( $yachtly_why_item['title'] ) ? trim( (string) $yachtly_why_item['title'] ) : '';
	$yachtly_why_text  = isset( $yachtly_why_item['text'] ) ? trim( (string) $yachtly_why_item['text'] ) : '';
	if ( $yachtly_why_icon || '' !== $yachtly_why_title || '' !== $yachtly_why_text ) {
		$yachtly_valid_why_items[] = array(
			'icon'  => $yachtly_why_icon,
			'title' => $yachtly_why_title,
			'text'  => $yachtly_why_text,
		);
	}
}
$yachtly_has_why_heading = '' !== $yachtly_contents['why_title_prefix'] || '' !== $yachtly_contents['why_title_accent'];
?>
<?php if ( ! empty( $yachtly_valid_why_items ) ) : ?>
	<section
		class="choose-us-section fix section-padding"
		<?php echo $yachtly_has_why_heading ? 'aria-labelledby="yachtly-about-why-heading"' : 'aria-label="' . esc_attr__( 'Why Choose Us', 'yachtly' ) . '"'; ?>
	>
		<?php if ( is_readable( YACHTLY_ASSETS_DIR . '/images/icons/dotted.png' ) ) : ?>
			<div class="dotted-shape" aria-hidden="true">
				<img src="<?php echo esc_url( yachtly_asset_url( 'assets/images/icons/dotted.png' ) ); ?>" alt="" width="240" height="240" loading="lazy">
			</div>
		<?php endif; ?>

		<?php if ( is_readable( YACHTLY_ASSETS_DIR . '/images/icons/vec-shape1-1.png' ) ) : ?>
			<div class="vec-shape d-none d-xxl-block" aria-hidden="true">
				<img src="<?php echo esc_url( yachtly_asset_url( 'assets/images/icons/vec-shape1-1.png' ) ); ?>" alt="" width="180" height="180" loading="lazy">
			</div>
		<?php endif; ?>

		<div class="container">
			<?php if ( '' !== $yachtly_contents['why_subtitle'] || $yachtly_has_why_heading ) : ?>
				<div class="sec-title text-center">
					<?php if ( '' !== $yachtly_contents['why_subtitle'] ) : ?>
						<span class="sub-title text-white"><?php echo esc_html( $yachtly_contents['why_subtitle'] ); ?></span>
					<?php endif; ?>
					<?php if ( $yachtly_has_why_heading ) : ?>
						<h2 id="yachtly-about-why-heading" class="title split-title text-white">
							<?php echo esc_html( $yachtly_contents['why_title_prefix'] ); ?>
							<?php if ( '' !== $yachtly_contents['why_title_prefix'] && '' !== $yachtly_contents['why_title_accent'] ) : ?>
								<br>
							<?php endif; ?>
							<?php if ( '' !== $yachtly_contents['why_title_accent'] ) : ?>
								<span><?php echo esc_html( $yachtly_contents['why_title_accent'] ); ?></span>
							<?php endif; ?>
						</h2>
					<?php endif; ?>
				</div>
			<?php endif; ?>

			<div class="row">
				<?php foreach ( $yachtly_valid_why_items as $yachtly_why_item ) : ?>
					<div class="col-xl-3 col-lg-4 col-md-6 col-sm-6">
						<div class="choose-us-block-one">
							<div class="inner-block">
								<?php if ( $yachtly_why_item['icon'] ) : ?>
									<div class="icon-block">
										<?php echo wp_get_attachment_image( $yachtly_why_item['icon'], 'thumbnail', false, array( 'alt' => '' ) ); ?>
									</div>
								<?php endif; ?>
								<div class="content-block">
									<?php if ( '' !== $yachtly_why_item['title'] ) : ?>
										<h3 class="h4 title"><?php echo esc_html( $yachtly_why_item['title'] ); ?></h3>
									<?php endif; ?>
									<?php if ( '' !== $yachtly_why_item['text'] ) : ?>
										<div class="text"><?php echo esc_html( $yachtly_why_item['text'] ); ?></div>
									<?php endif; ?>
								</div>
							</div>
						</div>
					</div>
				<?php endforeach; ?>
			</div>
		</div>
	</section>
<?php endif; ?>

<?php if ( ! empty( $yachtly_collections['crew'] ) && ( '' !== $yachtly_contents['crew_title_prefix'] || '' !== $yachtly_contents['crew_title_accent'] ) ) : ?>
	<section class="team-section section-padding fix" aria-labelledby="yachtly-about-crew-heading">
		<div class="container">
			<?php if ( '' !== $yachtly_contents['crew_watermark'] ) : ?>
				<div class="stoke-text" aria-hidden="true">
					<?php echo esc_html( $yachtly_contents['crew_watermark'] ); ?>
				</div>
			<?php endif; ?>

			<div class="sec-title text-center">
				<?php if ( '' !== $yachtly_contents['crew_subtitle'] ) : ?>
					<span class="sub-title"><?php echo esc_html( $yachtly_contents['crew_subtitle'] ); ?></span>
				<?php endif; ?>
				<h2 id="yachtly-about-crew-heading" class="title split-title">
					<?php echo esc_html( $yachtly_contents['crew_title_prefix'] ); ?>
					<?php if ( '' !== $yachtly_contents['crew_title_accent'] ) : ?>
						<br>
						<span><?php echo esc_html( $yachtly_contents['crew_title_accent'] ); ?></span>
					<?php endif; ?>
				</h2>
			</div>
		</div>

		<div class="container">
			<div class="row">
				<?php $yachtly_crew_social_meta = Crew::get_instance()->get_social_meta(); ?>
				<?php foreach ( $yachtly_collections['crew'] as $yachtly_member ) : ?>
					<div class="col-xxl-3 col-xl-4 col-lg-4 col-md-6 col-sm-6">
						<article class="team-block-one">
							<div class="inner-block">
								<div class="image-box">
									<?php
									if ( $yachtly_member['image_id'] ) {
										echo wp_get_attachment_image( $yachtly_member['image_id'], 'yachtly-portrait', false, array( 'alt' => '' ) );
									}
									?>
									<?php $yachtly_member_links = array_filter( $yachtly_member['socials'] ); ?>
									<?php if ( ! empty( $yachtly_member_links ) ) : ?>
										<div class="social-icon">
											<?php foreach ( $yachtly_member_links as $yachtly_social_key => $yachtly_member_social_url ) : ?>
												<?php if ( isset( $yachtly_crew_social_meta[ $yachtly_social_key ] ) ) : ?>
													<a href="<?php echo esc_url( $yachtly_member_social_url ); ?>" target="_blank" rel="noopener noreferrer">
														<i class="<?php echo esc_attr( $yachtly_crew_social_meta[ $yachtly_social_key ]['icon'] ); ?>" aria-hidden="true"></i>
														<span class="screen-reader-text">
															<?php
															printf(
																/* translators: 1: crew member name, 2: social network name. */
																esc_html__( '%1$s on %2$s (opens in a new tab)', 'yachtly' ),
																esc_html( $yachtly_member['name'] ),
																esc_html( $yachtly_crew_social_meta[ $yachtly_social_key ]['label'] )
															);
															?>
														</span>
													</a>
												<?php endif; ?>
											<?php endforeach; ?>
										</div>
									<?php endif; ?>
								</div>

								<div class="content-box">
									<h3 class="h5 title">
										<a href="<?php echo esc_url( $yachtly_member['url'] ); ?>">
											<?php echo esc_html( $yachtly_member['name'] ); ?>
										</a>
									</h3>
									<?php if ( '' !== $yachtly_member['role'] ) : ?>
										<div class="text"><?php echo esc_html( $yachtly_member['role'] ); ?></div>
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

			<?php
			$yachtly_has_crew_link = ! empty( $yachtly_contents['crew_cta_link']['url'] ) && ! empty( $yachtly_contents['crew_cta_link']['title'] );
			if ( '' !== $yachtly_contents['crew_cta_text'] || $yachtly_has_crew_link ) :
				?>
				<div class="bottom-text">
					<div class="icon-items" aria-hidden="true">
						<?php if ( $yachtly_contents['crew_cta_avatar'] ) : ?>
							<div class="client-1">
								<?php echo wp_get_attachment_image( $yachtly_contents['crew_cta_avatar'], 'yachtly-thumbnail', false, array( 'alt' => '' ) ); ?>
							</div>
						<?php endif; ?>
						<div class="icon">
							<img src="<?php echo esc_url( yachtly_asset_url( 'assets/images/icons/call2.png' ) ); ?>" alt="" width="24" height="24" loading="lazy">
						</div>
					</div>
					<p>
						<?php echo esc_html( $yachtly_contents['crew_cta_text'] ); ?>
						<?php if ( $yachtly_has_crew_link ) : ?>
							<?php yachtly_the_link( $yachtly_contents['crew_cta_link'] ); ?>
						<?php endif; ?>
					</p>
				</div>
			<?php endif; ?>
		</div>
	</section>
<?php endif; ?>
