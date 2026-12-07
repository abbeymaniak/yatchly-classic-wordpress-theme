<?php
/**
 * Contact Us page template body converted from frontend/page-contact.html.
 *
 * @package Yachtly
 */

use Yachtly\Pages\Contact;

defined( 'ABSPATH' ) || exit;

$yachtly_contact_page = Contact::get_instance();
$yachtly_page_id      = get_queried_object_id();
$yachtly_protected    = $yachtly_page_id ? post_password_required( $yachtly_page_id ) : false;
$yachtly_contents     = $yachtly_protected ? array() : $yachtly_contact_page->get_contents( $yachtly_page_id );

$yachtly_page_title   = $yachtly_page_id ? trim( html_entity_decode( wp_strip_all_tags( get_the_title( $yachtly_page_id ) ), ENT_QUOTES, 'UTF-8' ) ) : '';
$yachtly_banner_title = ( ! $yachtly_protected && ! empty( $yachtly_contents['banner_title'] ) )
	? $yachtly_contents['banner_title']
	: ( '' !== $yachtly_page_title ? $yachtly_page_title : __( 'Contact Us', 'yachtly' ) );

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
	<section class="contact-details yachtly-contact-page" aria-label="<?php esc_attr_e( 'Protected content', 'yachtly' ); ?>">
		<div class="container">
			<div class="yachtly-prose">
				<?php echo get_the_password_form( $yachtly_page_id ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Core WordPress password form HTML. ?>
			</div>
		</div>
	</section>
	<?php
	return;
endif;

$yachtly_has_form_shortcode = '' !== $yachtly_contents['form_shortcode'] && shortcode_exists( 'contact-form-7' );
$yachtly_has_form_heading   = '' !== $yachtly_contents['form_heading'];
$yachtly_has_form_col       = $yachtly_has_form_shortcode;

$yachtly_has_phone   = '' !== $yachtly_contents['phone_number'];
$yachtly_has_email   = '' !== $yachtly_contents['email_address'];
$yachtly_has_address = '' !== $yachtly_contents['address_text'];
$yachtly_has_cards   = $yachtly_has_phone || $yachtly_has_email || $yachtly_has_address;

$yachtly_has_info_heading = '' !== $yachtly_contents['info_heading'];
$yachtly_has_info_intro   = '' !== $yachtly_contents['info_subtitle'] || $yachtly_has_info_heading || '' !== $yachtly_contents['info_text'];
$yachtly_has_info_col     = $yachtly_has_info_intro || $yachtly_has_cards;

$yachtly_has_details = $yachtly_has_form_col || $yachtly_has_info_col;
$yachtly_has_map     = '' !== $yachtly_contents['map_embed_url'];
$yachtly_has_empty   = '' !== $yachtly_contents['empty_text'];

$yachtly_card_heading_tag = $yachtly_has_info_heading ? 'h3' : 'h2';

if ( $yachtly_has_details ) :
	$yachtly_form_col_class = $yachtly_has_info_col ? 'col-xl-7 col-lg-6' : 'col-12';
	$yachtly_info_col_class = $yachtly_has_form_col ? 'col-xl-5 col-lg-6' : 'col-12';
	?>
	<section class="contact-details yachtly-contact-page" aria-label="<?php esc_attr_e( 'Contact details', 'yachtly' ); ?>">
		<div class="container">
			<div class="row gy-5 gx-lg-5">
				<?php if ( $yachtly_has_form_col ) : ?>
					<div class="<?php echo esc_attr( $yachtly_form_col_class ); ?>">
						<?php if ( '' !== $yachtly_contents['form_subtitle'] || $yachtly_has_form_heading ) : ?>
							<div class="sec-title">
								<?php if ( '' !== $yachtly_contents['form_subtitle'] ) : ?>
									<span class="sub-title before-none"><?php echo esc_html( $yachtly_contents['form_subtitle'] ); ?></span>
								<?php endif; ?>
								<?php if ( $yachtly_has_form_heading ) : ?>
									<h2><?php echo esc_html( $yachtly_contents['form_heading'] ); ?></h2>
								<?php endif; ?>
							</div>
						<?php endif; ?>

						<?php if ( $yachtly_has_form_shortcode ) : ?>
							<div class="yachtly-contact-form">
								<?php echo do_shortcode( $yachtly_contents['form_shortcode'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Validated CF7 shortcode output. ?>
							</div>
						<?php endif; ?>
					</div>
				<?php endif; ?>

				<?php if ( $yachtly_has_info_col ) : ?>
					<div class="<?php echo esc_attr( $yachtly_info_col_class ); ?>">
						<div class="contact-details__right">
							<?php if ( $yachtly_has_info_intro ) : ?>
								<div class="sec-title">
									<?php if ( '' !== $yachtly_contents['info_subtitle'] ) : ?>
										<span class="sub-title before-none"><?php echo esc_html( $yachtly_contents['info_subtitle'] ); ?></span>
									<?php endif; ?>
									<?php if ( $yachtly_has_info_heading ) : ?>
										<h2><?php echo esc_html( $yachtly_contents['info_heading'] ); ?></h2>
									<?php endif; ?>
									<?php if ( '' !== $yachtly_contents['info_text'] ) : ?>
										<p class="text"><?php echo nl2br( esc_html( $yachtly_contents['info_text'] ) ); ?></p>
									<?php endif; ?>
								</div>
							<?php endif; ?>

							<?php if ( $yachtly_has_cards ) : ?>
								<ul class="list-unstyled contact-details__info" role="list">
									<?php if ( $yachtly_has_phone ) : ?>
										<li>
											<div class="icon" aria-hidden="true">
												<span class="fa-solid fa-phone"></span>
											</div>
											<div class="text">
												<?php if ( '' !== $yachtly_contents['phone_label'] ) : ?>
													<<?php echo tag_escape( $yachtly_card_heading_tag ); ?> class="h6 mb-1"><?php echo esc_html( $yachtly_contents['phone_label'] ); ?></<?php echo tag_escape( $yachtly_card_heading_tag ); ?>>
												<?php endif; ?>
												<?php if ( '' !== $yachtly_contents['phone_href'] ) : ?>
													<a href="<?php echo esc_url( $yachtly_contents['phone_href'], array( 'tel' ) ); ?>">
														<?php if ( '' !== $yachtly_contents['phone_prefix'] ) : ?>
															<span class="yachtly-contact-phone-prefix"><?php echo esc_html( $yachtly_contents['phone_prefix'] ); ?></span>
														<?php endif; ?>
														<?php echo esc_html( $yachtly_contents['phone_number'] ); ?>
													</a>
												<?php else : ?>
													<span class="yachtly-contact-info-value">
														<?php if ( '' !== $yachtly_contents['phone_prefix'] ) : ?>
															<span class="yachtly-contact-phone-prefix"><?php echo esc_html( $yachtly_contents['phone_prefix'] ); ?></span>
														<?php endif; ?>
														<?php echo esc_html( $yachtly_contents['phone_number'] ); ?>
													</span>
												<?php endif; ?>
											</div>
										</li>
									<?php endif; ?>

									<?php if ( $yachtly_has_email ) : ?>
										<li>
											<div class="icon" aria-hidden="true">
												<span class="fa-regular fa-envelope"></span>
											</div>
											<div class="text">
												<?php if ( '' !== $yachtly_contents['email_label'] ) : ?>
													<<?php echo tag_escape( $yachtly_card_heading_tag ); ?> class="h6 mb-1"><?php echo esc_html( $yachtly_contents['email_label'] ); ?></<?php echo tag_escape( $yachtly_card_heading_tag ); ?>>
												<?php endif; ?>
												<a href="<?php echo esc_url( 'mailto:' . $yachtly_contents['email_address'], array( 'mailto' ) ); ?>">
													<?php echo esc_html( $yachtly_contents['email_address'] ); ?>
												</a>
											</div>
										</li>
									<?php endif; ?>

									<?php if ( $yachtly_has_address ) : ?>
										<li>
											<div class="icon" aria-hidden="true">
												<span class="fa-solid fa-location-dot"></span>
											</div>
											<div class="text">
												<?php if ( '' !== $yachtly_contents['address_label'] ) : ?>
													<<?php echo tag_escape( $yachtly_card_heading_tag ); ?> class="h6 mb-1"><?php echo esc_html( $yachtly_contents['address_label'] ); ?></<?php echo tag_escape( $yachtly_card_heading_tag ); ?>>
												<?php endif; ?>
												<span class="yachtly-contact-info-value"><?php echo esc_html( $yachtly_contents['address_text'] ); ?></span>
											</div>
										</li>
									<?php endif; ?>
								</ul>
							<?php endif; ?>
						</div>
					</div>
				<?php endif; ?>
			</div>
		</div>
	</section>
<?php elseif ( ! $yachtly_has_map && $yachtly_has_empty ) : ?>
	<section class="contact-details yachtly-contact-page" aria-label="<?php esc_attr_e( 'Contact details', 'yachtly' ); ?>">
		<div class="container">
			<p class="yachtly-contact-empty text-center"><?php echo esc_html( $yachtly_contents['empty_text'] ); ?></p>
		</div>
	</section>
<?php endif; ?>

<?php if ( $yachtly_has_map ) : ?>
	<?php
	$yachtly_map_title = '' !== $yachtly_contents['map_title']
		? $yachtly_contents['map_title']
		: __( 'Location map', 'yachtly' );
	?>
	<section class="map-section yachtly-contact-map" aria-label="<?php echo esc_attr( $yachtly_map_title ); ?>">
		<iframe
			class="map w-100 yachtly-contact-map-iframe"
			src="<?php echo esc_url( $yachtly_contents['map_embed_url'], array( 'https' ) ); ?>"
			title="<?php echo esc_attr( $yachtly_map_title ); ?>"
			loading="lazy"
			referrerpolicy="no-referrer-when-downgrade"
			allowfullscreen
		></iframe>
	</section>
<?php endif; ?>
