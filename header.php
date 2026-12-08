<?php
/**
 * Theme header.
 *
 * @package Yachtly
 */

defined( 'ABSPATH' ) || exit;

$yachtly_cta_label   = (string) yachtly_mod( 'yachtly_header_cta_label' );
$yachtly_cta_url     = (string) yachtly_mod( 'yachtly_header_cta_url' );
$yachtly_mobile_logo = (int) yachtly_mod( 'yachtly_mobile_logo' );
$yachtly_phone_label = (string) yachtly_mod( 'yachtly_contact_phone_label' );
$yachtly_phone       = (string) yachtly_mod( 'yachtly_contact_phone' );
$yachtly_phone_href  = yachtly_phone_href( $yachtly_phone );
$yachtly_email_label = (string) yachtly_mod( 'yachtly_contact_email_label' );
$yachtly_email       = (string) yachtly_mod( 'yachtly_contact_email' );
$yachtly_hours_label = (string) yachtly_mod( 'yachtly_contact_hours_label' );
$yachtly_hours       = (string) yachtly_mod( 'yachtly_contact_hours' );
$yachtly_is_overlay  = ( is_front_page() && ! is_home() ) || ( is_home() && ! is_front_page() ) || is_archive() || is_page_template() || is_singular( array( 'post', 'yacht', 'crew' ) );
$yachtly_header_cls  = $yachtly_is_overlay ? 'main-header header-style-one header-2' : 'main-header header-style-one header-2 header-solid';
?>
<!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
	<meta charset="<?php bloginfo( 'charset' ); ?>">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>

<a class="skip-link screen-reader-text" href="#primary">
	<?php esc_html_e( 'Skip to content', 'yachtly' ); ?>
</a>

