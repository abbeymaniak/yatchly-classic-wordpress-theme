<?php
/**
 * Social links list partial. Data comes from Customizer settings and $args.
 *
 * @package Yachtly
 */

defined( 'ABSPATH' ) || exit;

$yachtly_args = wp_parse_args(
	isset( $args ) && is_array( $args ) ? $args : array(),
	array(
		'wrapper_tag'   => 'ul',
		'wrapper_class' => 'social-links',
	)
);

$yachtly_networks = array(
	'yachtly_social_facebook'  => array(
		'label' => __( 'Facebook', 'yachtly' ),
		'icon'  => 'fa-brands fa-facebook-f',
	),
	'yachtly_social_twitter'   => array(
		'label' => __( 'X (Twitter)', 'yachtly' ),
		'icon'  => 'fa-brands fa-twitter',
	),
	'yachtly_social_linkedin'  => array(
		'label' => __( 'LinkedIn', 'yachtly' ),
		'icon'  => 'fa-brands fa-linkedin-in',
	),
	'yachtly_social_pinterest' => array(
		'label' => __( 'Pinterest', 'yachtly' ),
		'icon'  => 'fa-brands fa-pinterest',
	),
	'yachtly_social_instagram' => array(
		'label' => __( 'Instagram', 'yachtly' ),
		'icon'  => 'fa-brands fa-instagram',
	),
);

$yachtly_active_links = array();
foreach ( $yachtly_networks as $yachtly_setting_key => $yachtly_network ) {
	$yachtly_url = (string) yachtly_mod( $yachtly_setting_key );
	if ( '' !== $yachtly_url ) {
		$yachtly_active_links[] = array(
			'url'   => $yachtly_url,
			'label' => $yachtly_network['label'],
			'icon'  => $yachtly_network['icon'],
		);
	}
}

if ( empty( $yachtly_active_links ) ) {
	return;
}

$yachtly_is_list = 'ul' === $yachtly_args['wrapper_tag'];
?>
<?php if ( $yachtly_is_list ) : ?>
	<ul class="<?php echo esc_attr( $yachtly_args['wrapper_class'] ); ?>">
		<?php foreach ( $yachtly_active_links as $yachtly_social_item ) : ?>
			<li>
				<a href="<?php echo esc_url( $yachtly_social_item['url'] ); ?>" target="_blank" rel="noopener noreferrer">
					<i class="<?php echo esc_attr( $yachtly_social_item['icon'] ); ?>" aria-hidden="true"></i>
					<span class="screen-reader-text">
						<?php
						printf(
							/* translators: %s: social network name. */
							esc_html__( '%s (opens in a new tab)', 'yachtly' ),
							esc_html( $yachtly_social_item['label'] )
						);
						?>
					</span>
				</a>
			</li>
		<?php endforeach; ?>
	</ul>
<?php else : ?>
	<div class="<?php echo esc_attr( $yachtly_args['wrapper_class'] ); ?>">
		<?php foreach ( $yachtly_active_links as $yachtly_social_item ) : ?>
			<a href="<?php echo esc_url( $yachtly_social_item['url'] ); ?>" target="_blank" rel="noopener noreferrer">
				<i class="<?php echo esc_attr( $yachtly_social_item['icon'] ); ?>" aria-hidden="true"></i>
				<span class="screen-reader-text">
					<?php
					printf(
						/* translators: %s: social network name. */
						esc_html__( '%s (opens in a new tab)', 'yachtly' ),
						esc_html( $yachtly_social_item['label'] )
					);
					?>
				</span>
			</a>
		<?php endforeach; ?>
	</div>
<?php endif; ?>
