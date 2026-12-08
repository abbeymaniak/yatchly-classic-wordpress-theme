<?php
/**
 * Theme footer.
 *
 * @package Yachtly
 */

defined( 'ABSPATH' ) || exit;

$yachtly_footer_logo      = (int) yachtly_mod( 'yachtly_footer_logo' );
$yachtly_footer_bg        = (int) yachtly_mod( 'yachtly_footer_bg_image' );
$yachtly_newsletter_title = (string) yachtly_mod( 'yachtly_footer_newsletter_title' );
$yachtly_newsletter_code  = \Yachtly\Core\AdminCustomizer::sanitize_cf7_shortcode( yachtly_mod( 'yachtly_footer_newsletter_shortcode' ) );
$yachtly_newsletter_note  = (string) yachtly_mod( 'yachtly_footer_newsletter_note' );
$yachtly_col1_title       = (string) yachtly_mod( 'yachtly_footer_col1_title' );
$yachtly_col2_title       = (string) yachtly_mod( 'yachtly_footer_col2_title' );
$yachtly_contact_heading  = (string) yachtly_mod( 'yachtly_contact_heading' );
$yachtly_address          = (string) yachtly_mod( 'yachtly_contact_address' );
$yachtly_email            = (string) yachtly_mod( 'yachtly_contact_email' );
$yachtly_phone            = (string) yachtly_mod( 'yachtly_contact_phone' );
$yachtly_phone_href       = yachtly_phone_href( $yachtly_phone );
$yachtly_copyright        = (string) yachtly_mod( 'yachtly_footer_copyright' );
$yachtly_wordmark         = (string) yachtly_mod( 'yachtly_footer_brand_wordmark' );
?>
	<footer class="footer-section-2 fix">
		<div class="footer-area-2 fix">
			<?php if ( is_readable( YACHTLY_ASSETS_DIR . '/images/footer-shape1.png' ) ) : ?>
				<div class="footer-shape-1 d-none d-xxl-block" aria-hidden="true">
					<img
						src="<?php echo esc_url( yachtly_asset_url( 'assets/images/footer-shape1.png' ) ); ?>"
						alt=""
						width="180"
						height="180"
						loading="lazy"
					>
				</div>
			<?php endif; ?>

			<?php if ( is_readable( YACHTLY_ASSETS_DIR . '/images/footer-shape2.png' ) ) : ?>
				<div class="footer-shape-2 d-none d-xxl-block" aria-hidden="true">
					<img
						src="<?php echo esc_url( yachtly_asset_url( 'assets/images/footer-shape2.png' ) ); ?>"
						alt=""
						width="180"
						height="180"
						loading="lazy"
					>
				</div>
			<?php endif; ?>

			<?php if ( $yachtly_footer_bg ) : ?>
				<div class="position-absolute w-100 h-100 top-0 start-0 z-0" aria-hidden="true">
					<?php
					echo wp_get_attachment_image(
						$yachtly_footer_bg,
						'yachtly-hero',
						false,
						array(
							'class'   => 'footer-bg-media',
							'alt'     => '',
							'loading' => 'lazy',
						)
					);
					?>
				</div>
			<?php endif; ?>

			<div class="container">
				<div class="row">
					<div class="col-xl-5 col-lg-5">
						<div class="footer-colume-two">
							<a href="<?php echo esc_url( yachtly_home_url() ); ?>" class="footer-logo" rel="home">
								<?php if ( $yachtly_footer_logo ) : ?>
									<?php
									echo wp_get_attachment_image(
										$yachtly_footer_logo,
										'medium',
										false,
										array(
											'alt'     => get_bloginfo( 'name' ),
											'loading' => 'lazy',
										)
									);
									?>
								<?php else : ?>
									<span><?php echo esc_html( get_bloginfo( 'name' ) ); ?></span>
								<?php endif; ?>
							</a>

							<div class="footer-form-content">
								<?php if ( '' !== $yachtly_newsletter_title ) : ?>
									<div class="title h3">
										<?php echo nl2br( esc_html( $yachtly_newsletter_title ) ); ?>
									</div>
								<?php endif; ?>

								<?php if ( '' !== $yachtly_newsletter_code && shortcode_exists( 'contact-form-7' ) ) : ?>
									<?php
									// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Contact Form 7 shortcode output validated by AdminCustomizer::sanitize_cf7_shortcode().
									echo do_shortcode( $yachtly_newsletter_code );
									?>
								<?php endif; ?>

								<?php if ( '' !== $yachtly_newsletter_note ) : ?>
									<div class="lebel-text">
										<?php echo esc_html( $yachtly_newsletter_note ); ?>
									</div>
								<?php endif; ?>

								<?php
								get_template_part(
									YACHTLY_PARTIALS . '/_social-links',
									null,
									array(
										'wrapper_tag'   => 'div',
										'wrapper_class' => 'social-icon',
									)
								);
								?>
							</div>
						</div>
					</div>

					<div class="col-xl-7 col-lg-7">
						<div class="footer-widget-wrapper-two">
							<div class="row g-4">
								<?php if ( has_nav_menu( 'footer-company' ) ) : ?>
									<div class="col-xl-3 col-lg-6 col-md-6 col-sm-6">
										<div class="footer-widget-items">
											<?php if ( '' !== $yachtly_col1_title ) : ?>
												<div class="widget-head">
													<h2 class="widget-title h5 yachtly-footer-col1-title">
														<?php echo esc_html( $yachtly_col1_title ); ?>
													</h2>
												</div>
											<?php endif; ?>
											<?php
											wp_nav_menu(
												array(
													'theme_location'       => 'footer-company',
													'container'            => 'nav',
													'container_aria_label' => '' !== $yachtly_col1_title ? $yachtly_col1_title : __( 'Company links', 'yachtly' ),
													'menu_class'           => 'list-area',
													'depth'                => 1,
													'fallback_cb'          => false,
												)
											);
											?>
										</div>
									</div>
								<?php endif; ?>

								<?php if ( has_nav_menu( 'footer-yachts' ) ) : ?>
									<div class="col-xl-4 col-lg-6 col-md-6 col-sm-6 ps-xl-4">
										<div class="footer-widget-items">
											<?php if ( '' !== $yachtly_col2_title ) : ?>
												<div class="widget-head">
													<h2 class="widget-title h5 yachtly-footer-col2-title">
														<?php echo esc_html( $yachtly_col2_title ); ?>
													</h2>
												</div>
											<?php endif; ?>
											<?php
											wp_nav_menu(
												array(
													'theme_location'       => 'footer-yachts',
													'container'            => 'nav',
													'container_aria_label' => '' !== $yachtly_col2_title ? $yachtly_col2_title : __( 'Yacht types', 'yachtly' ),
													'menu_class'           => 'list-area',
													'depth'                => 1,
													'fallback_cb'          => false,
												)
											);
											?>
										</div>
									</div>
								<?php endif; ?>

								<?php if ( $yachtly_address || $yachtly_email || $yachtly_phone ) : ?>
									<div class="col-xl-5 col-lg-6 col-md-6 col-sm-6 ps-xl-5">
										<div class="footer-widget-items">
											<?php if ( '' !== $yachtly_contact_heading ) : ?>
												<div class="widget-head">
													<h2 class="widget-title h5 yachtly-footer-contact-title">
														<?php echo esc_html( $yachtly_contact_heading ); ?>
													</h2>
												</div>
											<?php endif; ?>
											<ul class="user-links">
												<?php if ( '' !== $yachtly_address ) : ?>
													<li><?php echo nl2br( esc_html( $yachtly_address ) ); ?></li>
												<?php endif; ?>
												<?php if ( '' !== $yachtly_email ) : ?>
													<li>
														<a href="<?php echo esc_url( 'mailto:' . $yachtly_email ); ?>">
															<?php echo esc_html( $yachtly_email ); ?>
														</a>
													</li>
												<?php endif; ?>
												<?php if ( '' !== $yachtly_phone && '' !== $yachtly_phone_href ) : ?>
													<li>
														<div class="h6 text-white">
															<a href="<?php echo esc_url( $yachtly_phone_href ); ?>">
																<?php echo esc_html( $yachtly_phone ); ?>
															</a>
														</div>
													</li>
												<?php endif; ?>
											</ul>
										</div>
									</div>
								<?php endif; ?>
							</div>
						</div>
					</div>
				</div>

				<div class="footer-bottom-two">
					<div class="container">
						<div class="footer-bottom-wrapper">
							<?php if ( '' !== $yachtly_copyright ) : ?>
								<p class="yachtly-footer-copyright">
									<?php echo esc_html( $yachtly_copyright ); ?>
								</p>
							<?php endif; ?>

							<?php
							if ( has_nav_menu( 'footer-legal' ) ) {
								wp_nav_menu(
									array(
										'theme_location' => 'footer-legal',
										'container'      => 'nav',
										'container_aria_label' => __( 'Legal links', 'yachtly' ),
										'menu_class'     => 'footer-list',
										'depth'          => 1,
										'fallback_cb'    => false,
									)
								);
							}
							?>
						</div>
					</div>
				</div>
			</div>

			<?php if ( '' !== $yachtly_wordmark ) : ?>
				<div class="text-center yachtly-title" aria-hidden="true">
					<div class="h2 title">
						<?php echo esc_html( $yachtly_wordmark ); ?>
					</div>
				</div>
			<?php endif; ?>
		</div>
	</footer>

	<button
		id="back-top"
		type="button"
		class="back-to-top"
		aria-label="<?php esc_attr_e( 'Back to top', 'yachtly' ); ?>"
	>
		<i class="fa-regular fa-arrow-up" aria-hidden="true"></i>
	</button>
</div>

<?php wp_footer(); ?>
</body>
</html>
