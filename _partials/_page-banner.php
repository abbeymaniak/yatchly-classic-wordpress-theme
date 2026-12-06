<?php
/**
 * Shared inner-page title banner. Receives data via $args only.
 *
 * @package Yachtly
 */

defined( 'ABSPATH' ) || exit;

$yachtly_args = wp_parse_args(
	isset( $args ) && is_array( $args ) ? $args : array(),
	array(
		'title'            => '',
		'breadcrumb_label' => '',
		'image_id'         => 0,
	)
);

if ( '' === (string) $yachtly_args['title'] ) {
	return;
}

$yachtly_banner_title = (string) $yachtly_args['title'];
$yachtly_crumb_label  = '' !== (string) $yachtly_args['breadcrumb_label'] ? (string) $yachtly_args['breadcrumb_label'] : $yachtly_banner_title;
$yachtly_bg_url       = $yachtly_args['image_id'] ? wp_get_attachment_image_url( (int) $yachtly_args['image_id'], 'yachtly-hero' ) : '';
?>
<section
	class="page-title"
	<?php if ( $yachtly_bg_url ) : ?>
		style="background-image: url('<?php echo esc_url( $yachtly_bg_url ); ?>');"
	<?php endif; ?>
>
	<div class="auto-container">
		<div class="title-outer text-center">
			<h1 class="title"><?php echo esc_html( $yachtly_banner_title ); ?></h1>
			<nav aria-label="<?php esc_attr_e( 'Breadcrumb', 'yachtly' ); ?>">
				<ul class="page-breadcrumb">
					<li>
						<a href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php esc_html_e( 'Home', 'yachtly' ); ?></a>
					</li>
					<li aria-current="page"><?php echo esc_html( $yachtly_crumb_label ); ?></li>
				</ul>
			</nav>
		</div>
	</div>
</section>
