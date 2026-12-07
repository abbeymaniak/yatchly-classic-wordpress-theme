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
		'parent_label'     => '',
		'parent_url'       => '',
		'image_id'         => 0,
	)
);

if ( '' === (string) $yachtly_args['title'] ) {
	return;
}

$yachtly_banner_title = (string) $yachtly_args['title'];
$yachtly_crumb_label  = '' !== (string) $yachtly_args['breadcrumb_label'] ? (string) $yachtly_args['breadcrumb_label'] : $yachtly_banner_title;
$yachtly_parent_label = (string) $yachtly_args['parent_label'];
$yachtly_parent_url   = (string) $yachtly_args['parent_url'];
$yachtly_image_id     = absint( $yachtly_args['image_id'] );
$yachtly_home_url     = function_exists( 'pll_home_url' ) ? (string) pll_home_url() : home_url( '/' );
?>
<section class="page-title">
	<?php
	if ( $yachtly_image_id ) {
		echo wp_get_attachment_image(
			$yachtly_image_id,
			'yachtly-hero',
			false,
			array(
				'class'         => 'yachtly-cover-img yachtly-banner-bg',
				'alt'           => '',
				'aria-hidden'   => 'true',
				'loading'       => 'eager',
				'decoding'      => 'async',
				'fetchpriority' => 'high',
			)
		);
	}
	?>
	<div class="auto-container">
		<div class="title-outer text-center">
			<h1 class="title"><?php echo esc_html( $yachtly_banner_title ); ?></h1>
			<nav aria-label="<?php esc_attr_e( 'Breadcrumb', 'yachtly' ); ?>">
				<ol class="page-breadcrumb">
					<li>
						<a href="<?php echo esc_url( $yachtly_home_url ); ?>"><?php esc_html_e( 'Home', 'yachtly' ); ?></a>
					</li>
					<?php if ( '' !== $yachtly_parent_label && '' !== $yachtly_parent_url ) : ?>
						<li>
							<a href="<?php echo esc_url( $yachtly_parent_url ); ?>"><?php echo esc_html( $yachtly_parent_label ); ?></a>
						</li>
					<?php endif; ?>
					<li aria-current="page"><?php echo esc_html( $yachtly_crumb_label ); ?></li>
				</ol>
			</nav>
		</div>
	</div>
</section>
