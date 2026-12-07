<?php
/**
 * FAQ page template body converted from frontend/page-faq.html.
 *
 * @package Yachtly
 */

use Yachtly\Pages\Faq;

defined( 'ABSPATH' ) || exit;

$yachtly_faq_page  = Faq::get_instance();
$yachtly_page_id   = get_queried_object_id();
$yachtly_protected = $yachtly_page_id ? post_password_required( $yachtly_page_id ) : false;
$yachtly_contents  = $yachtly_protected ? array() : $yachtly_faq_page->get_contents( $yachtly_page_id );

$yachtly_page_title   = $yachtly_page_id ? trim( html_entity_decode( wp_strip_all_tags( get_the_title( $yachtly_page_id ) ), ENT_QUOTES, 'UTF-8' ) ) : '';
$yachtly_banner_title = ( ! $yachtly_protected && ! empty( $yachtly_contents['banner_title'] ) )
	? $yachtly_contents['banner_title']
	: ( '' !== $yachtly_page_title ? $yachtly_page_title : __( 'FAQ', 'yachtly' ) );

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
	<section class="faq-section yachtly-faq-page fix section-padding" aria-label="<?php esc_attr_e( 'Protected content', 'yachtly' ); ?>">
		<div class="container">
			<div class="yachtly-prose">
				<?php echo get_the_password_form( $yachtly_page_id ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Core WordPress password form HTML. ?>
			</div>
		</div>
	</section>
	<?php
	return;
endif;

$yachtly_items       = $yachtly_contents['items'];
$yachtly_has_items   = ! empty( $yachtly_items );
$yachtly_has_empty   = '' !== $yachtly_contents['empty_text'];
$yachtly_has_heading = '' !== $yachtly_contents['title_accent'] || '' !== $yachtly_contents['title_rest'];
$yachtly_has_intro   = '' !== $yachtly_contents['subtitle'] || $yachtly_has_heading;

if ( $yachtly_has_items || $yachtly_has_empty ) :
	$yachtly_uid              = wp_unique_id( 'yachtly-faq-' );
	$yachtly_heading_id       = $yachtly_uid . '-heading';
	$yachtly_item_heading_tag = $yachtly_has_heading ? 'h3' : 'h2';
	?>
	<section
		class="faq-section yachtly-faq-page fix section-padding"
		<?php echo $yachtly_has_heading ? 'aria-labelledby="' . esc_attr( $yachtly_heading_id ) . '"' : 'aria-label="' . esc_attr__( 'Frequently asked questions', 'yachtly' ) . '"'; ?>
	>
		<div class="container">
			<?php if ( $yachtly_has_intro ) : ?>
				<div class="sec-title text-center mb-60">
					<?php if ( '' !== $yachtly_contents['subtitle'] ) : ?>
						<span class="h6 sub-title"><?php echo esc_html( $yachtly_contents['subtitle'] ); ?></span>
					<?php endif; ?>
					<?php if ( $yachtly_has_heading ) : ?>
						<h2 id="<?php echo esc_attr( $yachtly_heading_id ); ?>" class="title split-title">
							<?php if ( '' !== $yachtly_contents['title_accent'] ) : ?>
								<span><?php echo esc_html( $yachtly_contents['title_accent'] ); ?></span>
							<?php endif; ?>
							<?php echo esc_html( $yachtly_contents['title_rest'] ); ?>
						</h2>
					<?php endif; ?>
				</div>
			<?php endif; ?>

			<?php if ( $yachtly_has_items ) : ?>
				<div class="row justify-content-center">
					<div class="col-xl-10" data-yachtly-faq-accordion>
						<?php foreach ( $yachtly_items as $yachtly_idx => $yachtly_item ) : ?>
							<?php
							$yachtly_num        = $yachtly_idx + 1;
							$yachtly_is_open    = ! empty( $yachtly_item['open'] );
							$yachtly_trigger_id = $yachtly_uid . '-trigger-' . $yachtly_num;
							$yachtly_panel_id   = $yachtly_uid . '-panel-' . $yachtly_num;
							?>
							<div class="faq-block-one<?php echo $yachtly_is_open ? ' active' : ''; ?>" data-faq-item>
								<<?php echo tag_escape( $yachtly_item_heading_tag ); ?> class="yachtly-faq-heading">
									<button
										type="button"
										class="title-box yachtly-faq-trigger"
										id="<?php echo esc_attr( $yachtly_trigger_id ); ?>"
										aria-expanded="<?php echo $yachtly_is_open ? 'true' : 'false'; ?>"
										aria-controls="<?php echo esc_attr( $yachtly_panel_id ); ?>"
									>
										<span class="content">
											<span class="number" aria-hidden="true"><?php echo esc_html( sprintf( '%02d', $yachtly_num ) ); ?></span>
											<span class="line" aria-hidden="true"></span>
											<span class="h5 title"><?php echo esc_html( $yachtly_item['question'] ); ?></span>
										</span>
										<span class="icon" aria-hidden="true">
											<i class="fa-solid fa-plus yachtly-faq-icon-plus"></i>
											<i class="fa-solid fa-minus yachtly-faq-icon-minus"></i>
										</span>
									</button>
								</<?php echo tag_escape( $yachtly_item_heading_tag ); ?>>
								<div
									class="content-box yachtly-faq-panel"
									id="<?php echo esc_attr( $yachtly_panel_id ); ?>"
									<?php echo $yachtly_is_open ? '' : 'hidden="until-found"'; ?>
								>
									<div class="inner">
										<div class="text">
											<?php foreach ( $yachtly_item['paragraphs'] as $yachtly_paragraph ) : ?>
												<p><?php echo esc_html( $yachtly_paragraph ); ?></p>
											<?php endforeach; ?>
										</div>
									</div>
								</div>
							</div>
						<?php endforeach; ?>
					</div>
				</div>
			<?php elseif ( $yachtly_has_empty ) : ?>
				<p class="text-center yachtly-empty-state">
					<?php echo esc_html( $yachtly_contents['empty_text'] ); ?>
				</p>
			<?php endif; ?>
		</div>
	</section>
<?php endif; ?>
