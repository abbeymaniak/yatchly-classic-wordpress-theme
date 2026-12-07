<?php
/**
 * Single crew member detail template part converted from frontend/page-team-details.html.
 *
 * @package Yachtly
 */

use Yachtly\Pages\Crew;
use Yachtly\PostTypes\Crew as CrewPostType;

defined( 'ABSPATH' ) || exit;

$yachtly_post_id      = get_the_ID();
$yachtly_page_service = Crew::get_instance();
$yachtly_listing_page = $yachtly_page_service->get_listing_page();
$yachtly_title        = trim( html_entity_decode( wp_strip_all_tags( get_the_title( $yachtly_post_id ) ), ENT_QUOTES, 'UTF-8' ) );
$yachtly_safe_title   = '' !== $yachtly_title ? $yachtly_title : __( 'Crew Details', 'yachtly' );

if ( post_password_required( $yachtly_post_id ) ) {
	get_template_part(
		YACHTLY_PARTIALS . '/_page-banner',
		null,
		array(
			'title'            => $yachtly_safe_title,
			'breadcrumb_label' => $yachtly_safe_title,
			'parent_label'     => $yachtly_listing_page['title'],
			'parent_url'       => $yachtly_listing_page['url'],
			'image_id'         => 0,
		)
	);
	?>
	<section class="team-details yachtly-crew-details">
		<div class="container pt-120 pb-100">
			<div class="yachtly-prose">
				<?php echo get_the_password_form( $yachtly_post_id ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Core WordPress password form HTML. ?>
			</div>
		</div>
	</section>
	<?php
	return;
}

$yachtly_details      = CrewPostType::get_instance()->get_single_details( $yachtly_post_id );
$yachtly_social_meta  = $yachtly_page_service->get_social_meta();
$yachtly_banner_title = '' !== $yachtly_details['banner_title']
	? $yachtly_details['banner_title']
	: $yachtly_safe_title;

$yachtly_banner_image = $yachtly_details['banner_image'];
if ( 0 === $yachtly_banner_image && ! empty( $yachtly_listing_page['banner_image'] ) ) {
	$yachtly_banner_image = (int) $yachtly_listing_page['banner_image'];
}

get_template_part(
	YACHTLY_PARTIALS . '/_page-banner',
	null,
	array(
		'title'            => $yachtly_banner_title,
		'breadcrumb_label' => $yachtly_safe_title,
		'parent_label'     => $yachtly_listing_page['title'],
		'parent_url'       => $yachtly_listing_page['url'],
		'image_id'         => $yachtly_banner_image,
	)
);

$yachtly_member_socials = array_filter( $yachtly_details['socials'] );
$yachtly_has_contact_dl = '' !== $yachtly_details['email'] || '' !== $yachtly_details['phone'] || '' !== $yachtly_details['website'];
$yachtly_has_portrait   = $yachtly_details['detail_image'] > 0;
$yachtly_has_top        = $yachtly_has_portrait
	|| '' !== $yachtly_title
	|| '' !== $yachtly_details['role']
	|| '' !== $yachtly_details['tagline']
	|| $yachtly_has_contact_dl
	|| ! empty( $yachtly_member_socials );

$yachtly_raw_content    = (string) get_post_field( 'post_content', $yachtly_post_id );
$yachtly_has_post_body  = '' !== trim( wp_strip_all_tags( $yachtly_raw_content ) );
$yachtly_has_experience = '' !== $yachtly_details['experience_heading']
	|| '' !== $yachtly_details['experience_text']
	|| $yachtly_has_post_body;
$yachtly_has_skills     = ! empty( $yachtly_details['skills'] );
$yachtly_has_bottom     = $yachtly_has_experience || $yachtly_has_skills;
$yachtly_has_form       = shortcode_exists( 'contact-form-7' ) && '' !== $yachtly_details['contact_shortcode'];
?>

<?php if ( $yachtly_has_top || $yachtly_has_bottom ) : ?>
	<section
		class="team-details yachtly-crew-details"
		<?php echo '' !== $yachtly_title ? 'aria-labelledby="yachtly-crew-profile-heading"' : 'aria-label="' . esc_attr__( 'Crew member profile', 'yachtly' ) . '"'; ?>
	>
		<div class="container pt-120 pb-100">
			<?php if ( $yachtly_has_top ) : ?>
				<div class="team-details__top<?php echo $yachtly_has_bottom ? ' pb-70' : ' pb-0'; ?>">
					<div class="row align-items-center">
						<?php if ( $yachtly_has_portrait ) : ?>
							<?php
							$yachtly_portrait_alt = trim( (string) get_post_meta( $yachtly_details['detail_image'], '_wp_attachment_image_alt', true ) );
							if ( '' === $yachtly_portrait_alt ) {
								$yachtly_portrait_alt = $yachtly_safe_title;
							}
							?>
							<div class="col-xl-6 col-lg-6">
								<div class="team-details__top-left">
									<div class="team-details__top-img">
										<?php
										echo wp_get_attachment_image(
											$yachtly_details['detail_image'],
											'large',
											false,
											array(
												'alt' => $yachtly_portrait_alt,
											)
										);
										?>
									</div>
								</div>
							</div>
						<?php endif; ?>

						<div class="<?php echo $yachtly_has_portrait ? 'col-xl-6 col-lg-6' : 'col-12'; ?>">
							<div class="team-details__top-right<?php echo $yachtly_has_portrait ? '' : ' ms-0'; ?>">
								<div class="team-details__top-content">
									<?php if ( '' !== $yachtly_title ) : ?>
										<h2 id="yachtly-crew-profile-heading" class="team-details__top-name">
											<?php echo esc_html( $yachtly_title ); ?>
										</h2>
									<?php endif; ?>

									<?php if ( '' !== $yachtly_details['role'] ) : ?>
										<p class="team-details__top-title"><?php echo esc_html( $yachtly_details['role'] ); ?></p>
									<?php endif; ?>

									<?php if ( '' !== $yachtly_details['tagline'] ) : ?>
										<p class="team-details__top-text-1"><?php echo esc_html( $yachtly_details['tagline'] ); ?></p>
									<?php endif; ?>

									<?php if ( $yachtly_has_contact_dl ) : ?>
										<dl class="yachtly-crew-contact-list mb-0">
											<?php if ( '' !== $yachtly_details['email'] ) : ?>
												<div class="team-details-contact mb-30">
													<dt class="mb-0 h4"><?php esc_html_e( 'Email Address', 'yachtly' ); ?></dt>
													<dd class="mb-0">
														<a href="<?php echo esc_url( 'mailto:' . $yachtly_details['email'] ); ?>">
															<?php echo esc_html( $yachtly_details['email'] ); ?>
														</a>
													</dd>
												</div>
											<?php endif; ?>

											<?php if ( '' !== $yachtly_details['phone'] ) : ?>
												<div class="team-details-contact mb-30">
													<dt class="h4 mb-0"><?php esc_html_e( 'Phone Number', 'yachtly' ); ?></dt>
													<dd class="mb-0">
														<?php if ( '' !== $yachtly_details['phone_href'] ) : ?>
															<a href="<?php echo esc_url( 'tel:' . $yachtly_details['phone_href'] ); ?>">
																<?php echo esc_html( $yachtly_details['phone'] ); ?>
															</a>
														<?php else : ?>
															<span><?php echo esc_html( $yachtly_details['phone'] ); ?></span>
														<?php endif; ?>
													</dd>
												</div>
											<?php endif; ?>

											<?php if ( '' !== $yachtly_details['website'] ) : ?>
												<div class="team-details-contact">
													<dt class="h4 mb-0"><?php esc_html_e( 'Web Address', 'yachtly' ); ?></dt>
													<dd class="mb-0">
														<a href="<?php echo esc_url( $yachtly_details['website'] ); ?>" target="_blank" rel="noopener noreferrer">
															<?php echo esc_html( $yachtly_details['website_label'] ); ?>
															<span class="screen-reader-text">
																<?php esc_html_e( '(opens in a new tab)', 'yachtly' ); ?>
															</span>
														</a>
													</dd>
												</div>
											<?php endif; ?>
										</dl>
									<?php endif; ?>

									<?php if ( ! empty( $yachtly_member_socials ) ) : ?>
										<ul class="team-details__social list-unstyled" role="list">
											<?php foreach ( $yachtly_member_socials as $yachtly_social_key => $yachtly_social_url ) : ?>
												<?php if ( isset( $yachtly_social_meta[ $yachtly_social_key ] ) ) : ?>
													<li>
														<a href="<?php echo esc_url( $yachtly_social_url ); ?>" target="_blank" rel="noopener noreferrer">
															<i class="<?php echo esc_attr( $yachtly_social_meta[ $yachtly_social_key ]['icon'] ); ?>" aria-hidden="true"></i>
															<span class="screen-reader-text">
																<?php
																printf(
																	/* translators: 1: crew member name, 2: social network name. */
																	esc_html__( '%1$s on %2$s (opens in a new tab)', 'yachtly' ),
																	esc_html( $yachtly_safe_title ),
																	esc_html( $yachtly_social_meta[ $yachtly_social_key ]['label'] )
																);
																?>
															</span>
														</a>
													</li>
												<?php endif; ?>
											<?php endforeach; ?>
										</ul>
									<?php endif; ?>
								</div>
							</div>
						</div>
					</div>
				</div>
			<?php endif; ?>

			<?php if ( $yachtly_has_bottom ) : ?>
				<div class="team-details__bottom<?php echo $yachtly_has_top ? ' pt-100' : ' pt-0 border-top-0'; ?>">
					<div class="row">
						<?php if ( $yachtly_has_experience ) : ?>
							<div class="<?php echo $yachtly_has_skills ? 'col-xl-6 col-lg-6' : 'col-12'; ?>">
								<div class="team-details__bottom-left<?php echo $yachtly_has_skills ? '' : ' me-0'; ?>">
									<?php if ( '' !== $yachtly_details['experience_heading'] ) : ?>
										<h2 class="team-details__bottom-left-title">
											<?php echo esc_html( $yachtly_details['experience_heading'] ); ?>
										</h2>
									<?php endif; ?>

									<?php if ( '' !== $yachtly_details['experience_text'] ) : ?>
										<p class="team-details__bottom-left-text">
											<?php echo nl2br( esc_html( $yachtly_details['experience_text'] ) ); ?>
										</p>
									<?php endif; ?>

									<?php if ( $yachtly_has_post_body ) : ?>
										<div class="team-details__bottom-left-text yachtly-prose">
											<?php the_content(); ?>
										</div>
									<?php endif; ?>
								</div>
							</div>
						<?php endif; ?>

						<?php if ( $yachtly_has_skills ) : ?>
							<div class="<?php echo $yachtly_has_experience ? 'col-xl-6 col-lg-6' : 'col-12'; ?>">
								<div class="team-details__bottom-right<?php echo $yachtly_has_experience ? '' : ' ms-0'; ?>">
									<div class="team-details__progress">
										<?php foreach ( $yachtly_details['skills'] as $yachtly_skill_idx => $yachtly_skill ) : ?>
											<?php $yachtly_skill_id = 'yachtly-crew-skill-' . $yachtly_post_id . '-' . $yachtly_skill_idx; ?>
											<div class="team-details__progress-single">
												<div class="yachtly-skill-header">
													<label class="team-details__progress-title" for="<?php echo esc_attr( $yachtly_skill_id ); ?>">
														<?php echo esc_html( $yachtly_skill['label'] ); ?>
													</label>
													<span class="yachtly-skill-percent" aria-hidden="true">
														<?php echo esc_html( $yachtly_skill['percent'] . '%' ); ?>
													</span>
												</div>
												<progress
													id="<?php echo esc_attr( $yachtly_skill_id ); ?>"
													class="yachtly-skill-meter"
													value="<?php echo esc_attr( (string) $yachtly_skill['percent'] ); ?>"
													max="100"
												></progress>
											</div>
										<?php endforeach; ?>
									</div>
								</div>
							</div>
						<?php endif; ?>
					</div>
				</div>
			<?php endif; ?>
		</div>
	</section>
<?php endif; ?>

<?php if ( $yachtly_has_form ) : ?>
	<?php $yachtly_has_form_heading = '' !== $yachtly_details['contact_heading']; ?>
	<section
		class="team-contact-form"
		<?php echo $yachtly_has_form_heading ? 'aria-labelledby="yachtly-crew-contact-heading"' : 'aria-label="' . esc_attr__( 'Contact crew member', 'yachtly' ) . '"'; ?>
	>
		<div class="container pt-120 pb-120">
			<?php if ( '' !== $yachtly_details['contact_subtitle'] || $yachtly_has_form_heading ) : ?>
				<div class="sec-title text-center">
					<?php if ( '' !== $yachtly_details['contact_subtitle'] ) : ?>
						<span class="sub-title"><?php echo esc_html( $yachtly_details['contact_subtitle'] ); ?></span>
					<?php endif; ?>
					<?php if ( $yachtly_has_form_heading ) : ?>
						<h2 id="yachtly-crew-contact-heading" class="section-title__title">
							<?php echo nl2br( esc_html( $yachtly_details['contact_heading'] ) ); ?>
						</h2>
					<?php endif; ?>
				</div>
			<?php endif; ?>

			<div class="row justify-content-center">
				<div class="col-lg-8">
					<div class="team-details-form yachtly-crew-contact-form">
						<?php echo do_shortcode( $yachtly_details['contact_shortcode'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Validated CF7 shortcode output. ?>
					</div>
				</div>
			</div>
		</div>
	</section>
<?php endif; ?>