<div class="page-wrapper">
	<header class="<?php echo esc_attr( $yachtly_header_cls ); ?>">
		<div class="container-fluid">
			<div class="header-lower">
				<div class="main-box">
					<div class="nav-outer">
						<div class="header-left">
							<div class="logo">
								<?php if ( has_custom_logo() ) : ?>
									<?php the_custom_logo(); ?>
								<?php else : ?>
									<a class="site-title-link" href="<?php echo esc_url( yachtly_home_url() ); ?>" rel="home">
										<span class="site-title"><?php echo esc_html( get_bloginfo( 'name' ) ); ?></span>
									</a>
								<?php endif; ?>
							</div>

							<?php get_template_part( YACHTLY_PARTIALS . '/_site-nav' ); ?>
						</div>

						<div class="outer-box">
							<div class="ui-btn-outer">
								<?php
								get_template_part(
									YACHTLY_PARTIALS . '/_language-switcher',
									null,
									array(
										'aria_label' => __( 'Language switcher', 'yachtly' ),
									)
								);
								?>

								<?php if ( '' !== $yachtly_cta_label && '' !== $yachtly_cta_url ) : ?>
									<a href="<?php echo esc_url( $yachtly_cta_url ); ?>" class="contact-btn">
										<?php echo esc_html( $yachtly_cta_label ); ?>
									</a>
									<div class="line-1" aria-hidden="true"></div>
								<?php endif; ?>

								<div class="ui-btn-search">
									<button
										type="button"
										class="ui-btn search-btn main-header__search search-toggler"
										data-yachtly-search-open
										aria-expanded="false"
										aria-controls="yachtly-search-popup"
										aria-label="<?php esc_attr_e( 'Open search', 'yachtly' ); ?>"
									>
										<i class="fa-regular fa-magnifying-glass" aria-hidden="true"></i>
									</button>
								</div>
							</div>

							<button
								type="button"
								class="mobile-nav-toggler"
								data-yachtly-menu-open
								aria-expanded="false"
								aria-controls="yachtly-mobile-menu"
								aria-label="<?php esc_attr_e( 'Open navigation menu', 'yachtly' ); ?>"
							>
								<i class="fa-light fa-bars" aria-hidden="true"></i>
							</button>
						</div>
					</div>
				</div>
			</div>
		</div>
	</header>

	<div
		id="yachtly-mobile-menu"
		class="mobile-menu"
		role="dialog"
		aria-modal="true"
		aria-label="<?php esc_attr_e( 'Mobile navigation', 'yachtly' ); ?>"
		hidden
	>
		<div class="menu-backdrop" aria-hidden="true"></div>
		<nav class="menu-box" aria-label="<?php esc_attr_e( 'Mobile menu', 'yachtly' ); ?>">
			<div class="upper-box">
				<div class="nav-logo">
					<a href="<?php echo esc_url( yachtly_home_url() ); ?>" rel="home">
						<?php if ( $yachtly_mobile_logo ) : ?>
							<?php
							echo wp_get_attachment_image(
								$yachtly_mobile_logo,
								'medium',
								false,
								array(
									'alt' => get_bloginfo( 'name' ),
								)
							);
							?>
						<?php else : ?>
							<span><?php echo esc_html( get_bloginfo( 'name' ) ); ?></span>
						<?php endif; ?>
					</a>
				</div>
				<button
					type="button"
					class="close-btn"
					data-yachtly-menu-close
					aria-label="<?php esc_attr_e( 'Close navigation menu', 'yachtly' ); ?>"
				>
					<i class="icon fa fa-times" aria-hidden="true"></i>
				</button>
			</div>

			<?php
			get_template_part(
				YACHTLY_PARTIALS . '/_language-switcher',
				null,
				array(
					'aria_label' => __( 'Mobile language switcher', 'yachtly' ),
				)
			);
			?>

			<ul class="navigation clearfix"></ul>

			<?php if ( $yachtly_phone || $yachtly_email || $yachtly_hours ) : ?>
				<ul class="contact-list-one">
					<?php if ( $yachtly_phone && $yachtly_phone_href ) : ?>
						<li>
							<div class="contact-info-box">
								<i class="icon lnr-icon-phone-handset" aria-hidden="true"></i>
								<?php if ( $yachtly_phone_label ) : ?>
									<span class="title"><?php echo esc_html( $yachtly_phone_label ); ?></span>
								<?php endif; ?>
								<a href="<?php echo esc_url( $yachtly_phone_href ); ?>"><?php echo esc_html( $yachtly_phone ); ?></a>
							</div>
						</li>
					<?php endif; ?>
					<?php if ( $yachtly_email ) : ?>
						<li>
							<div class="contact-info-box">
								<span class="icon lnr-icon-envelope1" aria-hidden="true"></span>
								<?php if ( $yachtly_email_label ) : ?>
									<span class="title"><?php echo esc_html( $yachtly_email_label ); ?></span>
								<?php endif; ?>
								<a href="<?php echo esc_url( 'mailto:' . $yachtly_email ); ?>"><?php echo esc_html( $yachtly_email ); ?></a>
							</div>
						</li>
					<?php endif; ?>
					<?php if ( $yachtly_hours ) : ?>
						<li>
							<div class="contact-info-box">
								<span class="icon lnr-icon-clock" aria-hidden="true"></span>
								<?php if ( $yachtly_hours_label ) : ?>
									<span class="title"><?php echo esc_html( $yachtly_hours_label ); ?></span>
								<?php endif; ?>
								<span><?php echo esc_html( $yachtly_hours ); ?></span>
							</div>
						</li>
					<?php endif; ?>
				</ul>
			<?php endif; ?>

			<?php
			get_template_part(
				YACHTLY_PARTIALS . '/_social-links',
				null,
				array(
					'wrapper_tag'   => 'ul',
					'wrapper_class' => 'social-links',
				)
			);
			?>
		</nav>
	</div>

	<div
		id="yachtly-search-popup"
		class="search-popup"
		role="dialog"
		aria-modal="true"
		aria-label="<?php esc_attr_e( 'Site search', 'yachtly' ); ?>"
		hidden
	>
		<span class="search-back-drop" aria-hidden="true"></span>
		<button
			type="button"
			class="close-search"
			data-yachtly-search-close
			aria-label="<?php esc_attr_e( 'Close search', 'yachtly' ); ?>"
		>
			<span class="fa fa-times" aria-hidden="true"></span>
		</button>

		<div class="search-inner">
			<form role="search" method="get" action="<?php echo esc_url( yachtly_search_url() ); ?>">
				<div class="form-group">
					<label for="yachtly-header-search" class="screen-reader-text">
						<?php esc_html_e( 'Search for:', 'yachtly' ); ?>
					</label>
					<input
						id="yachtly-header-search"
						type="search"
						name="s"
						value="<?php echo esc_attr( get_search_query() ); ?>"
						placeholder="<?php esc_attr_e( 'Search…', 'yachtly' ); ?>"
						required
					>
					<button type="submit" aria-label="<?php esc_attr_e( 'Submit search', 'yachtly' ); ?>">
						<i class="fa fa-search" aria-hidden="true"></i>
					</button>
				</div>
			</form>
		</div>
	</div>
