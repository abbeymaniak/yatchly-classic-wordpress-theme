<?php
/**
 * Homepage template body converted from frontend/index.html.
 *
 * @package Yachtly
 */

use Yachtly\Pages\Crew;
use Yachtly\Pages\Homepage;

defined( 'ABSPATH' ) || exit;

$yachtly_home      = Homepage::get_instance();
$yachtly_page_id   = get_queried_object_id();
$yachtly_protected = $yachtly_page_id ? post_password_required( $yachtly_page_id ) : false;

if ( $yachtly_protected ) :
	?>
	<section class="yachtly-default-section section-padding" aria-label="<?php esc_attr_e( 'Protected content', 'yachtly' ); ?>">
		<div class="container">
			<div class="yachtly-prose">
				<?php echo get_the_password_form( $yachtly_page_id ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Core WordPress password form HTML. ?>
			</div>
		</div>
	</section>
	<?php
	return;
endif;

$yachtly_contents    = $yachtly_home->get_contents( $yachtly_page_id );
$yachtly_collections = $yachtly_home->get_collections();

$yachtly_hero_socials = array(
	'yachtly_social_facebook'  => __( 'Facebook', 'yachtly' ),
	'yachtly_social_linkedin'  => __( 'LinkedIn', 'yachtly' ),
	'yachtly_social_instagram' => __( 'Instagram', 'yachtly' ),
);
?>

<?php if ( '' !== $yachtly_contents['hero_title_accent'] || '' !== $yachtly_contents['hero_title_rest'] || $yachtly_contents['hero_image'] ) : ?>
	<section class="hero-section-2 fix">
		<?php
		$yachtly_visible_hero_socials = array();
		foreach ( $yachtly_hero_socials as $yachtly_mod_key => $yachtly_network_label ) {
			$yachtly_social_url = (string) yachtly_mod( $yachtly_mod_key );
			if ( '' !== $yachtly_social_url ) {
				$yachtly_visible_hero_socials[] = array(
					'url'   => $yachtly_social_url,
					'label' => $yachtly_network_label,
				);
			}
		}
		?>
		<?php if ( ! empty( $yachtly_visible_hero_socials ) ) : ?>
			<div class="social-text">
				<?php foreach ( $yachtly_visible_hero_socials as $yachtly_social_item ) : ?>
					<a href="<?php echo esc_url( $yachtly_social_item['url'] ); ?>" target="_blank" rel="noopener noreferrer">
						<?php echo esc_html( $yachtly_social_item['label'] ); ?>
						<span class="screen-reader-text"> <?php esc_html_e( '(opens in a new tab)', 'yachtly' ); ?></span>
					</a>
				<?php endforeach; ?>
			</div>
		<?php endif; ?>

		<div class="hero-2">
			<?php if ( $yachtly_contents['hero_image'] ) : ?>
				<div class="position-absolute w-100 h-100 top-0 start-0 z-0" aria-hidden="true">
					<?php
					echo wp_get_attachment_image(
						$yachtly_contents['hero_image'],
						'yachtly-hero',
						false,
						array(
							'class'         => 'yachtly-cover-img',
							'loading'       => false,
							'fetchpriority' => 'high',
							'sizes'         => '100vw',
							'alt'           => '',
						)
					);
					?>
				</div>
			<?php endif; ?>

			<div class="hero-box-items">
				<div class="hero-content">
					<?php if ( '' !== $yachtly_contents['hero_title_accent'] || '' !== $yachtly_contents['hero_title_rest'] ) : ?>
						<h1 class="hero-title split-title">
							<?php if ( '' !== $yachtly_contents['hero_title_accent'] ) : ?>
								<span><?php echo esc_html( $yachtly_contents['hero_title_accent'] ); ?></span>
								<?php if ( '' !== $yachtly_contents['hero_title_rest'] ) : ?>
									<br>
								<?php endif; ?>
							<?php endif; ?>
							<?php echo esc_html( $yachtly_contents['hero_title_rest'] ); ?>
						</h1>
					<?php endif; ?>

					<?php if ( ! empty( $yachtly_contents['hero_cta']['url'] ) && ! empty( $yachtly_contents['hero_cta']['title'] ) ) : ?>
						<?php
						$yachtly_hero_new_tab = isset( $yachtly_contents['hero_cta']['target'] ) && '_blank' === $yachtly_contents['hero_cta']['target'];
						?>
						<a
							href="<?php echo esc_url( $yachtly_contents['hero_cta']['url'] ); ?>"
							class="btn-style-two"
							<?php echo $yachtly_hero_new_tab ? ' target="_blank" rel="noopener noreferrer"' : ''; ?>
						>
							<span class="btn-arrow-left" aria-hidden="true"><i class="fa-regular fa-arrow-right"></i></span>
							<span class="btn-title">
								<?php echo esc_html( $yachtly_contents['hero_cta']['title'] ); ?>
								<?php if ( $yachtly_hero_new_tab ) : ?>
									<span class="screen-reader-text"> <?php esc_html_e( '(opens in a new tab)', 'yachtly' ); ?></span>
								<?php endif; ?>
							</span>
							<span class="btn-arrow-right" aria-hidden="true"><i class="fa-regular fa-arrow-right"></i></span>
						</a>
					<?php endif; ?>
				</div>

				<?php if ( $yachtly_contents['hero_card_image'] || '' !== $yachtly_contents['hero_card_title'] ) : ?>
					<div class="hero-thumb-items">
						<?php if ( $yachtly_contents['hero_card_image'] ) : ?>
							<div class="thumb">
								<?php
								echo wp_get_attachment_image(
									$yachtly_contents['hero_card_image'],
									'yachtly-card',
									false,
									array(
										'alt' => '',
									)
								);
								?>
							</div>
						<?php endif; ?>

						<?php if ( '' !== $yachtly_contents['hero_card_badge'] ) : ?>
							<div class="text" aria-hidden="true">
								<?php echo esc_html( $yachtly_contents['hero_card_badge'] ); ?>
							</div>
						<?php endif; ?>

						<div class="content-box">
							<?php if ( '' !== $yachtly_contents['hero_card_title'] ) : ?>
								<div class="h5 title">
									<?php echo nl2br( esc_html( $yachtly_contents['hero_card_title'] ) ); ?>
								</div>
							<?php endif; ?>

							<?php if ( ! empty( $yachtly_contents['hero_card_link']['url'] ) ) : ?>
								<?php
								$yachtly_card_label   = ! empty( $yachtly_contents['hero_card_link']['title'] )
									? (string) $yachtly_contents['hero_card_link']['title']
									: __( 'Contact us', 'yachtly' );
								$yachtly_card_new_tab = isset( $yachtly_contents['hero_card_link']['target'] ) && '_blank' === $yachtly_contents['hero_card_link']['target'];
								?>
								<a
									href="<?php echo esc_url( $yachtly_contents['hero_card_link']['url'] ); ?>"
									class="arrow-icon"
									aria-label="<?php echo esc_attr( $yachtly_card_label ); ?>"
									<?php echo $yachtly_card_new_tab ? ' target="_blank" rel="noopener noreferrer"' : ''; ?>
								>
									<i class="fa-regular fa-arrow-right" aria-hidden="true"></i>
								</a>
							<?php endif; ?>
						</div>
					</div>
				<?php endif; ?>
			</div>
		</div>
	</section>
<?php endif; ?>

<?php if ( ! empty( $yachtly_contents['services_items'] ) ) : ?>
	<section class="service-section-2 section-padding" aria-label="<?php esc_attr_e( 'Key Services', 'yachtly' ); ?>">
		<div class="container">
			<div class="service-block-wraper">
				<?php foreach ( $yachtly_contents['services_items'] as $yachtly_service_item ) : ?>
					<?php
					$yachtly_service_icon  = isset( $yachtly_service_item['icon'] ) ? (int) $yachtly_service_item['icon'] : 0;
					$yachtly_service_title = isset( $yachtly_service_item['title'] ) ? (string) $yachtly_service_item['title'] : '';
					$yachtly_service_text  = isset( $yachtly_service_item['text'] ) ? (string) $yachtly_service_item['text'] : '';
					if ( '' === $yachtly_service_title && '' === $yachtly_service_text ) {
						continue;
					}
					?>
					<div class="service-block-two">
						<div class="inner-block">
							<?php if ( $yachtly_service_icon ) : ?>
								<div class="icon">
									<?php echo wp_get_attachment_image( $yachtly_service_icon, 'thumbnail', false, array( 'alt' => '' ) ); ?>
								</div>
							<?php endif; ?>
							<?php if ( '' !== $yachtly_service_title ) : ?>
								<h2 class="h5 title"><?php echo esc_html( $yachtly_service_title ); ?></h2>
							<?php endif; ?>
							<?php if ( '' !== $yachtly_service_text ) : ?>
								<div class="text"><?php echo esc_html( $yachtly_service_text ); ?></div>
							<?php endif; ?>
						</div>
					</div>
				<?php endforeach; ?>
			</div>
		</div>
	</section>
<?php endif; ?>

<?php
$yachtly_has_about_title = '' !== $yachtly_contents['about_title_accent'] || '' !== $yachtly_contents['about_title_rest'];
if ( $yachtly_has_about_title || '' !== $yachtly_contents['about_text'] ) :
	?>
	<section class="about-section-2 fix section-padding"<?php echo $yachtly_has_about_title ? ' aria-labelledby="yachtly-home-about-heading"' : ''; ?>>
		<div class="container">
			<div class="row">
				<div class="col-lg-6">
					<div class="about-content-box-two">
						<div class="sec-title mb-0">
							<?php if ( '' !== $yachtly_contents['about_subtitle'] ) : ?>
								<span class="sub-title"><?php echo esc_html( $yachtly_contents['about_subtitle'] ); ?></span>
							<?php endif; ?>
							<?php if ( $yachtly_has_about_title ) : ?>
								<h2 id="yachtly-home-about-heading" class="title split-title">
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
									<?php $yachtly_about_new_tab = isset( $yachtly_contents['about_cta']['target'] ) && '_blank' === $yachtly_contents['about_cta']['target']; ?>
									<a
										href="<?php echo esc_url( $yachtly_contents['about_cta']['url'] ); ?>"
										class="btn-style-two"
										<?php echo $yachtly_about_new_tab ? ' target="_blank" rel="noopener noreferrer"' : ''; ?>
									>
										<span class="btn-arrow-left" aria-hidden="true"><i class="fa-regular fa-arrow-right"></i></span>
										<span class="btn-title">
											<?php echo esc_html( $yachtly_contents['about_cta']['title'] ); ?>
											<?php if ( $yachtly_about_new_tab ) : ?>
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

<?php if ( ! empty( $yachtly_collections['yachts'] ) ) : ?>
	<?php
	$yachtly_fleet_bg_url    = $yachtly_contents['fleet_bg_image'] ? wp_get_attachment_image_url( $yachtly_contents['fleet_bg_image'], 'yachtly-hero' ) : '';
	$yachtly_has_fleet_title = '' !== $yachtly_contents['fleet_title_accent'] || '' !== $yachtly_contents['fleet_title_rest'];
	?>
	<section
		class="service-section fix section-padding bg-cover"
		<?php echo $yachtly_has_fleet_title ? 'aria-labelledby="yachtly-home-fleet-heading"' : 'aria-label="' . esc_attr__( 'Yacht fleet', 'yachtly' ) . '"'; ?>
		<?php if ( $yachtly_fleet_bg_url ) : ?>
			style="background-image: url('<?php echo esc_url( $yachtly_fleet_bg_url ); ?>');"
		<?php endif; ?>
	>
		<div class="container">
			<?php if ( '' !== $yachtly_contents['fleet_subtitle'] || $yachtly_has_fleet_title ) : ?>
				<div class="sec-title text-center">
					<?php if ( '' !== $yachtly_contents['fleet_subtitle'] ) : ?>
						<span class="sub-title"><?php echo esc_html( $yachtly_contents['fleet_subtitle'] ); ?></span>
					<?php endif; ?>
					<?php if ( $yachtly_has_fleet_title ) : ?>
						<h2 id="yachtly-home-fleet-heading" class="title split-title">
							<?php if ( '' !== $yachtly_contents['fleet_title_accent'] ) : ?>
								<span><?php echo esc_html( $yachtly_contents['fleet_title_accent'] ); ?></span>
							<?php endif; ?>
							<?php echo esc_html( $yachtly_contents['fleet_title_rest'] ); ?>
						</h2>
					<?php endif; ?>
				</div>
			<?php endif; ?>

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
												<div class="text">
													<?php echo esc_html( $yachtly_yacht['excerpt'] ); ?>
												</div>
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

			<?php if ( '' !== $yachtly_contents['fleet_info_text'] || ! empty( $yachtly_contents['fleet_info_link']['url'] ) ) : ?>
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
							<?php if ( ! empty( $yachtly_contents['fleet_info_link']['url'] ) && ! empty( $yachtly_contents['fleet_info_link']['title'] ) ) : ?>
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

<?php if ( ! empty( $yachtly_collections['packages'] ) ) : ?>
	<?php $yachtly_has_packages_title = '' !== $yachtly_contents['packages_title_accent'] || '' !== $yachtly_contents['packages_title_rest']; ?>
	<section class="package-section fix section-padding" <?php echo $yachtly_has_packages_title ? 'aria-labelledby="yachtly-home-packages-heading"' : 'aria-label="' . esc_attr__( 'Packages', 'yachtly' ) . '"'; ?>>
		<div class="container">
			<div class="row g-4 sec-title justify-content-between align-items-end mb-60 text-center text-lg-start">
				<div class="col-lg-7">
					<?php if ( '' !== $yachtly_contents['packages_subtitle'] ) : ?>
						<span class="sub-title"><?php echo esc_html( $yachtly_contents['packages_subtitle'] ); ?></span>
					<?php endif; ?>
					<?php if ( $yachtly_has_packages_title ) : ?>
						<h2 id="yachtly-home-packages-heading" class="title split-title">
							<?php if ( '' !== $yachtly_contents['packages_title_accent'] ) : ?>
								<span><?php echo esc_html( $yachtly_contents['packages_title_accent'] ); ?></span>
							<?php endif; ?>
							<?php echo esc_html( $yachtly_contents['packages_title_rest'] ); ?>
						</h2>
					<?php endif; ?>
				</div>
				<?php if ( ! empty( $yachtly_contents['packages_cta']['url'] ) && ! empty( $yachtly_contents['packages_cta']['title'] ) ) : ?>
					<?php $yachtly_packages_new_tab = isset( $yachtly_contents['packages_cta']['target'] ) && '_blank' === $yachtly_contents['packages_cta']['target']; ?>
					<div class="col-lg-3 text-center text-lg-end">
						<a
							href="<?php echo esc_url( $yachtly_contents['packages_cta']['url'] ); ?>"
							class="btn-style-two"
							<?php echo $yachtly_packages_new_tab ? ' target="_blank" rel="noopener noreferrer"' : ''; ?>
						>
							<span class="btn-arrow-left" aria-hidden="true"><i class="fa-regular fa-arrow-right"></i></span>
							<span class="btn-title">
								<?php echo esc_html( $yachtly_contents['packages_cta']['title'] ); ?>
								<?php if ( $yachtly_packages_new_tab ) : ?>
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

<?php if ( ! empty( $yachtly_collections['destinations'] ) ) : ?>
	<?php $yachtly_has_destinations_title = '' !== $yachtly_contents['destinations_title_accent'] || '' !== $yachtly_contents['destinations_title_rest']; ?>
	<section class="destination-section" <?php echo $yachtly_has_destinations_title ? 'aria-labelledby="yachtly-home-destinations-heading"' : 'aria-label="' . esc_attr__( 'Destinations', 'yachtly' ) . '"'; ?>>
		<div class="bg-white destination-area section-padding">
			<div class="auto-container">
				<div class="outer-box tabs-box">
					<div class="row align-items-center mb-40">
						<div class="content-column col-xl-6 col-lg-5">
							<div class="inner-column">
								<div class="sec-title mb-0">
									<?php if ( '' !== $yachtly_contents['destinations_subtitle'] ) : ?>
										<span class="sub-title"><?php echo esc_html( $yachtly_contents['destinations_subtitle'] ); ?></span>
									<?php endif; ?>
									<?php if ( $yachtly_has_destinations_title ) : ?>
										<h2 id="yachtly-home-destinations-heading" class="title split-title">
											<?php if ( '' !== $yachtly_contents['destinations_title_accent'] ) : ?>
												<span><?php echo esc_html( $yachtly_contents['destinations_title_accent'] ); ?></span>
											<?php endif; ?>
											<?php echo esc_html( $yachtly_contents['destinations_title_rest'] ); ?>
										</h2>
									<?php endif; ?>
								</div>
							</div>
						</div>

						<div class="content-column col-xl-6 col-lg-7">
							<div class="inner-column">
								<div class="default-tabs">
									<div class="tab-buttons clearfix" role="tablist" aria-label="<?php esc_attr_e( 'Coastal destinations', 'yachtly' ); ?>">
										<?php foreach ( $yachtly_collections['destinations'] as $yachtly_dest_index => $yachtly_destination ) : ?>
											<?php $yachtly_is_first_dest = 0 === $yachtly_dest_index; ?>
											<button
												type="button"
												id="yachtly-dest-tab-<?php echo esc_attr( (string) $yachtly_destination['id'] ); ?>"
												class="tab-btn<?php echo $yachtly_is_first_dest ? ' active-btn' : ''; ?>"
												role="tab"
												aria-selected="<?php echo $yachtly_is_first_dest ? 'true' : 'false'; ?>"
												aria-controls="yachtly-dest-panel-<?php echo esc_attr( (string) $yachtly_destination['id'] ); ?>"
												tabindex="<?php echo $yachtly_is_first_dest ? '0' : '-1'; ?>"
											>
												<span class="title"><?php echo esc_html( $yachtly_destination['title'] ); ?></span>
											</button>
										<?php endforeach; ?>
									</div>
								</div>
							</div>
						</div>
					</div>

					<div class="tabs-content">
						<div class="icon-wheel-compass-3" aria-hidden="true"></div>
						<?php foreach ( $yachtly_collections['destinations'] as $yachtly_dest_index => $yachtly_destination ) : ?>
							<?php
							$yachtly_is_first_dest = 0 === $yachtly_dest_index;
							$yachtly_map_url       = $yachtly_destination['map_bg_id']
								? wp_get_attachment_image_url( $yachtly_destination['map_bg_id'], 'yachtly-hero' )
								: '';
							?>
							<div
								id="yachtly-dest-panel-<?php echo esc_attr( (string) $yachtly_destination['id'] ); ?>"
								class="tab<?php echo $yachtly_is_first_dest ? ' active-tab' : ''; ?>"
								role="tabpanel"
								aria-labelledby="yachtly-dest-tab-<?php echo esc_attr( (string) $yachtly_destination['id'] ); ?>"
								<?php echo $yachtly_is_first_dest ? '' : ' hidden'; ?>
							>
								<div class="tab-block">
									<?php if ( $yachtly_map_url ) : ?>
										<div class="bg-image" style="background-image: url('<?php echo esc_url( $yachtly_map_url ); ?>');" aria-hidden="true"></div>
									<?php endif; ?>
									<div class="bg-image-2" style="background-image: url('<?php echo esc_url( yachtly_asset_url( 'assets/images/icons/map-line-1-1.png' ) ); ?>');" aria-hidden="true"></div>

									<?php if ( $yachtly_destination['primary_image_id'] ) : ?>
										<div class="image-box">
											<figure class="image overlay-anim">
												<?php echo wp_get_attachment_image( $yachtly_destination['primary_image_id'], 'yachtly-card', false, array( 'alt' => '' ) ); ?>
											</figure>
											<span><?php echo esc_html( $yachtly_destination['title'] ); ?></span>
										</div>
									<?php endif; ?>

									<div class="name-box">
										<div class="name"><?php echo esc_html( $yachtly_destination['title'] ); ?></div>
									</div>

									<?php if ( $yachtly_destination['secondary_image_id'] ) : ?>
										<div class="image-box pull-down">
											<figure class="image overlay-anim">
												<?php echo wp_get_attachment_image( $yachtly_destination['secondary_image_id'], 'yachtly-card', false, array( 'alt' => '' ) ); ?>
											</figure>
											<?php if ( '' !== $yachtly_destination['region'] ) : ?>
												<span><?php echo esc_html( $yachtly_destination['region'] ); ?></span>
											<?php endif; ?>
										</div>
									<?php endif; ?>
								</div>
							</div>
						<?php endforeach; ?>
					</div>
				</div>
			</div>
		</div>
	</section>
<?php endif; ?>

<?php if ( ! empty( $yachtly_contents['why_items'] ) ) : ?>
	<?php
	$yachtly_why_bg_url    = $yachtly_contents['why_bg_image'] ? wp_get_attachment_image_url( $yachtly_contents['why_bg_image'], 'yachtly-hero' ) : '';
	$yachtly_has_why_title = '' !== $yachtly_contents['why_title_accent'] || '' !== $yachtly_contents['why_title_rest'];
	?>
	<section class="choose-us-section-area-2" <?php echo $yachtly_has_why_title ? 'aria-labelledby="yachtly-home-why-heading"' : 'aria-label="' . esc_attr__( 'Why choose us', 'yachtly' ) . '"'; ?>>
		<div
			class="choose-us-section-2 mt-0 section-padding fix bg-cover"
			<?php if ( $yachtly_why_bg_url ) : ?>
				style="background-image: url('<?php echo esc_url( $yachtly_why_bg_url ); ?>');"
			<?php endif; ?>
		>
			<div class="container">
				<?php if ( '' !== $yachtly_contents['why_subtitle'] || $yachtly_has_why_title ) : ?>
					<div class="sec-title text-center">
						<?php if ( '' !== $yachtly_contents['why_subtitle'] ) : ?>
							<span class="sub-title"><?php echo esc_html( $yachtly_contents['why_subtitle'] ); ?></span>
						<?php endif; ?>
						<?php if ( $yachtly_has_why_title ) : ?>
							<h2 id="yachtly-home-why-heading" class="title split-title">
								<?php if ( '' !== $yachtly_contents['why_title_accent'] ) : ?>
									<span><?php echo esc_html( $yachtly_contents['why_title_accent'] ); ?></span>
								<?php endif; ?>
								<?php echo esc_html( $yachtly_contents['why_title_rest'] ); ?>
							</h2>
						<?php endif; ?>
					</div>
				<?php endif; ?>

				<div class="row">
					<?php $yachtly_why_total = count( $yachtly_contents['why_items'] ); ?>
					<?php foreach ( $yachtly_contents['why_items'] as $yachtly_why_index => $yachtly_why_item ) : ?>
						<?php
						$yachtly_why_icon  = isset( $yachtly_why_item['icon'] ) ? (int) $yachtly_why_item['icon'] : 0;
						$yachtly_why_title = isset( $yachtly_why_item['title'] ) ? (string) $yachtly_why_item['title'] : '';
						$yachtly_why_text  = isset( $yachtly_why_item['text'] ) ? (string) $yachtly_why_item['text'] : '';
						$yachtly_block_cls = 'inner-block';
						if ( 0 === $yachtly_why_index ) {
							$yachtly_block_cls .= ' style-left-0';
						} elseif ( $yachtly_why_total - 1 === $yachtly_why_index ) {
							$yachtly_block_cls .= ' before-none';
						}
						?>
						<div class="col-xl-3 col-lg-4 col-md-6 col-sm-6">
							<div class="choose-us-block-two">
								<div class="<?php echo esc_attr( $yachtly_block_cls ); ?>">
									<?php if ( $yachtly_why_icon ) : ?>
										<div class="icon-block">
											<?php echo wp_get_attachment_image( $yachtly_why_icon, 'thumbnail', false, array( 'alt' => '' ) ); ?>
										</div>
									<?php endif; ?>
									<div class="content-block">
										<?php if ( '' !== $yachtly_why_title ) : ?>
											<h3 class="h4 title"><?php echo esc_html( $yachtly_why_title ); ?></h3>
										<?php endif; ?>
										<?php if ( '' !== $yachtly_why_text ) : ?>
											<div class="text"><?php echo esc_html( $yachtly_why_text ); ?></div>
										<?php endif; ?>
									</div>
								</div>
							</div>
						</div>
					<?php endforeach; ?>
				</div>
			</div>
		</div>
	</section>
<?php endif; ?>

<?php if ( $yachtly_contents['marquee_bg_image'] || ! empty( $yachtly_contents['marquee_items'] ) ) : ?>
	<?php $yachtly_marquee_bg_url = $yachtly_contents['marquee_bg_image'] ? wp_get_attachment_image_url( $yachtly_contents['marquee_bg_image'], 'yachtly-hero' ) : ''; ?>
	<div
		class="banner-image-2 bg-cover"
		aria-hidden="true"
		<?php if ( $yachtly_marquee_bg_url ) : ?>
			style="background-image: url('<?php echo esc_url( $yachtly_marquee_bg_url ); ?>');"
		<?php endif; ?>
	>
		<?php if ( ! empty( $yachtly_contents['marquee_items'] ) ) : ?>
			<div class="marquee-section">
				<div class="marquee">
					<?php for ( $yachtly_marquee_pass = 0; $yachtly_marquee_pass < 2; $yachtly_marquee_pass++ ) : ?>
						<div class="marquee-group">
							<?php foreach ( $yachtly_contents['marquee_items'] as $yachtly_marquee_row ) : ?>
								<?php $yachtly_word = isset( $yachtly_marquee_row['word'] ) ? (string) $yachtly_marquee_row['word'] : ''; ?>
								<?php if ( '' !== $yachtly_word ) : ?>
									<div class="text">
										<img src="<?php echo esc_url( yachtly_asset_url( 'assets/images/icons/star.png' ) ); ?>" alt="" width="24" height="24" loading="lazy">
										<?php echo esc_html( $yachtly_word ); ?>
									</div>
								<?php endif; ?>
							<?php endforeach; ?>
						</div>
					<?php endfor; ?>
				</div>
			</div>
		<?php endif; ?>
	</div>
<?php endif; ?>

<?php if ( ! empty( $yachtly_contents['pricing_plans'] ) ) : ?>
	<?php $yachtly_has_pricing_title = '' !== $yachtly_contents['pricing_title_accent'] || '' !== $yachtly_contents['pricing_title_rest']; ?>
	<section class="pricing-section fix section-padding" <?php echo $yachtly_has_pricing_title ? 'aria-labelledby="yachtly-home-pricing-heading"' : 'aria-label="' . esc_attr__( 'Pricing plans', 'yachtly' ) . '"'; ?>>
		<div class="container">
			<?php if ( '' !== $yachtly_contents['pricing_subtitle'] || $yachtly_has_pricing_title ) : ?>
				<div class="sec-title text-center">
					<?php if ( '' !== $yachtly_contents['pricing_subtitle'] ) : ?>
						<span class="sub-title"><?php echo esc_html( $yachtly_contents['pricing_subtitle'] ); ?></span>
					<?php endif; ?>
					<?php if ( $yachtly_has_pricing_title ) : ?>
						<h2 id="yachtly-home-pricing-heading" class="title split-title">
							<?php if ( '' !== $yachtly_contents['pricing_title_accent'] ) : ?>
								<span><?php echo esc_html( $yachtly_contents['pricing_title_accent'] ); ?></span>
							<?php endif; ?>
							<?php echo esc_html( $yachtly_contents['pricing_title_rest'] ); ?>
						</h2>
					<?php endif; ?>
				</div>
			<?php endif; ?>

			<div class="row">
				<?php foreach ( $yachtly_contents['pricing_plans'] as $yachtly_plan ) : ?>
					<?php
					$yachtly_plan_cat      = isset( $yachtly_plan['category'] ) ? (string) $yachtly_plan['category'] : '';
					$yachtly_plan_badge    = isset( $yachtly_plan['badge'] ) ? (string) $yachtly_plan['badge'] : '';
					$yachtly_plan_price    = isset( $yachtly_plan['price'] ) ? (string) $yachtly_plan['price'] : '';
					$yachtly_plan_caption  = isset( $yachtly_plan['caption'] ) ? (string) $yachtly_plan['caption'] : '';
					$yachtly_plan_savings  = isset( $yachtly_plan['savings'] ) ? (string) $yachtly_plan['savings'] : '';
					$yachtly_plan_featured = ! empty( $yachtly_plan['featured'] );
					$yachtly_plan_lines    = isset( $yachtly_plan['features'] ) ? array_filter( array_map( 'trim', explode( "\n", (string) $yachtly_plan['features'] ) ) ) : array();
					$yachtly_plan_button   = isset( $yachtly_plan['button'] ) && is_array( $yachtly_plan['button'] ) ? $yachtly_plan['button'] : array();
					?>
					<div class="col-xxl-4 col-xl-6 col-lg-6 col-md-6">
						<div class="pricing-block-one<?php echo $yachtly_plan_featured ? ' active' : ''; ?>">
							<div class="inner-box">
								<div class="card-content">
									<div class="price-header">
										<?php if ( '' !== $yachtly_plan_cat ) : ?>
											<div class="text"><?php echo esc_html( $yachtly_plan_cat ); ?></div>
										<?php endif; ?>
										<?php if ( '' !== $yachtly_plan_badge ) : ?>
											<h3 class="h5 plan-badge"><?php echo esc_html( $yachtly_plan_badge ); ?></h3>
										<?php endif; ?>
										<?php if ( '' !== $yachtly_plan_price ) : ?>
											<div class="price"><span><?php echo esc_html( $yachtly_plan_price ); ?></span></div>
										<?php endif; ?>
										<?php if ( '' !== $yachtly_plan_caption ) : ?>
											<div class="text-2"><?php echo esc_html( $yachtly_plan_caption ); ?></div>
										<?php endif; ?>
										<?php if ( '' !== $yachtly_plan_savings ) : ?>
											<div class="save-text"><?php echo esc_html( $yachtly_plan_savings ); ?></div>
										<?php endif; ?>
									</div>

									<div class="pricing-list-wrap">
										<?php if ( ! empty( $yachtly_plan_lines ) ) : ?>
											<ul class="pricing-list">
												<?php foreach ( $yachtly_plan_lines as $yachtly_feature_line ) : ?>
													<li>
														<i class="fa-solid fa-circle-check" aria-hidden="true"></i>
														<?php echo esc_html( $yachtly_feature_line ); ?>
													</li>
												<?php endforeach; ?>
											</ul>
										<?php endif; ?>

										<?php if ( ! empty( $yachtly_plan_button['url'] ) && ! empty( $yachtly_plan_button['title'] ) ) : ?>
											<div class="pricing-button">
												<?php yachtly_the_link( $yachtly_plan_button, 'btn-style-one w-100' ); ?>
											</div>
										<?php endif; ?>
									</div>
								</div>
							</div>
						</div>
					</div>
				<?php endforeach; ?>
			</div>

			<?php if ( ! empty( $yachtly_contents['pricing_guarantees'] ) ) : ?>
				<ul class="pricing-check-list">
					<?php foreach ( $yachtly_contents['pricing_guarantees'] as $yachtly_guarantee ) : ?>
						<?php $yachtly_guarantee_text = isset( $yachtly_guarantee['text'] ) ? (string) $yachtly_guarantee['text'] : ''; ?>
						<?php if ( '' !== $yachtly_guarantee_text ) : ?>
							<li>
								<i class="fa-solid fa-circle-check" aria-hidden="true"></i>
								<?php echo esc_html( $yachtly_guarantee_text ); ?>
							</li>
						<?php endif; ?>
					<?php endforeach; ?>
				</ul>
			<?php endif; ?>
		</div>
	</section>
<?php endif; ?>

<?php if ( ! empty( $yachtly_contents['amenities_items'] ) ) : ?>
	<?php $yachtly_has_amenities_title = '' !== $yachtly_contents['amenities_title_accent'] || '' !== $yachtly_contents['amenities_title_rest']; ?>
	<section class="feature-amenities-2 fix section-padding" <?php echo $yachtly_has_amenities_title ? 'aria-labelledby="yachtly-home-amenities-heading"' : 'aria-label="' . esc_attr__( 'Amenities', 'yachtly' ) . '"'; ?>>
		<?php if ( $yachtly_contents['amenities_image'] ) : ?>
			<div class="feature-amenities-image-two fix">
				<?php echo wp_get_attachment_image( $yachtly_contents['amenities_image'], 'yachtly-hero', false, array( 'alt' => '' ) ); ?>
			</div>
		<?php endif; ?>

		<?php if ( is_readable( YACHTLY_ASSETS_DIR . '/images/icons/shape1-1.png' ) ) : ?>
			<div class="shape1 d-none d-xxl-block" aria-hidden="true">
				<img src="<?php echo esc_url( yachtly_asset_url( 'assets/images/icons/shape1-1.png' ) ); ?>" alt="" width="140" height="140" loading="lazy">
			</div>
		<?php endif; ?>

		<div class="container">
			<div class="row g-4 justify-content-between align-items-center">
				<div class="col-lg-5"></div>
				<div class="col-lg-6">
					<div class="feature-amenities-list-two">
						<?php if ( '' !== $yachtly_contents['amenities_subtitle'] || $yachtly_has_amenities_title ) : ?>
							<div class="sec-title">
								<?php if ( '' !== $yachtly_contents['amenities_subtitle'] ) : ?>
									<span class="sub-title"><?php echo esc_html( $yachtly_contents['amenities_subtitle'] ); ?></span>
								<?php endif; ?>
								<?php if ( $yachtly_has_amenities_title ) : ?>
									<h2 id="yachtly-home-amenities-heading" class="title split-title text-white">
										<?php if ( '' !== $yachtly_contents['amenities_title_accent'] ) : ?>
											<span><?php echo esc_html( $yachtly_contents['amenities_title_accent'] ); ?></span>
										<?php endif; ?>
										<?php echo esc_html( $yachtly_contents['amenities_title_rest'] ); ?>
									</h2>
								<?php endif; ?>
							</div>
						<?php endif; ?>

						<?php $yachtly_amenities_total = count( $yachtly_contents['amenities_items'] ); ?>
						<?php foreach ( $yachtly_contents['amenities_items'] as $yachtly_amenity_index => $yachtly_amenity ) : ?>
							<?php
							$yachtly_amenity_icon  = isset( $yachtly_amenity['icon'] ) ? (int) $yachtly_amenity['icon'] : 0;
							$yachtly_amenity_title = isset( $yachtly_amenity['title'] ) ? (string) $yachtly_amenity['title'] : '';
							$yachtly_amenity_link  = isset( $yachtly_amenity['link'] ) && is_array( $yachtly_amenity['link'] ) ? $yachtly_amenity['link'] : array();
							?>
							<div class="inner-box<?php echo ( $yachtly_amenities_total - 1 === $yachtly_amenity_index ) ? ' mb-style-0' : ''; ?>">
								<div class="icon-box">
									<?php if ( $yachtly_amenity_icon ) : ?>
										<div class="icon">
											<?php echo wp_get_attachment_image( $yachtly_amenity_icon, 'thumbnail', false, array( 'alt' => '' ) ); ?>
										</div>
									<?php endif; ?>
									<?php if ( '' !== $yachtly_amenity_title ) : ?>
										<h3 class="h4 title"><?php echo esc_html( $yachtly_amenity_title ); ?></h3>
									<?php endif; ?>
								</div>

								<?php if ( ! empty( $yachtly_amenity_link['url'] ) ) : ?>
									<?php
									$yachtly_amenity_label   = ! empty( $yachtly_amenity_link['title'] )
										? (string) $yachtly_amenity_link['title']
										: ( '' !== $yachtly_amenity_title ? $yachtly_amenity_title : __( 'Explore amenity', 'yachtly' ) );
									$yachtly_amenity_new_tab = isset( $yachtly_amenity_link['target'] ) && '_blank' === $yachtly_amenity_link['target'];
									if ( $yachtly_amenity_new_tab ) {
										$yachtly_amenity_label .= ' ' . __( '(opens in a new tab)', 'yachtly' );
									}
									?>
									<a
										href="<?php echo esc_url( $yachtly_amenity_link['url'] ); ?>"
										class="arrow-icon"
										aria-label="<?php echo esc_attr( $yachtly_amenity_label ); ?>"
										<?php echo $yachtly_amenity_new_tab ? ' target="_blank" rel="noopener noreferrer"' : ''; ?>
									>
										<i class="fa-regular fa-arrow-right" aria-hidden="true"></i>
									</a>
								<?php endif; ?>
							</div>
						<?php endforeach; ?>
					</div>
				</div>
			</div>
		</div>
	</section>
<?php endif; ?>

<?php if ( ! empty( $yachtly_collections['crew'] ) ) : ?>
	<?php $yachtly_has_crew_title = '' !== $yachtly_contents['crew_title_accent'] || '' !== $yachtly_contents['crew_title_rest']; ?>
	<section class="team-section fix section-padding pb-0" <?php echo $yachtly_has_crew_title ? 'aria-labelledby="yachtly-home-crew-heading"' : 'aria-label="' . esc_attr__( 'Cabin crew', 'yachtly' ) . '"'; ?>>
		<div class="container">
			<?php if ( '' !== $yachtly_contents['crew_subtitle'] || $yachtly_has_crew_title ) : ?>
				<div class="sec-title text-center">
					<?php if ( '' !== $yachtly_contents['crew_subtitle'] ) : ?>
						<span class="sub-title"><?php echo esc_html( $yachtly_contents['crew_subtitle'] ); ?></span>
					<?php endif; ?>
					<?php if ( $yachtly_has_crew_title ) : ?>
						<h2 id="yachtly-home-crew-heading" class="title split-title">
							<?php if ( '' !== $yachtly_contents['crew_title_accent'] ) : ?>
								<span><?php echo esc_html( $yachtly_contents['crew_title_accent'] ); ?></span>
							<?php endif; ?>
							<?php echo esc_html( $yachtly_contents['crew_title_rest'] ); ?>
						</h2>
					<?php endif; ?>
				</div>
			<?php endif; ?>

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
									<?php
									$yachtly_member_links = array_filter( $yachtly_member['socials'] );
									?>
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

			<?php if ( '' !== $yachtly_contents['crew_cta_text'] || ! empty( $yachtly_contents['crew_cta_link']['url'] ) ) : ?>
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
						<?php if ( ! empty( $yachtly_contents['crew_cta_link']['url'] ) && ! empty( $yachtly_contents['crew_cta_link']['title'] ) ) : ?>
							<?php yachtly_the_link( $yachtly_contents['crew_cta_link'] ); ?>
						<?php endif; ?>
					</p>
				</div>
			<?php endif; ?>
		</div>
	</section>
<?php endif; ?>

<?php if ( ! empty( $yachtly_contents['gallery_items'] ) ) : ?>
	<?php $yachtly_gallery_chunks = array_chunk( $yachtly_contents['gallery_items'], 3 ); ?>
	<section class="gallery-section fix section-padding" aria-label="<?php esc_attr_e( 'Yacht Gallery', 'yachtly' ); ?>">
		<div class="row g-3">
			<?php foreach ( $yachtly_gallery_chunks as $yachtly_gallery_group ) : ?>
				<div class="col-lg-6">
					<div class="row g-3">
						<?php if ( isset( $yachtly_gallery_group[0] ) && ! empty( $yachtly_gallery_group[0]['image'] ) ) : ?>
							<?php
							$yachtly_gal_first_img  = (int) $yachtly_gallery_group[0]['image'];
							$yachtly_gal_first_link = isset( $yachtly_gallery_group[0]['link'] ) && is_array( $yachtly_gallery_group[0]['link'] ) ? $yachtly_gallery_group[0]['link'] : array();
							?>
							<div class="col-lg-7 col-md-6">
								<div class="gallery-block-two">
									<div class="inner-block">
										<div class="image-block">
											<?php echo wp_get_attachment_image( $yachtly_gal_first_img, 'yachtly-card' ); ?>
											<?php if ( ! empty( $yachtly_gal_first_link['url'] ) ) : ?>
												<a
													href="<?php echo esc_url( $yachtly_gal_first_link['url'] ); ?>"
													class="icon"
													target="_blank"
													rel="noopener noreferrer"
													aria-label="<?php esc_attr_e( 'View gallery photo on Instagram (opens in a new tab)', 'yachtly' ); ?>"
												>
													<i class="fa-brands fa-instagram" aria-hidden="true"></i>
												</a>
											<?php endif; ?>
										</div>
									</div>
								</div>
							</div>
						<?php endif; ?>

						<?php if ( isset( $yachtly_gallery_group[1] ) || isset( $yachtly_gallery_group[2] ) ) : ?>
							<div class="col-lg-5 col-md-6">
								<?php for ( $yachtly_sub_idx = 1; $yachtly_sub_idx <= 2; $yachtly_sub_idx++ ) : ?>
									<?php if ( isset( $yachtly_gallery_group[ $yachtly_sub_idx ] ) && ! empty( $yachtly_gallery_group[ $yachtly_sub_idx ]['image'] ) ) : ?>
										<?php
										$yachtly_gal_sub_img  = (int) $yachtly_gallery_group[ $yachtly_sub_idx ]['image'];
										$yachtly_gal_sub_link = isset( $yachtly_gallery_group[ $yachtly_sub_idx ]['link'] ) && is_array( $yachtly_gallery_group[ $yachtly_sub_idx ]['link'] ) ? $yachtly_gallery_group[ $yachtly_sub_idx ]['link'] : array();
										?>
										<div class="gallery-block-two">
											<div class="inner-block<?php echo 2 === $yachtly_sub_idx ? ' style-margin' : ''; ?>">
												<div class="image-block height-add">
													<?php echo wp_get_attachment_image( $yachtly_gal_sub_img, 'yachtly-card' ); ?>
													<?php if ( ! empty( $yachtly_gal_sub_link['url'] ) ) : ?>
														<a
															href="<?php echo esc_url( $yachtly_gal_sub_link['url'] ); ?>"
															class="icon"
															target="_blank"
															rel="noopener noreferrer"
															aria-label="<?php esc_attr_e( 'View gallery photo on Instagram (opens in a new tab)', 'yachtly' ); ?>"
														>
															<i class="fa-brands fa-instagram" aria-hidden="true"></i>
														</a>
													<?php endif; ?>
												</div>
											</div>
										</div>
									<?php endif; ?>
								<?php endfor; ?>
							</div>
						<?php endif; ?>
					</div>
				</div>
			<?php endforeach; ?>
		</div>
	</section>
<?php endif; ?>

<?php if ( ! empty( $yachtly_contents['brands_items'] ) ) : ?>
	<section class="brand-section-2 section-padding pt-0" aria-label="<?php esc_attr_e( 'Partner Brands', 'yachtly' ); ?>">
		<div class="container">
			<?php if ( '' !== $yachtly_contents['brands_title'] ) : ?>
				<p class="brand-text"><?php echo esc_html( $yachtly_contents['brands_title'] ); ?></p>
			<?php endif; ?>

			<div class="swiper brand-slider-2">
				<div class="swiper-wrapper">
					<?php foreach ( $yachtly_contents['brands_items'] as $yachtly_brand_item ) : ?>
						<?php $yachtly_brand_logo_id = isset( $yachtly_brand_item['logo'] ) ? (int) $yachtly_brand_item['logo'] : 0; ?>
						<?php if ( $yachtly_brand_logo_id ) : ?>
							<div class="swiper-slide">
								<div class="brand-box-1">
									<span class="brand-img-1">
										<?php echo wp_get_attachment_image( $yachtly_brand_logo_id, 'medium' ); ?>
									</span>
									<span class="brand-img-1" aria-hidden="true">
										<?php echo wp_get_attachment_image( $yachtly_brand_logo_id, 'medium', false, array( 'alt' => '' ) ); ?>
									</span>
								</div>
							</div>
						<?php endif; ?>
					<?php endforeach; ?>
				</div>
			</div>
		</div>
	</section>
<?php endif; ?>

<?php if ( ! empty( $yachtly_collections['testimonials'] ) ) : ?>
	<?php $yachtly_has_testimonials_title = '' !== $yachtly_contents['testimonials_title_accent'] || '' !== $yachtly_contents['testimonials_title_rest']; ?>
	<section class="testimonial-section fix pt-0 section-padding" <?php echo $yachtly_has_testimonials_title ? 'aria-labelledby="yachtly-home-testimonials-heading"' : 'aria-label="' . esc_attr__( 'Testimonials', 'yachtly' ) . '"'; ?>>
		<div class="container">
			<div class="row justify-content-between">
				<div class="col-xxl-5 col-xl-6 col-lg-6">
					<div class="tetsimonial-image-items">
						<?php if ( '' !== $yachtly_contents['testimonials_rating'] || '' !== $yachtly_contents['testimonials_rating_note'] ) : ?>
							<div class="testi-ratting">
								<div class="rattings">
									<?php if ( '' !== $yachtly_contents['testimonials_rating'] ) : ?>
										<div class="h2 ratting-count"><?php echo esc_html( $yachtly_contents['testimonials_rating'] ); ?></div>
									<?php endif; ?>
									<div class="star" aria-hidden="true">
										<i class="fa-solid fa-star"></i>
										<i class="fa-solid fa-star"></i>
										<i class="fa-solid fa-star"></i>
										<i class="fa-solid fa-star"></i>
										<i class="fa-solid fa-star"></i>
									</div>
								</div>
								<div class="testi-line" aria-hidden="true"></div>
								<?php if ( '' !== $yachtly_contents['testimonials_rating_note'] ) : ?>
									<p><?php echo nl2br( esc_html( $yachtly_contents['testimonials_rating_note'] ) ); ?></p>
								<?php endif; ?>
							</div>
						<?php endif; ?>

						<?php if ( $yachtly_contents['testimonials_image'] ) : ?>
							<div class="thumb fix">
								<?php echo wp_get_attachment_image( $yachtly_contents['testimonials_image'], 'yachtly-card', false, array( 'alt' => '' ) ); ?>
							</div>
						<?php endif; ?>
					</div>
				</div>

				<div class="col-xxl-6 col-xl-6 col-lg-6">
					<?php if ( '' !== $yachtly_contents['testimonials_subtitle'] || $yachtly_has_testimonials_title ) : ?>
						<div class="sec-title">
							<?php if ( '' !== $yachtly_contents['testimonials_subtitle'] ) : ?>
								<span class="sub-title"><?php echo esc_html( $yachtly_contents['testimonials_subtitle'] ); ?></span>
							<?php endif; ?>
							<?php if ( $yachtly_has_testimonials_title ) : ?>
								<h2 id="yachtly-home-testimonials-heading" class="h2 title split-title">
									<?php if ( '' !== $yachtly_contents['testimonials_title_accent'] ) : ?>
										<span><?php echo esc_html( $yachtly_contents['testimonials_title_accent'] ); ?></span>
									<?php endif; ?>
									<?php echo esc_html( $yachtly_contents['testimonials_title_rest'] ); ?>
								</h2>
							<?php endif; ?>
						</div>
					<?php endif; ?>

					<div class="testimonial-area-one">
						<div class="swiper testimonial-slider">
							<div class="swiper-wrapper">
								<?php foreach ( $yachtly_collections['testimonials'] as $yachtly_testimonial ) : ?>
									<div class="swiper-slide">
										<div class="testimonial-block-one">
											<div class="inner-box">
												<div class="quote-icon" aria-hidden="true">
													<img src="<?php echo esc_url( yachtly_asset_url( 'assets/images/icons/quote-icon-1-1.png' ) ); ?>" alt="" width="40" height="32" loading="lazy">
												</div>
												<?php if ( '' !== $yachtly_testimonial['quote'] ) : ?>
													<blockquote class="text">
														<?php echo esc_html( $yachtly_testimonial['quote'] ); ?>
													</blockquote>
												<?php endif; ?>
												<div class="infu">
													<?php if ( $yachtly_testimonial['avatar_id'] ) : ?>
														<div class="image">
															<?php echo wp_get_attachment_image( $yachtly_testimonial['avatar_id'], 'yachtly-thumbnail', false, array( 'alt' => '' ) ); ?>
														</div>
													<?php endif; ?>
													<div class="name-info">
														<div class="h5 name"><?php echo esc_html( $yachtly_testimonial['author_name'] ); ?></div>
														<?php if ( '' !== $yachtly_testimonial['author_role'] ) : ?>
															<span><?php echo esc_html( $yachtly_testimonial['author_role'] ); ?></span>
														<?php endif; ?>
													</div>
												</div>
											</div>
										</div>
									</div>
								<?php endforeach; ?>
							</div>
						</div>

						<div class="array-button">
							<button type="button" class="array-prev" aria-label="<?php esc_attr_e( 'Previous testimonial', 'yachtly' ); ?>">
								<i class="fa-solid fa-chevron-left" aria-hidden="true"></i>
							</button>
							<button type="button" class="array-next" aria-label="<?php esc_attr_e( 'Next testimonial', 'yachtly' ); ?>">
								<i class="fa-solid fa-chevron-right" aria-hidden="true"></i>
							</button>
						</div>
					</div>
				</div>
			</div>
		</div>
	</section>
<?php endif; ?>

<?php
$yachtly_has_booking_title = '' !== $yachtly_contents['booking_title_accent'] || '' !== $yachtly_contents['booking_title_rest'];
if ( $yachtly_has_booking_title || '' !== $yachtly_contents['booking_form_shortcode'] ) :
	$yachtly_booking_phone_href = yachtly_phone_href( $yachtly_contents['booking_phone'] );
	?>
	<section class="contact-section-new p-relative z-index-9 contact-bg section-padding"<?php echo $yachtly_has_booking_title ? ' aria-labelledby="yachtly-home-booking-heading"' : ''; ?>>
		<?php if ( $yachtly_contents['booking_image'] ) : ?>
			<div class="contact-image">
				<?php echo wp_get_attachment_image( $yachtly_contents['booking_image'], 'yachtly-hero', false, array( 'alt' => '' ) ); ?>
			</div>
		<?php endif; ?>

		<?php if ( '' !== $yachtly_contents['booking_watermark'] ) : ?>
			<div class="get-in-text2 get-text" aria-hidden="true">
				<?php echo esc_html( $yachtly_contents['booking_watermark'] ); ?>
			</div>
		<?php endif; ?>

		<div class="container">
			<div class="row g-4 justify-content-between">
				<div class="col-lg-6">
					<div class="contact-info-1">
						<div class="sec-title">
							<?php if ( '' !== $yachtly_contents['booking_subtitle'] ) : ?>
								<span class="sub-title"><?php echo esc_html( $yachtly_contents['booking_subtitle'] ); ?></span>
							<?php endif; ?>
							<?php if ( $yachtly_has_booking_title ) : ?>
								<h2 id="yachtly-home-booking-heading" class="title split-title text-white">
									<?php if ( '' !== $yachtly_contents['booking_title_accent'] ) : ?>
										<span><?php echo esc_html( $yachtly_contents['booking_title_accent'] ); ?></span>
									<?php endif; ?>
									<?php echo esc_html( $yachtly_contents['booking_title_rest'] ); ?>
								</h2>
							<?php endif; ?>
						</div>

						<?php if ( '' !== $yachtly_contents['booking_office_address'] || '' !== $yachtly_contents['booking_phone'] || '' !== $yachtly_contents['booking_email'] ) : ?>
							<ul class="contact-list">
								<?php if ( '' !== $yachtly_contents['booking_office_address'] ) : ?>
									<li>
										<div class="icon" aria-hidden="true">
											<img src="<?php echo esc_url( yachtly_asset_url( 'assets/images/icons/location.png' ) ); ?>" alt="" width="24" height="24" loading="lazy">
										</div>
										<div class="contact-text">
											<?php if ( '' !== $yachtly_contents['booking_office_label'] ) : ?>
												<h3 class="h5 info-title"><?php echo esc_html( $yachtly_contents['booking_office_label'] ); ?></h3>
											<?php endif; ?>
											<div class="text">
												<?php echo nl2br( esc_html( $yachtly_contents['booking_office_address'] ) ); ?>
											</div>
										</div>
									</li>
								<?php endif; ?>

								<?php if ( '' !== $yachtly_contents['booking_phone'] || '' !== $yachtly_contents['booking_email'] ) : ?>
									<li>
										<div class="icon" aria-hidden="true">
											<img src="<?php echo esc_url( yachtly_asset_url( 'assets/images/icons/email.png' ) ); ?>" alt="" width="24" height="24" loading="lazy">
										</div>
										<div class="contact-text">
											<?php if ( '' !== $yachtly_contents['booking_contact_label'] ) : ?>
												<h3 class="h5 info-title"><?php echo esc_html( $yachtly_contents['booking_contact_label'] ); ?></h3>
											<?php endif; ?>
											<?php if ( '' !== $yachtly_contents['booking_phone'] && '' !== $yachtly_booking_phone_href ) : ?>
												<a href="<?php echo esc_url( $yachtly_booking_phone_href ); ?>">
													<?php
													printf(
														/* translators: %s: phone number. */
														esc_html__( 'Phone: %s', 'yachtly' ),
														esc_html( $yachtly_contents['booking_phone'] )
													);
													?>
												</a>
												<br class="d-block">
											<?php endif; ?>
											<?php if ( '' !== $yachtly_contents['booking_email'] ) : ?>
												<a href="<?php echo esc_url( 'mailto:' . $yachtly_contents['booking_email'] ); ?>">
													<?php
													printf(
														/* translators: %s: email address. */
														esc_html__( 'Email: %s', 'yachtly' ),
														esc_html( $yachtly_contents['booking_email'] )
													);
													?>
												</a>
											<?php endif; ?>
										</div>
									</li>
								<?php endif; ?>
							</ul>
						<?php endif; ?>
					</div>
				</div>

				<?php if ( '' !== $yachtly_contents['booking_form_shortcode'] && shortcode_exists( 'contact-form-7' ) ) : ?>
					<div class="col-lg-6">
						<div class="contact-box-1">
							<?php if ( '' !== $yachtly_contents['booking_form_title'] ) : ?>
								<h3 class="char-animation title2"><?php echo esc_html( $yachtly_contents['booking_form_title'] ); ?></h3>
							<?php endif; ?>
							<?php
							// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Contact Form 7 shortcode validated via AdminCustomizer::sanitize_cf7_shortcode() in Homepage::get_contents().
							echo do_shortcode( $yachtly_contents['booking_form_shortcode'] );
							?>
						</div>
					</div>
				<?php endif; ?>
			</div>
		</div>
	</section>
<?php endif; ?>

<?php if ( ! empty( $yachtly_collections['posts'] ) ) : ?>
	<?php $yachtly_has_news_title = '' !== $yachtly_contents['news_title_accent'] || '' !== $yachtly_contents['news_title_rest']; ?>
	<section class="news-section fix section-padding" <?php echo $yachtly_has_news_title ? 'aria-labelledby="yachtly-home-news-heading"' : 'aria-label="' . esc_attr__( 'Latest news', 'yachtly' ) . '"'; ?>>
		<div class="container">
			<div class="row g-4 sec-title justify-content-between align-items-end text-center text-lg-start">
				<div class="col-lg-6">
					<?php if ( '' !== $yachtly_contents['news_subtitle'] ) : ?>
						<span class="sub-title"><?php echo esc_html( $yachtly_contents['news_subtitle'] ); ?></span>
					<?php endif; ?>
					<?php if ( $yachtly_has_news_title ) : ?>
						<h2 id="yachtly-home-news-heading" class="title split-title">
							<?php if ( '' !== $yachtly_contents['news_title_accent'] ) : ?>
								<span><?php echo esc_html( $yachtly_contents['news_title_accent'] ); ?></span>
							<?php endif; ?>
							<?php echo esc_html( $yachtly_contents['news_title_rest'] ); ?>
						</h2>
					<?php endif; ?>
				</div>

				<?php if ( ! empty( $yachtly_contents['news_cta']['url'] ) && ! empty( $yachtly_contents['news_cta']['title'] ) ) : ?>
					<?php $yachtly_news_new_tab = isset( $yachtly_contents['news_cta']['target'] ) && '_blank' === $yachtly_contents['news_cta']['target']; ?>
					<div class="col-lg-4 text-center text-lg-end">
						<a
							href="<?php echo esc_url( $yachtly_contents['news_cta']['url'] ); ?>"
							class="btn-style-two"
							<?php echo $yachtly_news_new_tab ? ' target="_blank" rel="noopener noreferrer"' : ''; ?>
						>
							<span class="btn-arrow-left" aria-hidden="true"><i class="fa-regular fa-arrow-right"></i></span>
							<span class="btn-title">
								<?php echo esc_html( $yachtly_contents['news_cta']['title'] ); ?>
								<?php if ( $yachtly_news_new_tab ) : ?>
									<span class="screen-reader-text"> <?php esc_html_e( '(opens in a new tab)', 'yachtly' ); ?></span>
								<?php endif; ?>
							</span>
							<span class="btn-arrow-right" aria-hidden="true"><i class="fa-regular fa-arrow-right"></i></span>
						</a>
					</div>
				<?php endif; ?>
			</div>

			<div class="row">
				<?php foreach ( $yachtly_collections['posts'] as $yachtly_article ) : ?>
					<div class="col-xl-4 col-lg-6 col-md-6">
						<article class="news-block-one">
							<div class="inner-block">
								<?php if ( $yachtly_article['image_id'] ) : ?>
									<div class="image-block">
										<?php echo wp_get_attachment_image( $yachtly_article['image_id'], 'yachtly-card', false, array( 'alt' => '' ) ); ?>
									</div>
								<?php endif; ?>

								<div class="content-block">
									<ul class="news-tag">
										<?php if ( '' !== $yachtly_article['category_name'] && '' !== $yachtly_article['category_url'] ) : ?>
											<li>
												<a href="<?php echo esc_url( $yachtly_article['category_url'] ); ?>">
													<?php echo esc_html( $yachtly_article['category_name'] ); ?>
												</a>
											</li>
											<li aria-hidden="true">
												<div class="square-box"></div>
											</li>
										<?php endif; ?>
										<li>
											<time datetime="<?php echo esc_attr( $yachtly_article['date_iso'] ); ?>">
												<?php echo esc_html( $yachtly_article['date'] ); ?>
											</time>
										</li>
									</ul>

									<h3 class="h4 title">
										<a href="<?php echo esc_url( $yachtly_article['url'] ); ?>">
											<?php echo esc_html( $yachtly_article['title'] ); ?>
										</a>
									</h3>

									<a href="<?php echo esc_url( $yachtly_article['url'] ); ?>" class="read-more-btn">
										<span class="arrow-left" aria-hidden="true"><i class="fa-regular fa-arrow-right"></i></span>
										<span class="btn-title">
											<?php esc_html_e( 'Read More', 'yachtly' ); ?>
											<span class="screen-reader-text">
												<?php
												printf(
													/* translators: %s: blog post title. */
													esc_html_x( 'about %s', 'article link suffix', 'yachtly' ),
													esc_html( $yachtly_article['title'] )
												);
												?>
											</span>
										</span>
										<span class="arrow-right" aria-hidden="true"><i class="fa-regular fa-arrow-right"></i></span>
									</a>
								</div>
							</div>
						</article>
					</div>
				<?php endforeach; ?>
			</div>
		</div>
	</section>
<?php endif; ?>
