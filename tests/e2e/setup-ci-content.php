<?php
/**
 * Self-contained CI fixture script for GitHub Actions Playwright E2E and WCAG 2.2 AA tests.
 * Seeds T1–T11 pages, CPTs, Polylang EN/FR translations, menus, CF7 forms, and synthetic PNG
 * attachments without depending on gitignored /frontend/ or /docs/ directories.
 *
 * Run via WP-CLI in CI: wp eval-file tests/e2e/setup-ci-content.php --path=/tmp/wp-e2e
 *
 * @package Yachtly
 */

defined( 'ABSPATH' ) || exit;

if ( ! in_array( wp_get_environment_type(), array( 'local', 'development' ), true ) ) {
	return;
}

wp_set_current_user( 1 );

require_once ABSPATH . 'wp-admin/includes/file.php';
require_once ABSPATH . 'wp-admin/includes/media.php';
require_once ABSPATH . 'wp-admin/includes/image.php';

/**
 * Generate a synthetic PNG file and sideload it into the Media Library.
 *
 * @param string $filename Filename ending in .png.
 * @param int    $width    Image width in pixels.
 * @param int    $height   Image height in pixels.
 * @param int[]  $rgb      RGB color triplet.
 * @param string $alt_text Attachment alt text.
 * @return int Attachment ID.
 */
function yachtly_ci_create_png_attachment( $filename, $width, $height, array $rgb, $alt_text = '' ) {
	$temp_file = wp_tempnam( $filename );
	if ( function_exists( 'imagecreatetruecolor' ) ) {
		$canvas = imagecreatetruecolor( $width, $height );
		$color  = imagecolorallocate( $canvas, $rgb[0], $rgb[1], $rgb[2] );
		imagefilledrectangle( $canvas, 0, 0, $width, $height, $color );
		imagepng( $canvas, $temp_file );
	} elseif ( is_readable( YACHTLY_DIR . '/screenshot.png' ) ) {
		copy( YACHTLY_DIR . '/screenshot.png', $temp_file );
	} else {
		wp_delete_file( $temp_file );
		return 0;
	}

	$attachment_id = media_handle_sideload(
		array(
			'name'     => $filename,
			'tmp_name' => $temp_file,
		),
		0,
		pathinfo( $filename, PATHINFO_FILENAME )
	);

	if ( is_wp_error( $attachment_id ) ) {
		wp_delete_file( $temp_file );
		return 0;
	}

	update_post_meta( $attachment_id, '_wp_attachment_image_alt', $alt_text );
	return (int) $attachment_id;
}

/**
 * Create a Contact Form 7 form and return its shortcode string.
 *
 * @param string $title       Form title.
 * @param string $form_markup CF7 form template markup.
 * @return string
 */
function yachtly_ci_create_cf7( $title, $form_markup ) {
	if ( ! class_exists( 'WPCF7_ContactForm' ) ) {
		return '';
	}
	$cf7_form = WPCF7_ContactForm::get_template();
	$cf7_form->set_title( $title );
	$props         = $cf7_form->get_properties();
	$props['form'] = $form_markup;
	$cf7_form->set_properties( $props );
	$form_id = (int) $cf7_form->save();

	return $form_id ? sprintf( '[contact-form-7 id="%d" title="%s"]', $form_id, $title ) : '';
}

/**
 * Assign Polylang language to a post if Polylang is active.
 *
 * @param int    $post_id Post ID.
 * @param string $lang    Language code (en or fr).
 */
function yachtly_ci_set_lang( $post_id, $lang ) {
	if ( $post_id && function_exists( 'pll_set_post_language' ) ) {
		pll_set_post_language( $post_id, $lang );
	}
}

/**
 * Link EN and FR post translations in Polylang.
 *
 * @param int $en_id English post ID.
 * @param int $fr_id French post ID.
 */
function yachtly_ci_link_translations( $en_id, $fr_id ) {
	if ( $en_id && $fr_id && function_exists( 'pll_save_post_translations' ) ) {
		pll_save_post_translations(
			array(
				'en' => $en_id,
				'fr' => $fr_id,
			)
		);
	}
}

/**
 * Write an SCF/ACF field by field key when update_field() is available.
 *
 * @param string $field_key Field key.
 * @param mixed  $value     Value to store.
 * @param int    $post_id   Post ID.
 */
function yachtly_ci_set_field( $field_key, $value, $post_id ) {
	if ( $post_id && function_exists( 'update_field' ) ) {
		update_field( $field_key, $value, $post_id );
	}
}

// 1. Ensure Polylang CPTs and default options are present (languages registered in prior CI step).
$yachtly_ci_pll_opts = get_option( 'polylang', array() );
if ( is_array( $yachtly_ci_pll_opts ) ) {
	$yachtly_ci_pll_opts['default_lang'] = 'en';
	$yachtly_ci_pll_opts['hide_default'] = 1;
	$yachtly_ci_pll_opts['post_types']   = array( 'yacht', 'crew', 'destination', 'package', 'testimonial' );
	update_option( 'polylang', $yachtly_ci_pll_opts );
}

// 2. Generate synthetic Media Library PNG attachments.
$yachtly_ci_img_hero   = yachtly_ci_create_png_attachment( 'ci-hero.png', 1200, 700, array( 0, 20, 43 ), '' );
$yachtly_ci_img_banner = yachtly_ci_create_png_attachment( 'ci-banner.png', 1200, 480, array( 10, 35, 65 ), '' );
$yachtly_ci_img_card   = yachtly_ci_create_png_attachment( 'ci-card.png', 600, 420, array( 25, 55, 85 ), 'Luxury yacht card' );
$yachtly_ci_img_gal_1  = yachtly_ci_create_png_attachment( 'ci-yacht-1.png', 800, 500, array( 12, 42, 72 ), 'Yacht exterior deck' );
$yachtly_ci_img_gal_2  = yachtly_ci_create_png_attachment( 'ci-yacht-2.png', 800, 500, array( 22, 62, 92 ), 'Yacht interior salon' );
$yachtly_ci_img_gal_3  = yachtly_ci_create_png_attachment( 'ci-yacht-3.png', 800, 500, array( 32, 72, 102 ), 'Yacht aft terrace' );
$yachtly_ci_img_gal_4  = yachtly_ci_create_png_attachment( 'ci-yacht-4.png', 800, 500, array( 42, 82, 112 ), 'Yacht master stateroom' );
$yachtly_ci_gallery    = array( $yachtly_ci_img_gal_1, $yachtly_ci_img_gal_2, $yachtly_ci_img_gal_3, $yachtly_ci_img_gal_4 );

// 3. Create Contact Form 7 forms (Footer Newsletter, Yacht Reservation, Yacht Question EN/FR, Yacht Booking EN/FR).
$yachtly_ci_cf7_footer = yachtly_ci_create_cf7(
	'Footer Newsletter',
	'<label for="yachtly-footer-email" class="screen-reader-text">Email address</label>[email* your-email id:yachtly-footer-email autocomplete:email placeholder "Enter email"]<button class="email-btn" type="submit" aria-label="Subscribe"><i class="fa-solid fa-arrow-right" aria-hidden="true"></i></button>'
);
set_theme_mod( 'yachtly_footer_newsletter_shortcode', $yachtly_ci_cf7_footer );

$yachtly_ci_cf7_reservation = yachtly_ci_create_cf7(
	'Yacht Reservation',
	'<div class="row g-4">'
	. '<div class="col-md-6"><div class="form-clt"><label for="yachtly-res-name">Full Name *</label>[text* your-name id:yachtly-res-name class:form-control autocomplete:name placeholder "Full Name*"]</div></div>'
	. '<div class="col-md-6"><div class="form-clt"><label for="yachtly-res-email">Email Address *</label>[email* your-email id:yachtly-res-email class:form-control autocomplete:email placeholder "Email Address*"]</div></div>'
	. '<div class="col-md-12"><div class="form-clt"><label for="yachtly-res-message">Message *</label>[textarea* your-message id:yachtly-res-message class:form-control placeholder "Message"]</div></div>'
	. '<div class="col-md-12"><button type="submit" class="btn-style-one w-100"><span>Submit Now</span></button></div>'
	. '</div>'
);

$yachtly_ci_cf7_question_en = yachtly_ci_create_cf7(
	'Yacht Question',
	'<div class="row">'
	. '<div class="col-sm-6 col-xl-4"><div class="mb-3"><label for="yachtly-q-name">Your Name *</label>[text* your-name id:yachtly-q-name class:form-control class:bg-white autocomplete:name]</div></div>'
	. '<div class="col-sm-6 col-xl-4"><div class="mb-3"><label for="yachtly-q-email">Email Address *</label>[email* your-email id:yachtly-q-email class:form-control class:bg-white autocomplete:email]</div></div>'
	. '<div class="col-xl-4"><div class="mb-3"><label for="yachtly-q-phone">Phone Number</label>[tel your-phone id:yachtly-q-phone class:form-control class:bg-white autocomplete:tel]</div></div>'
	. '</div>'
	. '<div class="mb-3"><label for="yachtly-q-msg">Message *</label>[textarea* your-message id:yachtly-q-msg class:form-control class:bg-white rows:5]</div>'
	. '<div class="mb-0"><button type="submit" class="theme-btn btn-style-one"><span class="btn-title">Submit Inquiry</span></button></div>'
);

$yachtly_ci_cf7_question_fr = yachtly_ci_create_cf7(
	'Question Yacht',
	'<div class="row">'
	. '<div class="col-sm-6 col-xl-4"><div class="mb-3"><label for="yachtly-q-name-fr">Votre nom *</label>[text* your-name id:yachtly-q-name-fr class:form-control class:bg-white autocomplete:name]</div></div>'
	. '<div class="col-sm-6 col-xl-4"><div class="mb-3"><label for="yachtly-q-email-fr">Adresse e-mail *</label>[email* your-email id:yachtly-q-email-fr class:form-control class:bg-white autocomplete:email]</div></div>'
	. '<div class="col-xl-4"><div class="mb-3"><label for="yachtly-q-phone-fr">Téléphone</label>[tel your-phone id:yachtly-q-phone-fr class:form-control class:bg-white autocomplete:tel]</div></div>'
	. '</div>'
	. '<div class="mb-3"><label for="yachtly-q-msg-fr">Message *</label>[textarea* your-message id:yachtly-q-msg-fr class:form-control class:bg-white rows:5]</div>'
	. '<div class="mb-0"><button type="submit" class="theme-btn btn-style-one"><span class="btn-title">Envoyer la demande</span></button></div>'
);

$yachtly_ci_cf7_booking_en = yachtly_ci_create_cf7(
	'Yacht Booking Inquiry',
	'<div class="mb-3"><label class="form-label" for="yachtly-sb-checkin">Booking Date *</label>[date* booking-date id:yachtly-sb-checkin class:form-control class:bg-white]</div>'
	. '<div class="mb-3"><label class="form-label" for="yachtly-sb-checkout">Departure Date *</label>[date* departure-date id:yachtly-sb-checkout class:form-control class:bg-white]</div>'
	. '<div class="mb-3"><label class="form-label" for="yachtly-sb-guests">Guests *</label>[select* guests id:yachtly-sb-guests class:form-select class:form-control class:bg-white first_as_label "Select guests" "2" "4" "6" "8"]</div>'
	. '<div class="mb-3"><label class="form-label" for="yachtly-sb-email">Email Address *</label>[email* your-email id:yachtly-sb-email class:form-control class:bg-white autocomplete:email]</div>'
	. '<div class="mb-0"><button type="submit" class="theme-btn btn-style-one w-100"><span class="btn-title">Book Now</span></button></div>'
);

$yachtly_ci_cf7_booking_fr = yachtly_ci_create_cf7(
	'Réservation Yacht',
	'<div class="mb-3"><label class="form-label" for="yachtly-sb-checkin-fr">Date d’embarquement *</label>[date* booking-date id:yachtly-sb-checkin-fr class:form-control class:bg-white]</div>'
	. '<div class="mb-3"><label class="form-label" for="yachtly-sb-checkout-fr">Date de retour *</label>[date* departure-date id:yachtly-sb-checkout-fr class:form-control class:bg-white]</div>'
	. '<div class="mb-3"><label class="form-label" for="yachtly-sb-guests-fr">Invités *</label>[select* guests id:yachtly-sb-guests-fr class:form-select class:form-control class:bg-white first_as_label "Choisir" "2" "4" "6" "8"]</div>'
	. '<div class="mb-3"><label class="form-label" for="yachtly-sb-email-fr">Adresse e-mail *</label>[email* your-email id:yachtly-sb-email-fr class:form-control class:bg-white autocomplete:email]</div>'
	. '<div class="mb-0"><button type="submit" class="theme-btn btn-style-one w-100"><span class="btn-title">Réserver maintenant</span></button></div>'
);

$yachtly_ci_cf7_crew_en = yachtly_ci_create_cf7(
	'Crew Contact',
	'<div class="row">'
	. '<div class="col-sm-6 mb-3"><label for="crew-contact-name-en">Your Name <span aria-hidden="true">*</span></label>[text* your-name id:crew-contact-name-en class:form-control autocomplete:name placeholder "Enter Name"]</div>'
	. '<div class="col-sm-6 mb-3"><label for="crew-contact-email-en">Email Address <span aria-hidden="true">*</span></label>[email* your-email id:crew-contact-email-en class:form-control autocomplete:email placeholder "Enter Email"]</div>'
	. '</div>'
	. '<div class="row">'
	. '<div class="col-sm-6 mb-3"><label for="crew-contact-subject-en">Subject <span aria-hidden="true">*</span></label>[text* your-subject id:crew-contact-subject-en class:form-control placeholder "Enter Subject"]</div>'
	. '<div class="col-sm-6 mb-3"><label for="crew-contact-phone-en">Phone Number</label>[tel your-phone id:crew-contact-phone-en class:form-control autocomplete:tel placeholder "Enter Phone"]</div>'
	. '</div>'
	. '<div class="mb-3"><label for="crew-contact-message-en">Message <span aria-hidden="true">*</span></label>[textarea* your-message id:crew-contact-message-en class:form-control rows:5 placeholder "Enter Message"]</div>'
	. '<div class="yachtly-crew-form-actions">[submit class:theme-btn class:btn-style-two "Send Message"]<button type="reset" class="theme-btn btn-style-two yachtly-crew-btn-reset">Reset</button></div>'
);

$yachtly_ci_cf7_crew_fr = yachtly_ci_create_cf7(
	'Contact Équipage',
	'<div class="row">'
	. '<div class="col-sm-6 mb-3"><label for="crew-contact-name-fr">Votre nom <span aria-hidden="true">*</span></label>[text* your-name id:crew-contact-name-fr class:form-control autocomplete:name placeholder "Votre nom"]</div>'
	. '<div class="col-sm-6 mb-3"><label for="crew-contact-email-fr">Adresse e-mail <span aria-hidden="true">*</span></label>[email* your-email id:crew-contact-email-fr class:form-control autocomplete:email placeholder "Votre e-mail"]</div>'
	. '</div>'
	. '<div class="row">'
	. '<div class="col-sm-6 mb-3"><label for="crew-contact-subject-fr">Objet <span aria-hidden="true">*</span></label>[text* your-subject id:crew-contact-subject-fr class:form-control placeholder "Objet du message"]</div>'
	. '<div class="col-sm-6 mb-3"><label for="crew-contact-phone-fr">Téléphone</label>[tel your-phone id:crew-contact-phone-fr class:form-control autocomplete:tel placeholder "Numéro de téléphone"]</div>'
	. '</div>'
	. '<div class="mb-3"><label for="crew-contact-message-fr">Message <span aria-hidden="true">*</span></label>[textarea* your-message id:crew-contact-message-fr class:form-control rows:5 placeholder "Votre message"]</div>'
	. '<div class="yachtly-crew-form-actions">[submit class:theme-btn class:btn-style-two "Envoyer le message"]<button type="reset" class="theme-btn btn-style-two yachtly-crew-btn-reset">Réinitialiser</button></div>'
);

// 4. Create EN & FR Primary menus.
$yachtly_ci_en_menu   = (int) wp_create_nav_menu( 'Primary EN' );
$yachtly_ci_pages_nav = wp_update_nav_menu_item(
	$yachtly_ci_en_menu,
	0,
	array(
		'menu-item-title'  => 'Pages',
		'menu-item-url'    => home_url( '/about/' ),
		'menu-item-status' => 'publish',
		'menu-item-type'   => 'custom',
	)
);
wp_update_nav_menu_item(
	$yachtly_ci_en_menu,
	0,
	array(
		'menu-item-title'     => 'About',
		'menu-item-url'       => home_url( '/about/' ),
		'menu-item-parent-id' => $yachtly_ci_pages_nav,
		'menu-item-status'    => 'publish',
		'menu-item-type'      => 'custom',
	)
);
wp_update_nav_menu_item(
	$yachtly_ci_en_menu,
	0,
	array(
		'menu-item-title'  => 'Yachts',
		'menu-item-url'    => home_url( '/yachts/' ),
		'menu-item-status' => 'publish',
		'menu-item-type'   => 'custom',
	)
);
wp_update_nav_menu_item(
	$yachtly_ci_en_menu,
	0,
	array(
		'menu-item-title'  => 'Destinations',
		'menu-item-url'    => home_url( '/destinations/' ),
		'menu-item-status' => 'publish',
		'menu-item-type'   => 'custom',
	)
);

$yachtly_ci_fr_menu = (int) wp_create_nav_menu( 'Principal FR' );
wp_update_nav_menu_item(
	$yachtly_ci_fr_menu,
	0,
	array(
		'menu-item-title'  => 'Accueil',
		'menu-item-url'    => home_url( '/fr/' ),
		'menu-item-status' => 'publish',
		'menu-item-type'   => 'custom',
	)
);
wp_update_nav_menu_item(
	$yachtly_ci_fr_menu,
	0,
	array(
		'menu-item-title'  => 'À propos',
		'menu-item-url'    => home_url( '/fr/a-propos/' ),
		'menu-item-status' => 'publish',
		'menu-item-type'   => 'custom',
	)
);
wp_update_nav_menu_item(
	$yachtly_ci_fr_menu,
	0,
	array(
		'menu-item-title'  => 'Yachts',
		'menu-item-url'    => home_url( '/fr/nos-yachts/' ),
		'menu-item-status' => 'publish',
		'menu-item-type'   => 'custom',
	)
);
wp_update_nav_menu_item(
	$yachtly_ci_fr_menu,
	0,
	array(
		'menu-item-title'  => 'Destinations',
		'menu-item-url'    => home_url( '/fr/nos-destinations/' ),
		'menu-item-status' => 'publish',
		'menu-item-type'   => 'custom',
	)
);

set_theme_mod( 'nav_menu_locations', array( 'primary' => $yachtly_ci_en_menu ) );
$yachtly_ci_pll_opts                                    = get_option( 'polylang', array() );
$yachtly_ci_pll_opts['nav_menus']['yachtly']['primary'] = array(
	'en' => $yachtly_ci_en_menu,
	'fr' => $yachtly_ci_fr_menu,
);
update_option( 'polylang', $yachtly_ci_pll_opts );

// 5. Seed CPTs: Yachts (4 EN + 4 FR), Packages (4 EN + 4 FR), Destinations (4 EN + 4 FR), Crew (4 EN + 4 FR), Testimonials (2 EN + 2 FR), News posts (3 EN + 3 FR).
$yachtly_ci_yachts = array(
	array( 'Ocean Star 42', 'ocean-star-42', 'ocean-star-42-2', '$250/Day', '250 $/Jour' ),
	array( 'Sunseeker 134', 'sunseeker-134', 'sunseeker-134-2', '$420/Day', '420 $/Jour' ),
	array( 'Golden Wave 55', 'golden-wave-55', 'golden-wave-55-2', '$320/Day', '320 $/Jour' ),
	array( 'Elite Mariner 90', 'elite-mariner-90', 'elite-mariner-90-2', '$540/Day', '540 $/Jour' ),
);

$yachtly_ci_specs_en = array();
$yachtly_ci_specs_fr = array();
for ( $yachtly_ci_i = 1; $yachtly_ci_i <= 12; $yachtly_ci_i++ ) {
	$yachtly_ci_specs_en[] = array(
		'label' => 'Spec ' . $yachtly_ci_i . ':',
		'value' => 'Value ' . $yachtly_ci_i,
	);
	$yachtly_ci_specs_fr[] = array(
		'label' => 'Caractéristique ' . $yachtly_ci_i . ' :',
		'value' => 'Valeur ' . $yachtly_ci_i,
	);
}

$yachtly_ci_reqs_en = array();
$yachtly_ci_reqs_fr = array();
for ( $yachtly_ci_i = 1; $yachtly_ci_i <= 5; $yachtly_ci_i++ ) {
	$yachtly_ci_reqs_en[] = array( 'text' => 'Charter booking requirement ' . $yachtly_ci_i );
	$yachtly_ci_reqs_fr[] = array( 'text' => 'Condition de réservation ' . $yachtly_ci_i );
}

foreach ( $yachtly_ci_yachts as $yachtly_ci_idx => $yachtly_ci_row ) {
	$yachtly_ci_en_y = (int) wp_insert_post(
		array(
			'post_type'    => 'yacht',
			'post_status'  => 'publish',
			'post_title'   => $yachtly_ci_row[0],
			'post_name'    => $yachtly_ci_row[1],
			'post_excerpt' => 'Luxury vessel prepared for private coastal charters.',
			'post_content' => 'Luxury vessel prepared for private coastal charters and unforgettable voyages.',
			'menu_order'   => $yachtly_ci_idx + 1,
		)
	);
	$yachtly_ci_fr_y = (int) wp_insert_post(
		array(
			'post_type'    => 'yacht',
			'post_status'  => 'publish',
			'post_title'   => $yachtly_ci_row[0],
			'post_name'    => $yachtly_ci_row[2],
			'post_excerpt' => 'Yacht de luxe prêt pour des croisières côtières privées.',
			'post_content' => 'Yacht de luxe prêt pour des croisières côtières privées et sur mesure.',
			'menu_order'   => $yachtly_ci_idx + 1,
		)
	);
	yachtly_ci_set_lang( $yachtly_ci_en_y, 'en' );
	yachtly_ci_set_lang( $yachtly_ci_fr_y, 'fr' );
	yachtly_ci_link_translations( $yachtly_ci_en_y, $yachtly_ci_fr_y );

	set_post_thumbnail( $yachtly_ci_en_y, $yachtly_ci_img_card );
	set_post_thumbnail( $yachtly_ci_fr_y, $yachtly_ci_img_card );

	yachtly_ci_set_field( 'field_yacht_beds', '4 Beds', $yachtly_ci_en_y );
	yachtly_ci_set_field( 'field_yacht_guests', '5 Guests', $yachtly_ci_en_y );
	yachtly_ci_set_field( 'field_yacht_length', '97 ft', $yachtly_ci_en_y );
	yachtly_ci_set_field( 'field_yacht_price', $yachtly_ci_row[3], $yachtly_ci_en_y );
	yachtly_ci_set_field( 'field_yacht_banner_image', $yachtly_ci_img_banner, $yachtly_ci_en_y );
	yachtly_ci_set_field( 'field_yacht_gallery', $yachtly_ci_gallery, $yachtly_ci_en_y );
	yachtly_ci_set_field( 'field_yacht_overview_heading', 'Description of ' . $yachtly_ci_row[0], $yachtly_ci_en_y );
	yachtly_ci_set_field( 'field_yacht_specs', $yachtly_ci_specs_en, $yachtly_ci_en_y );
	yachtly_ci_set_field( 'field_yacht_additional_description', 'Enjoy spacious decks and curated five-star service.', $yachtly_ci_en_y );
	yachtly_ci_set_field( 'field_yacht_requirements_heading', 'Requirements for this Booking', $yachtly_ci_en_y );
	yachtly_ci_set_field( 'field_yacht_requirements', $yachtly_ci_reqs_en, $yachtly_ci_en_y );
	yachtly_ci_set_field( 'field_yacht_show_share', 1, $yachtly_ci_en_y );
	yachtly_ci_set_field( 'field_yacht_question_heading', 'Send Us Your Question', $yachtly_ci_en_y );
	yachtly_ci_set_field( 'field_yacht_question_form_shortcode', $yachtly_ci_cf7_question_en, $yachtly_ci_en_y );
	yachtly_ci_set_field( 'field_yacht_booking_heading', 'Book This Yacht', $yachtly_ci_en_y );
	yachtly_ci_set_field( 'field_yacht_booking_form_shortcode', $yachtly_ci_cf7_booking_en, $yachtly_ci_en_y );
	yachtly_ci_set_field( 'field_yacht_compare_heading', 'Compare Yachts', $yachtly_ci_en_y );

	yachtly_ci_set_field( 'field_yacht_beds', '4 Cabines', $yachtly_ci_fr_y );
	yachtly_ci_set_field( 'field_yacht_guests', '5 Invités', $yachtly_ci_fr_y );
	yachtly_ci_set_field( 'field_yacht_length', '97 pi', $yachtly_ci_fr_y );
	yachtly_ci_set_field( 'field_yacht_price', $yachtly_ci_row[4], $yachtly_ci_fr_y );
	yachtly_ci_set_field( 'field_yacht_banner_image', $yachtly_ci_img_banner, $yachtly_ci_fr_y );
	yachtly_ci_set_field( 'field_yacht_gallery', $yachtly_ci_gallery, $yachtly_ci_fr_y );
	yachtly_ci_set_field( 'field_yacht_overview_heading', 'Présentation de ' . $yachtly_ci_row[0], $yachtly_ci_fr_y );
	yachtly_ci_set_field( 'field_yacht_specs', $yachtly_ci_specs_fr, $yachtly_ci_fr_y );
	yachtly_ci_set_field( 'field_yacht_additional_description', 'Profitez de vastes ponts en teck et d’un équipage dédié.', $yachtly_ci_fr_y );
	yachtly_ci_set_field( 'field_yacht_requirements_heading', 'Conditions de réservation', $yachtly_ci_fr_y );
	yachtly_ci_set_field( 'field_yacht_requirements', $yachtly_ci_reqs_fr, $yachtly_ci_fr_y );
	yachtly_ci_set_field( 'field_yacht_show_share', 1, $yachtly_ci_fr_y );
	yachtly_ci_set_field( 'field_yacht_question_heading', 'Posez-nous votre question', $yachtly_ci_fr_y );
	yachtly_ci_set_field( 'field_yacht_question_form_shortcode', $yachtly_ci_cf7_question_fr, $yachtly_ci_fr_y );
	yachtly_ci_set_field( 'field_yacht_booking_heading', 'Réserver ce yacht', $yachtly_ci_fr_y );
	yachtly_ci_set_field( 'field_yacht_booking_form_shortcode', $yachtly_ci_cf7_booking_fr, $yachtly_ci_fr_y );
	yachtly_ci_set_field( 'field_yacht_compare_heading', 'Comparer nos yachts', $yachtly_ci_fr_y );
}

for ( $yachtly_ci_i = 1; $yachtly_ci_i <= 4; $yachtly_ci_i++ ) {
	$yachtly_ci_en_p = (int) wp_insert_post(
		array(
			'post_type'    => 'package',
			'post_status'  => 'publish',
			'post_title'   => 'Charter Package ' . $yachtly_ci_i,
			'post_excerpt' => 'Private luxury cruise package.',
			'menu_order'   => $yachtly_ci_i,
		)
	);
	$yachtly_ci_fr_p = (int) wp_insert_post(
		array(
			'post_type'    => 'package',
			'post_status'  => 'publish',
			'post_title'   => 'Forfait Croisière ' . $yachtly_ci_i,
			'post_excerpt' => 'Forfait de croisière privée.',
			'menu_order'   => $yachtly_ci_i,
		)
	);
	yachtly_ci_set_lang( $yachtly_ci_en_p, 'en' );
	yachtly_ci_set_lang( $yachtly_ci_fr_p, 'fr' );
	yachtly_ci_link_translations( $yachtly_ci_en_p, $yachtly_ci_fr_p );
	set_post_thumbnail( $yachtly_ci_en_p, $yachtly_ci_img_card );
	set_post_thumbnail( $yachtly_ci_fr_p, $yachtly_ci_img_card );
	yachtly_ci_set_field( 'field_package_price', '$90', $yachtly_ci_en_p );
	yachtly_ci_set_field( 'field_package_period', '/Per hour', $yachtly_ci_en_p );
	yachtly_ci_set_field(
		'field_package_link',
		array(
			'url'    => home_url( '/yachts/' ),
			'title'  => 'Explore',
			'target' => '',
		),
		$yachtly_ci_en_p
	);
	yachtly_ci_set_field( 'field_package_price', '90 $', $yachtly_ci_fr_p );
	yachtly_ci_set_field( 'field_package_period', '/Par heure', $yachtly_ci_fr_p );
	yachtly_ci_set_field(
		'field_package_link',
		array(
			'url'    => home_url( '/fr/nos-yachts/' ),
			'title'  => 'Découvrir',
			'target' => '',
		),
		$yachtly_ci_fr_p
	);
}

$yachtly_ci_destinations = array(
	array( 'Jamaica', 'Jamaïque', 'Atlantic', 'Atlantique' ),
	array( 'Dominic', 'Dominique', 'Caribbean', 'Caraïbes' ),
	array( 'Haiti', 'Haïti', 'Caribbean', 'Caraïbes' ),
	array( 'Mexico', 'Mexique', 'Pacific', 'Pacifique' ),
);
foreach ( $yachtly_ci_destinations as $yachtly_ci_idx => $yachtly_ci_dest ) {
	$yachtly_ci_en_d = (int) wp_insert_post(
		array(
			'post_type'   => 'destination',
			'post_status' => 'publish',
			'post_title'  => $yachtly_ci_dest[0],
			'menu_order'  => $yachtly_ci_idx + 1,
		)
	);
	$yachtly_ci_fr_d = (int) wp_insert_post(
		array(
			'post_type'   => 'destination',
			'post_status' => 'publish',
			'post_title'  => $yachtly_ci_dest[1],
			'menu_order'  => $yachtly_ci_idx + 1,
		)
	);
	yachtly_ci_set_lang( $yachtly_ci_en_d, 'en' );
	yachtly_ci_set_lang( $yachtly_ci_fr_d, 'fr' );
	yachtly_ci_link_translations( $yachtly_ci_en_d, $yachtly_ci_fr_d );
	set_post_thumbnail( $yachtly_ci_en_d, $yachtly_ci_img_card );
	set_post_thumbnail( $yachtly_ci_fr_d, $yachtly_ci_img_card );
	yachtly_ci_set_field( 'field_destination_region', $yachtly_ci_dest[2], $yachtly_ci_en_d );
	yachtly_ci_set_field( 'field_destination_secondary_image', $yachtly_ci_img_card, $yachtly_ci_en_d );
	yachtly_ci_set_field( 'field_destination_map_bg', $yachtly_ci_img_banner, $yachtly_ci_en_d );
	yachtly_ci_set_field( 'field_destination_region', $yachtly_ci_dest[3], $yachtly_ci_fr_d );
	yachtly_ci_set_field( 'field_destination_secondary_image', $yachtly_ci_img_card, $yachtly_ci_fr_d );
	yachtly_ci_set_field( 'field_destination_map_bg', $yachtly_ci_img_banner, $yachtly_ci_fr_d );
}

for ( $yachtly_ci_i = 1; $yachtly_ci_i <= 4; $yachtly_ci_i++ ) {
	$yachtly_ci_en_c = (int) wp_insert_post(
		array(
			'post_type'   => 'crew',
			'post_status' => 'publish',
			'post_title'  => 'Captain Crew ' . $yachtly_ci_i,
			'menu_order'  => $yachtly_ci_i,
		)
	);
	$yachtly_ci_fr_c = (int) wp_insert_post(
		array(
			'post_type'   => 'crew',
			'post_status' => 'publish',
			'post_title'  => 'Capitaine Équipage ' . $yachtly_ci_i,
			'menu_order'  => $yachtly_ci_i,
		)
	);
	yachtly_ci_set_lang( $yachtly_ci_en_c, 'en' );
	yachtly_ci_set_lang( $yachtly_ci_fr_c, 'fr' );
	yachtly_ci_link_translations( $yachtly_ci_en_c, $yachtly_ci_fr_c );
	set_post_thumbnail( $yachtly_ci_en_c, $yachtly_ci_img_card );
	set_post_thumbnail( $yachtly_ci_fr_c, $yachtly_ci_img_card );
	yachtly_ci_set_field( 'field_crew_role', 'Senior Captain', $yachtly_ci_en_c );
	yachtly_ci_set_field( 'field_crew_tagline', 'Seasoned yacht captain dedicated to safe, curated coastal voyages.', $yachtly_ci_en_c );
	yachtly_ci_set_field( 'field_crew_email', 'crew' . $yachtly_ci_i . '@yachtly.test', $yachtly_ci_en_c );
	yachtly_ci_set_field( 'field_crew_phone', '+1 (305) 555-010' . $yachtly_ci_i, $yachtly_ci_en_c );
	yachtly_ci_set_field( 'field_crew_website', home_url( '/our-crew/' ), $yachtly_ci_en_c );
	yachtly_ci_set_field( 'field_crew_facebook', 'https://facebook.com/yachtly', $yachtly_ci_en_c );
	yachtly_ci_set_field( 'field_crew_twitter', 'https://x.com/yachtly', $yachtly_ci_en_c );
	yachtly_ci_set_field( 'field_crew_instagram', 'https://instagram.com/yachtly', $yachtly_ci_en_c );
	yachtly_ci_set_field( 'field_crew_banner_title', 'Crew Details', $yachtly_ci_en_c );
	yachtly_ci_set_field( 'field_crew_banner_image', $yachtly_ci_img_banner, $yachtly_ci_en_c );
	yachtly_ci_set_field( 'field_crew_experience_heading', 'Personal Experience', $yachtly_ci_en_c );
	yachtly_ci_set_field( 'field_crew_experience_text', 'Over 15 years leading luxury charter crews across Mediterranean and Caribbean waters.', $yachtly_ci_en_c );
	yachtly_ci_set_field(
		'field_crew_skills',
		array(
			array(
				'label'   => 'Offshore Navigation',
				'percent' => 95,
			),
			array(
				'label'   => 'Charter Operations',
				'percent' => 90,
			),
			array(
				'label'   => 'Maritime Safety',
				'percent' => 88,
			),
		),
		$yachtly_ci_en_c
	);
	yachtly_ci_set_field( 'field_crew_contact_subtitle', 'Contact With Us Now', $yachtly_ci_en_c );
	yachtly_ci_set_field( 'field_crew_contact_heading', "Feel Free to Write Our\nYacht Specialists", $yachtly_ci_en_c );
	yachtly_ci_set_field( 'field_crew_contact_form_shortcode', $yachtly_ci_cf7_crew_en, $yachtly_ci_en_c );

	yachtly_ci_set_field( 'field_crew_role', 'Capitaine Principal', $yachtly_ci_fr_c );
	yachtly_ci_set_field( 'field_crew_tagline', 'Capitaine expérimenté dédié aux croisières privées d’exception.', $yachtly_ci_fr_c );
	yachtly_ci_set_field( 'field_crew_email', 'crew' . $yachtly_ci_i . '@yachtly.test', $yachtly_ci_fr_c );
	yachtly_ci_set_field( 'field_crew_phone', '+33 4 93 55 01 0' . $yachtly_ci_i, $yachtly_ci_fr_c );
	yachtly_ci_set_field( 'field_crew_website', home_url( '/fr/equipage/' ), $yachtly_ci_fr_c );
	yachtly_ci_set_field( 'field_crew_facebook', 'https://facebook.com/yachtly', $yachtly_ci_fr_c );
	yachtly_ci_set_field( 'field_crew_twitter', 'https://x.com/yachtly', $yachtly_ci_fr_c );
	yachtly_ci_set_field( 'field_crew_instagram', 'https://instagram.com/yachtly', $yachtly_ci_fr_c );
	yachtly_ci_set_field( 'field_crew_banner_title', 'Détails de l’équipage', $yachtly_ci_fr_c );
	yachtly_ci_set_field( 'field_crew_banner_image', $yachtly_ci_img_banner, $yachtly_ci_fr_c );
	yachtly_ci_set_field( 'field_crew_experience_heading', 'Expérience personnelle', $yachtly_ci_fr_c );
	yachtly_ci_set_field( 'field_crew_experience_text', 'Plus de 15 ans à la direction d’équipages de yachts privés en Méditerranée.', $yachtly_ci_fr_c );
	yachtly_ci_set_field(
		'field_crew_skills',
		array(
			array(
				'label'   => 'Navigation hauturière',
				'percent' => 95,
			),
			array(
				'label'   => 'Gestion de croisière',
				'percent' => 90,
			),
			array(
				'label'   => 'Sécurité maritime',
				'percent' => 88,
			),
		),
		$yachtly_ci_fr_c
	);
	yachtly_ci_set_field( 'field_crew_contact_subtitle', 'Contactez-nous dès maintenant', $yachtly_ci_fr_c );
	yachtly_ci_set_field( 'field_crew_contact_heading', "Écrivez en toute confiance à nos\nExperts du yachting", $yachtly_ci_fr_c );
	yachtly_ci_set_field( 'field_crew_contact_form_shortcode', $yachtly_ci_cf7_crew_fr, $yachtly_ci_fr_c );
}

for ( $yachtly_ci_i = 1; $yachtly_ci_i <= 3; $yachtly_ci_i++ ) {
	$yachtly_ci_en_t = (int) wp_insert_post(
		array(
			'post_type'   => 'testimonial',
			'post_status' => 'publish',
			'post_title'  => 'Guest ' . $yachtly_ci_i,
			'menu_order'  => $yachtly_ci_i,
		)
	);
	$yachtly_ci_fr_t = (int) wp_insert_post(
		array(
			'post_type'   => 'testimonial',
			'post_status' => 'publish',
			'post_title'  => 'Client ' . $yachtly_ci_i,
			'menu_order'  => $yachtly_ci_i,
		)
	);
	yachtly_ci_set_lang( $yachtly_ci_en_t, 'en' );
	yachtly_ci_set_lang( $yachtly_ci_fr_t, 'fr' );
	yachtly_ci_link_translations( $yachtly_ci_en_t, $yachtly_ci_fr_t );
	set_post_thumbnail( $yachtly_ci_en_t, $yachtly_ci_img_card );
	set_post_thumbnail( $yachtly_ci_fr_t, $yachtly_ci_img_card );
	$yachtly_ci_star_rating = 3 === $yachtly_ci_i ? 4 : 5;
	yachtly_ci_set_field( 'field_testimonial_quote', 'An unforgettable yacht charter experience from start to finish.', $yachtly_ci_en_t );
	yachtly_ci_set_field( 'field_testimonial_author_role', 'Private Guest', $yachtly_ci_en_t );
	yachtly_ci_set_field( 'field_testimonial_rating', $yachtly_ci_star_rating, $yachtly_ci_en_t );
	yachtly_ci_set_field( 'field_testimonial_quote', 'Une expérience de croisière privée inoubliable du début à la fin.', $yachtly_ci_fr_t );
	yachtly_ci_set_field( 'field_testimonial_author_role', 'Client Privé', $yachtly_ci_fr_t );
	yachtly_ci_set_field( 'field_testimonial_rating', $yachtly_ci_star_rating, $yachtly_ci_fr_t );
}

// Seed 3 EN & 3 FR blog posts (including default post ID 1 if present).
yachtly_ci_set_lang( 1, 'en' );
set_post_thumbnail( 1, $yachtly_ci_img_card );
for ( $yachtly_ci_i = 1; $yachtly_ci_i <= 3; $yachtly_ci_i++ ) {
	$yachtly_ci_en_post = ( 1 === $yachtly_ci_i ) ? 1 : (int) wp_insert_post(
		array(
			'post_type'    => 'post',
			'post_status'  => 'publish',
			'post_title'   => 'Yachting Journal Entry ' . $yachtly_ci_i,
			'post_content' => 'Insights on luxury charter voyages and coastal itineraries.',
		)
	);
	$yachtly_ci_fr_post = (int) wp_insert_post(
		array(
			'post_type'    => 'post',
			'post_status'  => 'publish',
			'post_title'   => 'Article Yachting ' . $yachtly_ci_i,
			'post_content' => 'Conseils pour réussir votre croisière côtière en yacht.',
		)
	);
	yachtly_ci_set_lang( $yachtly_ci_en_post, 'en' );
	yachtly_ci_set_lang( $yachtly_ci_fr_post, 'fr' );
	yachtly_ci_link_translations( $yachtly_ci_en_post, $yachtly_ci_fr_post );
	set_post_thumbnail( $yachtly_ci_en_post, $yachtly_ci_img_card );
	set_post_thumbnail( $yachtly_ci_fr_post, $yachtly_ci_img_card );
}

// 6. Seed T2 Homepage (EN / and FR /fr/).
$yachtly_ci_home_en = (int) wp_insert_post(
	array(
		'post_type'   => 'page',
		'post_status' => 'publish',
		'post_title'  => 'Home',
		'post_name'   => 'home',
	)
);
$yachtly_ci_home_fr = (int) wp_insert_post(
	array(
		'post_type'   => 'page',
		'post_status' => 'publish',
		'post_title'  => 'Accueil',
		'post_name'   => 'accueil',
	)
);
yachtly_ci_set_lang( $yachtly_ci_home_en, 'en' );
yachtly_ci_set_lang( $yachtly_ci_home_fr, 'fr' );
yachtly_ci_link_translations( $yachtly_ci_home_en, $yachtly_ci_home_fr );
update_option( 'show_on_front', 'page' );
update_option( 'page_on_front', $yachtly_ci_home_en );

$yachtly_ci_pricing_plans = array(
	array(
		'category' => 'Day Charter',
		'badge'    => 'Standard',
		'price'    => '$490',
		'caption'  => 'Per half day',
		'savings'  => 'Best value',
		'featured' => 0,
		'features' => "Licensed captain\nFuel included",
		'button'   => array(
			'url'    => home_url( '/yachts/' ),
			'title'  => 'Book Now',
			'target' => '',
		),
	),
	array(
		'category' => 'Sunset Luxury',
		'badge'    => 'Popular',
		'price'    => '$890',
		'caption'  => 'Per full day',
		'savings'  => 'Save 15%',
		'featured' => 1,
		'features' => "Full crew\nGourmet catering",
		'button'   => array(
			'url'    => home_url( '/yachts/' ),
			'title'  => 'Book Now',
			'target' => '',
		),
	),
	array(
		'category' => 'VIP Superyacht',
		'badge'    => 'Exclusive',
		'price'    => '$1,650',
		'caption'  => 'Per weekend',
		'savings'  => 'All inclusive',
		'featured' => 0,
		'features' => "Dedicated concierge\nWater toys",
		'button'   => array(
			'url'    => home_url( '/yachts/' ),
			'title'  => 'Book Now',
			'target' => '',
		),
	),
);

yachtly_ci_set_field( 'field_home_hero_image', $yachtly_ci_img_hero, $yachtly_ci_home_en );
yachtly_ci_set_field( 'field_home_hero_title_accent', 'Experience Luxury', $yachtly_ci_home_en );
yachtly_ci_set_field( 'field_home_hero_title_rest', 'On The Open Sea', $yachtly_ci_home_en );
yachtly_ci_set_field(
	'field_home_hero_cta',
	array(
		'url'    => home_url( '/yachts/' ),
		'title'  => 'Explore Yachts',
		'target' => '',
	),
	$yachtly_ci_home_en
);
yachtly_ci_set_field( 'field_home_fleet_subtitle', 'Our Fleet', $yachtly_ci_home_en );
yachtly_ci_set_field( 'field_home_fleet_title_accent', 'Luxury', $yachtly_ci_home_en );
yachtly_ci_set_field( 'field_home_fleet_title_rest', 'Yachts', $yachtly_ci_home_en );
yachtly_ci_set_field( 'field_home_packages_subtitle', 'Packages', $yachtly_ci_home_en );
yachtly_ci_set_field( 'field_home_packages_title_accent', 'Tailored', $yachtly_ci_home_en );
yachtly_ci_set_field( 'field_home_packages_title_rest', 'Packages', $yachtly_ci_home_en );
yachtly_ci_set_field( 'field_home_destinations_subtitle', 'Popular Destinations', $yachtly_ci_home_en );
yachtly_ci_set_field( 'field_home_destinations_title_accent', 'Explore The', $yachtly_ci_home_en );
yachtly_ci_set_field( 'field_home_destinations_title_rest', 'Finest Coasts', $yachtly_ci_home_en );
yachtly_ci_set_field( 'field_home_pricing_subtitle', 'Pricing', $yachtly_ci_home_en );
yachtly_ci_set_field( 'field_home_pricing_title_accent', 'Flexible', $yachtly_ci_home_en );
yachtly_ci_set_field( 'field_home_pricing_title_rest', 'Plans', $yachtly_ci_home_en );
yachtly_ci_set_field( 'field_home_pricing_plans', $yachtly_ci_pricing_plans, $yachtly_ci_home_en );
yachtly_ci_set_field( 'field_home_crew_subtitle', 'Our Crew', $yachtly_ci_home_en );
yachtly_ci_set_field( 'field_home_crew_title_accent', 'Meet Our', $yachtly_ci_home_en );
yachtly_ci_set_field( 'field_home_crew_title_rest', 'Cabin Crew', $yachtly_ci_home_en );
yachtly_ci_set_field( 'field_home_testimonials_subtitle', 'Testimonials', $yachtly_ci_home_en );
yachtly_ci_set_field( 'field_home_testimonials_title_accent', 'Guest', $yachtly_ci_home_en );
yachtly_ci_set_field( 'field_home_testimonials_title_rest', 'Reviews', $yachtly_ci_home_en );
yachtly_ci_set_field( 'field_home_booking_subtitle', 'Book Now', $yachtly_ci_home_en );
yachtly_ci_set_field( 'field_home_booking_title_accent', 'Reserve', $yachtly_ci_home_en );
yachtly_ci_set_field( 'field_home_booking_title_rest', 'Your Yacht', $yachtly_ci_home_en );
yachtly_ci_set_field( 'field_home_booking_form_title', 'Yacht Reservation', $yachtly_ci_home_en );
yachtly_ci_set_field( 'field_home_booking_form_shortcode', $yachtly_ci_cf7_reservation, $yachtly_ci_home_en );
yachtly_ci_set_field( 'field_home_news_subtitle', 'Latest News', $yachtly_ci_home_en );
yachtly_ci_set_field( 'field_home_news_title_accent', 'Sailing', $yachtly_ci_home_en );
yachtly_ci_set_field( 'field_home_news_title_rest', 'Journal', $yachtly_ci_home_en );

yachtly_ci_set_field( 'field_home_hero_image', $yachtly_ci_img_hero, $yachtly_ci_home_fr );
yachtly_ci_set_field( 'field_home_hero_title_accent', 'Vivez le luxe', $yachtly_ci_home_fr );
yachtly_ci_set_field( 'field_home_hero_title_rest', 'en pleine mer', $yachtly_ci_home_fr );
yachtly_ci_set_field(
	'field_home_hero_cta',
	array(
		'url'    => home_url( '/fr/nos-yachts/' ),
		'title'  => 'Voir nos yachts',
		'target' => '',
	),
	$yachtly_ci_home_fr
);

// 7. Seed T3 About Us (EN /about/ and FR /fr/a-propos/).
$yachtly_ci_about_en = (int) wp_insert_post(
	array(
		'post_type'   => 'page',
		'post_status' => 'publish',
		'post_title'  => 'About Us',
		'post_name'   => 'about',
	)
);
$yachtly_ci_about_fr = (int) wp_insert_post(
	array(
		'post_type'   => 'page',
		'post_status' => 'publish',
		'post_title'  => 'À propos',
		'post_name'   => 'a-propos',
	)
);
update_post_meta( $yachtly_ci_about_en, '_wp_page_template', 'template-about.php' );
update_post_meta( $yachtly_ci_about_fr, '_wp_page_template', 'template-about.php' );
yachtly_ci_set_lang( $yachtly_ci_about_en, 'en' );
yachtly_ci_set_lang( $yachtly_ci_about_fr, 'fr' );
yachtly_ci_link_translations( $yachtly_ci_about_en, $yachtly_ci_about_fr );

$yachtly_ci_why_items = array(
	array(
		'icon'  => $yachtly_ci_img_card,
		'title' => 'Professional Crew',
		'text'  => 'Experienced captains and staff.',
	),
	array(
		'icon'  => $yachtly_ci_img_card,
		'title' => 'Luxury Comfort',
		'text'  => 'Modern suites and deck lounges.',
	),
	array(
		'icon'  => $yachtly_ci_img_card,
		'title' => 'Safe Fleet',
		'text'  => 'Maintained to strict standards.',
	),
	array(
		'icon'  => $yachtly_ci_img_card,
		'title' => 'Clear Pricing',
		'text'  => 'Transparent charter rates.',
	),
);

foreach ( array( array( $yachtly_ci_about_en, 'About Us', 'Luxury Yachting Experience', 'Our Fleet', 'Packages', 'Why Choose Us', 'Cabin Crew' ), array( $yachtly_ci_about_fr, 'À propos', 'Expérience Yachting de Luxe', 'Notre Flotte', 'Forfaits', 'Pourquoi Nous', 'Notre Équipage' ) ) as $yachtly_ci_ab ) {
	yachtly_ci_set_field( 'field_about_banner_title', $yachtly_ci_ab[1], $yachtly_ci_ab[0] );
	yachtly_ci_set_field( 'field_about_banner_image', $yachtly_ci_img_banner, $yachtly_ci_ab[0] );
	yachtly_ci_set_field( 'field_about_intro_subtitle', $yachtly_ci_ab[1], $yachtly_ci_ab[0] );
	yachtly_ci_set_field( 'field_about_intro_title_accent', $yachtly_ci_ab[2], $yachtly_ci_ab[0] );
	yachtly_ci_set_field( 'field_about_intro_text', 'Private charters built around your itinerary.', $yachtly_ci_ab[0] );
	yachtly_ci_set_field( 'field_about_intro_highlights', array( array( 'text' => 'Certified captains' ), array( 'text' => 'Custom itineraries' ), array( 'text' => 'Five-star hospitality' ) ), $yachtly_ci_ab[0] );
	yachtly_ci_set_field( 'field_about_fleet_subtitle', $yachtly_ci_ab[3], $yachtly_ci_ab[0] );
	yachtly_ci_set_field( 'field_about_fleet_title_accent', $yachtly_ci_ab[3], $yachtly_ci_ab[0] );
	yachtly_ci_set_field( 'field_about_packages_subtitle', $yachtly_ci_ab[4], $yachtly_ci_ab[0] );
	yachtly_ci_set_field( 'field_about_packages_title_accent', $yachtly_ci_ab[4], $yachtly_ci_ab[0] );
	yachtly_ci_set_field( 'field_about_video_image', $yachtly_ci_img_banner, $yachtly_ci_ab[0] );
	yachtly_ci_set_field( 'field_about_video_url', 'https://www.youtube.com/watch?v=dQw4w9WgXcQ', $yachtly_ci_ab[0] );
	yachtly_ci_set_field( 'field_about_video_label', 'Watch yacht tour video', $yachtly_ci_ab[0] );
	yachtly_ci_set_field( 'field_about_why_subtitle', $yachtly_ci_ab[5], $yachtly_ci_ab[0] );
	yachtly_ci_set_field( 'field_about_why_title_accent', $yachtly_ci_ab[5], $yachtly_ci_ab[0] );
	yachtly_ci_set_field( 'field_about_why_items', $yachtly_ci_why_items, $yachtly_ci_ab[0] );
	yachtly_ci_set_field( 'field_about_crew_subtitle', $yachtly_ci_ab[6], $yachtly_ci_ab[0] );
	yachtly_ci_set_field( 'field_about_crew_title_accent', $yachtly_ci_ab[6], $yachtly_ci_ab[0] );
}

// 8. Seed T4 Yachts Listing (EN /yachts/ and FR /fr/nos-yachts/).
$yachtly_ci_yachts_en = (int) wp_insert_post(
	array(
		'post_type'   => 'page',
		'post_status' => 'publish',
		'post_title'  => 'Yachts',
		'post_name'   => 'yachts',
	)
);
$yachtly_ci_yachts_fr = (int) wp_insert_post(
	array(
		'post_type'   => 'page',
		'post_status' => 'publish',
		'post_title'  => 'Yachts',
		'post_name'   => 'nos-yachts',
	)
);
update_post_meta( $yachtly_ci_yachts_en, '_wp_page_template', 'template-yachts.php' );
update_post_meta( $yachtly_ci_yachts_fr, '_wp_page_template', 'template-yachts.php' );
yachtly_ci_set_lang( $yachtly_ci_yachts_en, 'en' );
yachtly_ci_set_lang( $yachtly_ci_yachts_fr, 'fr' );
yachtly_ci_link_translations( $yachtly_ci_yachts_en, $yachtly_ci_yachts_fr );

yachtly_ci_set_field( 'field_yachts_banner_title', 'Yacht Sell', $yachtly_ci_yachts_en );
yachtly_ci_set_field( 'field_yachts_banner_breadcrumb', 'Yacht', $yachtly_ci_yachts_en );
yachtly_ci_set_field( 'field_yachts_banner_image', $yachtly_ci_img_banner, $yachtly_ci_yachts_en );
yachtly_ci_set_field( 'field_yachts_per_page', 9, $yachtly_ci_yachts_en );
yachtly_ci_set_field( 'field_yachts_empty_text', 'No yachts are currently available.', $yachtly_ci_yachts_en );

yachtly_ci_set_field( 'field_yachts_banner_title', 'Nos Yachts', $yachtly_ci_yachts_fr );
yachtly_ci_set_field( 'field_yachts_banner_breadcrumb', 'Yachts', $yachtly_ci_yachts_fr );
yachtly_ci_set_field( 'field_yachts_banner_image', $yachtly_ci_img_banner, $yachtly_ci_yachts_fr );
yachtly_ci_set_field( 'field_yachts_per_page', 9, $yachtly_ci_yachts_fr );
yachtly_ci_set_field( 'field_yachts_empty_text', 'Aucun yacht n’est disponible.', $yachtly_ci_yachts_fr );

// 9. Seed T5 Destinations (EN /destinations/ and FR /fr/nos-destinations/).
$yachtly_ci_dest_en = (int) wp_insert_post(
	array(
		'post_type'   => 'page',
		'post_status' => 'publish',
		'post_title'  => 'Destinations',
		'post_name'   => 'destinations',
	)
);
$yachtly_ci_dest_fr = (int) wp_insert_post(
	array(
		'post_type'   => 'page',
		'post_status' => 'publish',
		'post_title'  => 'Destinations',
		'post_name'   => 'nos-destinations',
	)
);
update_post_meta( $yachtly_ci_dest_en, '_wp_page_template', 'template-destination.php' );
update_post_meta( $yachtly_ci_dest_fr, '_wp_page_template', 'template-destination.php' );
yachtly_ci_set_lang( $yachtly_ci_dest_en, 'en' );
yachtly_ci_set_lang( $yachtly_ci_dest_fr, 'fr' );
yachtly_ci_link_translations( $yachtly_ci_dest_en, $yachtly_ci_dest_fr );

yachtly_ci_set_field( 'field_dest_page_banner_title', 'Destination', $yachtly_ci_dest_en );
yachtly_ci_set_field( 'field_dest_page_banner_breadcrumb', 'Destination', $yachtly_ci_dest_en );
yachtly_ci_set_field( 'field_dest_page_banner_image', $yachtly_ci_img_banner, $yachtly_ci_dest_en );
yachtly_ci_set_field( 'field_dest_page_subtitle', 'popular destination', $yachtly_ci_dest_en );
yachtly_ci_set_field( 'field_dest_page_title_accent', 'Explore The', $yachtly_ci_dest_en );
yachtly_ci_set_field( 'field_dest_page_title_rest', 'World’s Finest Coastal Destinations', $yachtly_ci_dest_en );
yachtly_ci_set_field( 'field_dest_page_max_items', 6, $yachtly_ci_dest_en );

yachtly_ci_set_field( 'field_dest_page_banner_title', 'Destinations', $yachtly_ci_dest_fr );
yachtly_ci_set_field( 'field_dest_page_banner_breadcrumb', 'Destinations', $yachtly_ci_dest_fr );
yachtly_ci_set_field( 'field_dest_page_banner_image', $yachtly_ci_img_banner, $yachtly_ci_dest_fr );
yachtly_ci_set_field( 'field_dest_page_subtitle', 'destinations populaires', $yachtly_ci_dest_fr );
yachtly_ci_set_field( 'field_dest_page_title_accent', 'Explorez les', $yachtly_ci_dest_fr );
yachtly_ci_set_field( 'field_dest_page_title_rest', 'plus belles côtes du monde', $yachtly_ci_dest_fr );
yachtly_ci_set_field( 'field_dest_page_max_items', 6, $yachtly_ci_dest_fr );

// 10. Seed T6 Packages (EN /packages/ and FR /fr/forfaits/).
$yachtly_ci_packages_en = (int) wp_insert_post(
	array(
		'post_type'   => 'page',
		'post_status' => 'publish',
		'post_title'  => 'Packages',
		'post_name'   => 'packages',
	)
);
$yachtly_ci_packages_fr = (int) wp_insert_post(
	array(
		'post_type'   => 'page',
		'post_status' => 'publish',
		'post_title'  => 'Forfaits',
		'post_name'   => 'forfaits',
	)
);
update_post_meta( $yachtly_ci_packages_en, '_wp_page_template', 'template-packages.php' );
update_post_meta( $yachtly_ci_packages_fr, '_wp_page_template', 'template-packages.php' );
yachtly_ci_set_lang( $yachtly_ci_packages_en, 'en' );
yachtly_ci_set_lang( $yachtly_ci_packages_fr, 'fr' );
yachtly_ci_link_translations( $yachtly_ci_packages_en, $yachtly_ci_packages_fr );

yachtly_ci_set_field( 'field_pkg_page_banner_title', 'Packages', $yachtly_ci_packages_en );
yachtly_ci_set_field( 'field_pkg_page_banner_breadcrumb', 'Packages', $yachtly_ci_packages_en );
yachtly_ci_set_field( 'field_pkg_page_banner_image', $yachtly_ci_img_banner, $yachtly_ci_packages_en );
yachtly_ci_set_field( 'field_pkg_page_subtitle', 'PACKAGES', $yachtly_ci_packages_en );
yachtly_ci_set_field( 'field_pkg_page_title_accent', 'Choose Your', $yachtly_ci_packages_en );
yachtly_ci_set_field( 'field_pkg_page_title_rest', 'Perfect Sea Experience', $yachtly_ci_packages_en );
yachtly_ci_set_field(
	'field_pkg_page_cta',
	array(
		'title'  => 'Explore All',
		'url'    => home_url( '/yachts/' ),
		'target' => '',
	),
	$yachtly_ci_packages_en
);
yachtly_ci_set_field( 'field_pkg_page_max_items', 12, $yachtly_ci_packages_en );
yachtly_ci_set_field( 'field_pkg_page_empty_text', 'No charter packages are currently available.', $yachtly_ci_packages_en );

yachtly_ci_set_field( 'field_pkg_page_banner_title', 'Forfaits', $yachtly_ci_packages_fr );
yachtly_ci_set_field( 'field_pkg_page_banner_breadcrumb', 'Forfaits', $yachtly_ci_packages_fr );
yachtly_ci_set_field( 'field_pkg_page_banner_image', $yachtly_ci_img_banner, $yachtly_ci_packages_fr );
yachtly_ci_set_field( 'field_pkg_page_subtitle', 'FORFAITS', $yachtly_ci_packages_fr );
yachtly_ci_set_field( 'field_pkg_page_title_accent', 'Choisissez votre', $yachtly_ci_packages_fr );
yachtly_ci_set_field( 'field_pkg_page_title_rest', 'Expérience en mer idéale', $yachtly_ci_packages_fr );
yachtly_ci_set_field(
	'field_pkg_page_cta',
	array(
		'title'  => 'Voir tout',
		'url'    => home_url( '/fr/nos-yachts/' ),
		'target' => '',
	),
	$yachtly_ci_packages_fr
);
yachtly_ci_set_field( 'field_pkg_page_max_items', 12, $yachtly_ci_packages_fr );
yachtly_ci_set_field( 'field_pkg_page_empty_text', 'Aucun forfait de croisière n’est disponible pour le moment.', $yachtly_ci_packages_fr );

// 11. Seed T7 Pricing (EN /pricing/ and FR /fr/tarifs/).
$yachtly_ci_pricing_en = (int) wp_insert_post(
	array(
		'post_type'   => 'page',
		'post_status' => 'publish',
		'post_title'  => 'Pricing',
		'post_name'   => 'pricing',
	)
);
$yachtly_ci_pricing_fr = (int) wp_insert_post(
	array(
		'post_type'   => 'page',
		'post_status' => 'publish',
		'post_title'  => 'Tarifs',
		'post_name'   => 'tarifs',
	)
);
update_post_meta( $yachtly_ci_pricing_en, '_wp_page_template', 'template-pricing.php' );
update_post_meta( $yachtly_ci_pricing_fr, '_wp_page_template', 'template-pricing.php' );
yachtly_ci_set_lang( $yachtly_ci_pricing_en, 'en' );
yachtly_ci_set_lang( $yachtly_ci_pricing_fr, 'fr' );
yachtly_ci_link_translations( $yachtly_ci_pricing_en, $yachtly_ci_pricing_fr );

$yachtly_ci_t7_plans_en = array(
	array(
		'category' => 'Luxury Yacht',
		'badge'    => 'Premium Package',
		'price'    => '$450',
		'caption'  => 'Per visit (up to 2 bed / 1 bath)',
		'savings'  => 'Save 35%',
		'featured' => 0,
		'features' => "5 Hours Private Yacht Tour\nGourmet Dining Included\nWater Sports Activities\nSunset Viewing Experience\nPrivate room facilities\nFree Support",
		'button'   => array(
			'title'  => 'Select Plan',
			'url'    => home_url( '/yachts/' ),
			'target' => '',
		),
	),
	array(
		'category' => 'Luxury Yacht',
		'badge'    => 'VIP Luxury Package',
		'price'    => '$120',
		'caption'  => 'Per visit (up to 3 bed / 2 bath)',
		'savings'  => 'Save 50%',
		'featured' => 1,
		'features' => "Private Chef & Premium Service\nFull-Day Yacht Experience\nEntertainment & Music Setup\nExclusive Island Visit\nPrivate room facilities\nFree Support",
		'button'   => array(
			'title'  => 'Select Plan',
			'url'    => home_url( '/yachts/' ),
			'target' => '',
		),
	),
	array(
		'category' => 'Luxury Yacht',
		'badge'    => 'Ultimate Package',
		'price'    => '$170',
		'caption'  => 'Per visit (up to 3 bed / 2 bath)',
		'savings'  => 'Save 75%',
		'featured' => 0,
		'features' => "Personalized Travel Experience\nOvernight Luxury Stay\nUnlimited Food & Beverages\nPremium Suites & Ocean Views\nPrivate room facilities\nFree Support",
		'button'   => array(
			'title'  => 'Select Plan',
			'url'    => home_url( '/yachts/' ),
			'target' => '',
		),
	),
);

$yachtly_ci_t7_plans_fr = array(
	array(
		'category' => 'Yacht de Luxe',
		'badge'    => 'Forfait Premium',
		'price'    => '450 $',
		'caption'  => 'Par sortie (jusqu’à 2 cabines / 1 salle de bain)',
		'savings'  => 'Économisez 35 %',
		'featured' => 0,
		'features' => "Excursion privée en yacht de 5 heures\nDîner gastronomique inclus\nActivités nautiques à bord\nCroisière au coucher du soleil\nCabines privées équipées\nAssistance gratuite",
		'button'   => array(
			'title'  => 'Choisir ce forfait',
			'url'    => home_url( '/fr/nos-yachts/' ),
			'target' => '',
		),
	),
	array(
		'category' => 'Yacht de Luxe',
		'badge'    => 'Forfait VIP Luxe',
		'price'    => '120 $',
		'caption'  => 'Par sortie (jusqu’à 3 cabines / 2 salles de bain)',
		'savings'  => 'Économisez 50 %',
		'featured' => 1,
		'features' => "Chef privé et service haut de gamme\nJournée complète en yacht\nSonorisation et divertissement à bord\nEscale exclusive sur une île\nCabines privées équipées\nAssistance gratuite",
		'button'   => array(
			'title'  => 'Choisir ce forfait',
			'url'    => home_url( '/fr/nos-yachts/' ),
			'target' => '',
		),
	),
	array(
		'category' => 'Yacht de Luxe',
		'badge'    => 'Forfait Ultime',
		'price'    => '170 $',
		'caption'  => 'Par sortie (jusqu’à 3 cabines / 2 salles de bain)',
		'savings'  => 'Économisez 75 %',
		'featured' => 0,
		'features' => "Itinéraire de voyage sur mesure\nSéjour de luxe avec nuit à bord\nGastronomie et boissons illimitées\nSuites prestige et vue panoramique\nCabines privées équipées\nAssistance gratuite",
		'button'   => array(
			'title'  => 'Choisir ce forfait',
			'url'    => home_url( '/fr/nos-yachts/' ),
			'target' => '',
		),
	),
);

yachtly_ci_set_field( 'field_pricing_page_banner_title', 'Pricing', $yachtly_ci_pricing_en );
yachtly_ci_set_field( 'field_pricing_page_banner_breadcrumb', 'Pricing', $yachtly_ci_pricing_en );
yachtly_ci_set_field( 'field_pricing_page_banner_image', $yachtly_ci_img_banner, $yachtly_ci_pricing_en );
yachtly_ci_set_field( 'field_pricing_page_plans', $yachtly_ci_t7_plans_en, $yachtly_ci_pricing_en );
yachtly_ci_set_field(
	'field_pricing_page_guarantees',
	array(
		array( 'text' => 'Get 30 Day Free Trial' ),
		array( 'text' => 'No Any Hidden Fees Pay' ),
		array( 'text' => 'You Can Cancel Anytime' ),
	),
	$yachtly_ci_pricing_en
);
yachtly_ci_set_field( 'field_pricing_page_empty_text', 'No pricing plans are currently available.', $yachtly_ci_pricing_en );

yachtly_ci_set_field( 'field_pricing_page_banner_title', 'Tarifs', $yachtly_ci_pricing_fr );
yachtly_ci_set_field( 'field_pricing_page_banner_breadcrumb', 'Tarifs', $yachtly_ci_pricing_fr );
yachtly_ci_set_field( 'field_pricing_page_banner_image', $yachtly_ci_img_banner, $yachtly_ci_pricing_fr );
yachtly_ci_set_field( 'field_pricing_page_plans', $yachtly_ci_t7_plans_fr, $yachtly_ci_pricing_fr );
yachtly_ci_set_field(
	'field_pricing_page_guarantees',
	array(
		array( 'text' => 'Essai gratuit de 30 jours' ),
		array( 'text' => 'Aucun frais caché' ),
		array( 'text' => 'Annulation à tout moment' ),
	),
	$yachtly_ci_pricing_fr
);
yachtly_ci_set_field( 'field_pricing_page_empty_text', 'Aucun tarif n’est disponible pour le moment.', $yachtly_ci_pricing_fr );

// 13. Seed T8 Our Crew listing pages (EN /our-crew/ & FR /fr/equipage/).
$yachtly_ci_crew_page_en = (int) wp_insert_post(
	array(
		'post_type'   => 'page',
		'post_status' => 'publish',
		'post_title'  => 'Our Crew',
		'post_name'   => 'our-crew',
	)
);
$yachtly_ci_crew_page_fr = (int) wp_insert_post(
	array(
		'post_type'   => 'page',
		'post_status' => 'publish',
		'post_title'  => 'Notre Équipage',
		'post_name'   => 'equipage',
	)
);
yachtly_ci_set_lang( $yachtly_ci_crew_page_en, 'en' );
yachtly_ci_set_lang( $yachtly_ci_crew_page_fr, 'fr' );
yachtly_ci_link_translations( $yachtly_ci_crew_page_en, $yachtly_ci_crew_page_fr );
update_post_meta( $yachtly_ci_crew_page_en, '_wp_page_template', 'template-crew.php' );
update_post_meta( $yachtly_ci_crew_page_fr, '_wp_page_template', 'template-crew.php' );

yachtly_ci_set_field( 'field_crew_page_banner_title', 'Our Crew', $yachtly_ci_crew_page_en );
yachtly_ci_set_field( 'field_crew_page_banner_breadcrumb', 'Our Crew', $yachtly_ci_crew_page_en );
yachtly_ci_set_field( 'field_crew_page_banner_image', $yachtly_ci_img_banner, $yachtly_ci_crew_page_en );
yachtly_ci_set_field( 'field_crew_page_per_page', 8, $yachtly_ci_crew_page_en );
yachtly_ci_set_field( 'field_crew_page_empty_text', 'No crew members are currently listed.', $yachtly_ci_crew_page_en );

yachtly_ci_set_field( 'field_crew_page_banner_title', 'Notre Équipage', $yachtly_ci_crew_page_fr );
yachtly_ci_set_field( 'field_crew_page_banner_breadcrumb', 'Notre Équipage', $yachtly_ci_crew_page_fr );
yachtly_ci_set_field( 'field_crew_page_banner_image', $yachtly_ci_img_banner, $yachtly_ci_crew_page_fr );
yachtly_ci_set_field( 'field_crew_page_per_page', 8, $yachtly_ci_crew_page_fr );
yachtly_ci_set_field( 'field_crew_page_empty_text', 'Aucun membre d’équipage n’est actuellement affiché.', $yachtly_ci_crew_page_fr );

// 14. Seed T9 Testimonials pages (EN /testimonials/ & FR /fr/temoignages/).
$yachtly_ci_testi_page_en = (int) wp_insert_post(
	array(
		'post_type'   => 'page',
		'post_status' => 'publish',
		'post_title'  => 'Testimonials',
		'post_name'   => 'testimonials',
	)
);
$yachtly_ci_testi_page_fr = (int) wp_insert_post(
	array(
		'post_type'   => 'page',
		'post_status' => 'publish',
		'post_title'  => 'Témoignages',
		'post_name'   => 'temoignages',
	)
);
yachtly_ci_set_lang( $yachtly_ci_testi_page_en, 'en' );
yachtly_ci_set_lang( $yachtly_ci_testi_page_fr, 'fr' );
yachtly_ci_link_translations( $yachtly_ci_testi_page_en, $yachtly_ci_testi_page_fr );
update_post_meta( $yachtly_ci_testi_page_en, '_wp_page_template', 'template-testimonials.php' );
update_post_meta( $yachtly_ci_testi_page_fr, '_wp_page_template', 'template-testimonials.php' );

yachtly_ci_set_field( 'field_testimonials_page_banner_title', 'Testimonial', $yachtly_ci_testi_page_en );
yachtly_ci_set_field( 'field_testimonials_page_banner_breadcrumb', 'Testimonial', $yachtly_ci_testi_page_en );
yachtly_ci_set_field( 'field_testimonials_page_banner_image', $yachtly_ci_img_banner, $yachtly_ci_testi_page_en );
yachtly_ci_set_field( 'field_testimonials_page_subtitle', 'Testimonial', $yachtly_ci_testi_page_en );
yachtly_ci_set_field( 'field_testimonials_page_title_accent', 'Experiences', $yachtly_ci_testi_page_en );
yachtly_ci_set_field( 'field_testimonials_page_title_rest', 'That Define Excellence', $yachtly_ci_testi_page_en );
yachtly_ci_set_field( 'field_testimonials_page_rating_score', '4.8', $yachtly_ci_testi_page_en );
yachtly_ci_set_field( 'field_testimonials_page_rating_stars', 5, $yachtly_ci_testi_page_en );
yachtly_ci_set_field( 'field_testimonials_page_rating_note', "From 3k Members,\nReviewed by Google", $yachtly_ci_testi_page_en );
yachtly_ci_set_field( 'field_testimonials_page_feature_image', $yachtly_ci_img_card, $yachtly_ci_testi_page_en );
yachtly_ci_set_field( 'field_testimonials_page_max_items', 6, $yachtly_ci_testi_page_en );
yachtly_ci_set_field( 'field_testimonials_page_empty_text', 'No client testimonials are currently available.', $yachtly_ci_testi_page_en );

yachtly_ci_set_field( 'field_testimonials_page_banner_title', 'Témoignages', $yachtly_ci_testi_page_fr );
yachtly_ci_set_field( 'field_testimonials_page_banner_breadcrumb', 'Témoignages', $yachtly_ci_testi_page_fr );
yachtly_ci_set_field( 'field_testimonials_page_banner_image', $yachtly_ci_img_banner, $yachtly_ci_testi_page_fr );
yachtly_ci_set_field( 'field_testimonials_page_subtitle', 'Témoignages', $yachtly_ci_testi_page_fr );
yachtly_ci_set_field( 'field_testimonials_page_title_accent', 'Des expériences', $yachtly_ci_testi_page_fr );
yachtly_ci_set_field( 'field_testimonials_page_title_rest', 'qui définissent l’excellence', $yachtly_ci_testi_page_fr );
yachtly_ci_set_field( 'field_testimonials_page_rating_score', '4.8', $yachtly_ci_testi_page_fr );
yachtly_ci_set_field( 'field_testimonials_page_rating_stars', 5, $yachtly_ci_testi_page_fr );
yachtly_ci_set_field( 'field_testimonials_page_rating_note', "Sur 3 000 membres,\nAvis vérifiés Google", $yachtly_ci_testi_page_fr );
yachtly_ci_set_field( 'field_testimonials_page_feature_image', $yachtly_ci_img_card, $yachtly_ci_testi_page_fr );
yachtly_ci_set_field( 'field_testimonials_page_max_items', 6, $yachtly_ci_testi_page_fr );
yachtly_ci_set_field( 'field_testimonials_page_empty_text', 'Aucun témoignage client n’est disponible pour le moment.', $yachtly_ci_testi_page_fr );

// 15. Seed T10 FAQ pages (EN /faq/ & FR /fr/questions-frequentes/).
$yachtly_ci_faq_page_en = (int) wp_insert_post(
	array(
		'post_type'   => 'page',
		'post_status' => 'publish',
		'post_title'  => 'FAQ',
		'post_name'   => 'faq',
	)
);
$yachtly_ci_faq_page_fr = (int) wp_insert_post(
	array(
		'post_type'   => 'page',
		'post_status' => 'publish',
		'post_title'  => 'FAQ',
		'post_name'   => 'questions-frequentes',
	)
);
yachtly_ci_set_lang( $yachtly_ci_faq_page_en, 'en' );
yachtly_ci_set_lang( $yachtly_ci_faq_page_fr, 'fr' );
yachtly_ci_link_translations( $yachtly_ci_faq_page_en, $yachtly_ci_faq_page_fr );
update_post_meta( $yachtly_ci_faq_page_en, '_wp_page_template', 'template-faq.php' );
update_post_meta( $yachtly_ci_faq_page_fr, '_wp_page_template', 'template-faq.php' );

$yachtly_ci_faq_answer_en = 'Absolutely. We specialize in romantic stays and celebrations, offering curated packages that include private dining, room décor, and personalized surprises.';
$yachtly_ci_faq_answer_fr = 'Absolument. Nous sommes spécialisés dans les séjours romantiques et les célébrations, avec des forfaits sur mesure incluant dîners privés, décoration dédiée et attentions personnalisées.';

$yachtly_ci_faq_items_en = array(
	array(
		'question'        => 'What time is check-in and check-out?',
		'answer'          => $yachtly_ci_faq_answer_en,
		'open_by_default' => 0,
	),
	array(
		'question'        => 'Can I schedule a private viewing of the property?',
		'answer'          => $yachtly_ci_faq_answer_en,
		'open_by_default' => 0,
	),
	array(
		'question'        => 'Is the hotel suitable for honeymooners or special occasions?',
		'answer'          => $yachtly_ci_faq_answer_en,
		'open_by_default' => 1,
	),
	array(
		'question'        => 'Is breakfast included with the stay?',
		'answer'          => $yachtly_ci_faq_answer_en,
		'open_by_default' => 0,
	),
	array(
		'question'        => 'Do you have spa and wellness facilities?',
		'answer'          => $yachtly_ci_faq_answer_en,
		'open_by_default' => 0,
	),
);

$yachtly_ci_faq_items_fr = array(
	array(
		'question'        => 'Quels sont les horaires d’arrivée et de départ ?',
		'answer'          => $yachtly_ci_faq_answer_fr,
		'open_by_default' => 0,
	),
	array(
		'question'        => 'Puis-je planifier une visite privée ?',
		'answer'          => $yachtly_ci_faq_answer_fr,
		'open_by_default' => 0,
	),
	array(
		'question'        => 'Est-ce adapté aux lunes de miel ou aux occasions spéciales ?',
		'answer'          => $yachtly_ci_faq_answer_fr,
		'open_by_default' => 1,
	),
	array(
		'question'        => 'Le petit-déjeuner est-il inclus dans le séjour ?',
		'answer'          => $yachtly_ci_faq_answer_fr,
		'open_by_default' => 0,
	),
	array(
		'question'        => 'Disposez-vous d’installations de spa et de bien-être ?',
		'answer'          => $yachtly_ci_faq_answer_fr,
		'open_by_default' => 0,
	),
);

yachtly_ci_set_field( 'field_faq_page_banner_title', 'FAQ', $yachtly_ci_faq_page_en );
yachtly_ci_set_field( 'field_faq_page_banner_breadcrumb', 'FAQ', $yachtly_ci_faq_page_en );
yachtly_ci_set_field( 'field_faq_page_banner_image', $yachtly_ci_img_banner, $yachtly_ci_faq_page_en );
yachtly_ci_set_field( 'field_faq_page_subtitle', 'faqs', $yachtly_ci_faq_page_en );
yachtly_ci_set_field( 'field_faq_page_title_rest', 'Have Questions in your mind?', $yachtly_ci_faq_page_en );
yachtly_ci_set_field( 'field_faq_page_items', $yachtly_ci_faq_items_en, $yachtly_ci_faq_page_en );
yachtly_ci_set_field( 'field_faq_page_empty_text', 'No frequently asked questions are currently available.', $yachtly_ci_faq_page_en );

yachtly_ci_set_field( 'field_faq_page_banner_title', 'FAQ', $yachtly_ci_faq_page_fr );
yachtly_ci_set_field( 'field_faq_page_banner_breadcrumb', 'FAQ', $yachtly_ci_faq_page_fr );
yachtly_ci_set_field( 'field_faq_page_banner_image', $yachtly_ci_img_banner, $yachtly_ci_faq_page_fr );
yachtly_ci_set_field( 'field_faq_page_subtitle', 'faqs', $yachtly_ci_faq_page_fr );
yachtly_ci_set_field( 'field_faq_page_title_rest', 'Avez-vous des questions en tête ?', $yachtly_ci_faq_page_fr );
yachtly_ci_set_field( 'field_faq_page_items', $yachtly_ci_faq_items_fr, $yachtly_ci_faq_page_fr );
yachtly_ci_set_field( 'field_faq_page_empty_text', 'Aucune question fréquente n’est disponible pour le moment.', $yachtly_ci_faq_page_fr );

// 16. Seed T11 News / Blog pages (EN /news/ & FR /fr/actualites/), categories, tags, extra posts for pagination, and comments.
$yachtly_ci_news_page_en = (int) wp_insert_post(
	array(
		'post_type'   => 'page',
		'post_status' => 'publish',
		'post_title'  => 'News',
		'post_name'   => 'news',
	)
);
$yachtly_ci_news_page_fr = (int) wp_insert_post(
	array(
		'post_type'   => 'page',
		'post_status' => 'publish',
		'post_title'  => 'Actualités',
		'post_name'   => 'actualites',
	)
);
yachtly_ci_set_lang( $yachtly_ci_news_page_en, 'en' );
yachtly_ci_set_lang( $yachtly_ci_news_page_fr, 'fr' );
yachtly_ci_link_translations( $yachtly_ci_news_page_en, $yachtly_ci_news_page_fr );
update_option( 'page_for_posts', $yachtly_ci_news_page_en );
update_option( 'posts_per_page', 6 );

yachtly_ci_set_field( 'field_news_page_banner_title', 'News Grid', $yachtly_ci_news_page_en );
yachtly_ci_set_field( 'field_news_page_banner_breadcrumb', 'News', $yachtly_ci_news_page_en );
yachtly_ci_set_field( 'field_news_page_banner_image', $yachtly_ci_img_banner, $yachtly_ci_news_page_en );
yachtly_ci_set_field( 'field_news_sidebar_latest_title', 'Latest Posts', $yachtly_ci_news_page_en );
yachtly_ci_set_field( 'field_news_sidebar_categories_title', 'Categories', $yachtly_ci_news_page_en );
yachtly_ci_set_field( 'field_news_sidebar_tags_title', 'Tags', $yachtly_ci_news_page_en );
yachtly_ci_set_field( 'field_news_sidebar_comments_title', 'Recent Comments', $yachtly_ci_news_page_en );

yachtly_ci_set_field( 'field_news_page_banner_title', 'Actualités', $yachtly_ci_news_page_fr );
yachtly_ci_set_field( 'field_news_page_banner_breadcrumb', 'Actualités', $yachtly_ci_news_page_fr );
yachtly_ci_set_field( 'field_news_page_banner_image', $yachtly_ci_img_banner, $yachtly_ci_news_page_fr );
yachtly_ci_set_field( 'field_news_sidebar_latest_title', 'Derniers articles', $yachtly_ci_news_page_fr );
yachtly_ci_set_field( 'field_news_sidebar_categories_title', 'Catégories', $yachtly_ci_news_page_fr );
yachtly_ci_set_field( 'field_news_sidebar_tags_title', 'Étiquettes', $yachtly_ci_news_page_fr );
yachtly_ci_set_field( 'field_news_sidebar_comments_title', 'Commentaires récents', $yachtly_ci_news_page_fr );

$yachtly_ci_cat_en_res = wp_insert_term( 'Luxury Yacht', 'category', array( 'slug' => 'luxury-yacht' ) );
$yachtly_ci_cat_en_id  = is_wp_error( $yachtly_ci_cat_en_res ) ? (int) $yachtly_ci_cat_en_res->get_error_data( 'term_exists' ) : (int) $yachtly_ci_cat_en_res['term_id'];
$yachtly_ci_cat_fr_res = wp_insert_term( 'Yachts de luxe', 'category', array( 'slug' => 'yachts-de-luxe' ) );
$yachtly_ci_cat_fr_id  = is_wp_error( $yachtly_ci_cat_fr_res ) ? (int) $yachtly_ci_cat_fr_res->get_error_data( 'term_exists' ) : (int) $yachtly_ci_cat_fr_res['term_id'];
if ( function_exists( 'pll_set_term_language' ) ) {
	pll_set_term_language( $yachtly_ci_cat_en_id, 'en' );
	pll_set_term_language( $yachtly_ci_cat_fr_id, 'fr' );
	pll_save_term_translations(
		array(
			'en' => $yachtly_ci_cat_en_id,
			'fr' => $yachtly_ci_cat_fr_id,
		)
	);
}

$yachtly_ci_tag_en_res = wp_insert_term( 'Luxury Yacht', 'post_tag', array( 'slug' => 'tag-luxury-yacht' ) );
$yachtly_ci_tag_en_id  = is_wp_error( $yachtly_ci_tag_en_res ) ? (int) $yachtly_ci_tag_en_res->get_error_data( 'term_exists' ) : (int) $yachtly_ci_tag_en_res['term_id'];
$yachtly_ci_tag_fr_res = wp_insert_term( 'Yacht de luxe', 'post_tag', array( 'slug' => 'tag-yacht-de-luxe' ) );
$yachtly_ci_tag_fr_id  = is_wp_error( $yachtly_ci_tag_fr_res ) ? (int) $yachtly_ci_tag_fr_res->get_error_data( 'term_exists' ) : (int) $yachtly_ci_tag_fr_res['term_id'];
if ( function_exists( 'pll_set_term_language' ) ) {
	pll_set_term_language( $yachtly_ci_tag_en_id, 'en' );
	pll_set_term_language( $yachtly_ci_tag_fr_id, 'fr' );
	pll_save_term_translations(
		array(
			'en' => $yachtly_ci_tag_en_id,
			'fr' => $yachtly_ci_tag_fr_id,
		)
	);
}

$yachtly_ci_lead_en_post = 0;
$yachtly_ci_lead_fr_post = 0;
for ( $yachtly_ci_i = 4; $yachtly_ci_i <= 7; $yachtly_ci_i++ ) {
	$yachtly_ci_en_extra = (int) wp_insert_post(
		array(
			'post_type'      => 'post',
			'post_status'    => 'publish',
			'post_title'     => 7 === $yachtly_ci_i ? 'Everything there is to know about ubiquitous yacht charters' : 'Charter Guide ' . $yachtly_ci_i,
			'post_name'      => 7 === $yachtly_ci_i ? 'everything-about-yacht-charters' : 'charter-guide-' . $yachtly_ci_i,
			'post_content'   => '<p>Insights on private yacht charters, coastal itineraries, and bespoke onboard hospitality.</p><p>Plan your next Mediterranean crossing with our dedicated crew.</p>',
			'comment_status' => 'open',
		)
	);
	$yachtly_ci_fr_extra = (int) wp_insert_post(
		array(
			'post_type'      => 'post',
			'post_status'    => 'publish',
			'post_title'     => 7 === $yachtly_ci_i ? 'Tout savoir sur la location de yachts privés sur mesure' : 'Guide Croisière ' . $yachtly_ci_i,
			'post_name'      => 7 === $yachtly_ci_i ? 'tout-savoir-location-yachts-prives' : 'guide-croisiere-' . $yachtly_ci_i,
			'post_content'   => '<p>Conseils pour préparer votre croisière privée en yacht et vos escales en Méditerranée.</p><p>Naviguez sereinement avec nos équipages certifiés.</p>',
			'comment_status' => 'open',
		)
	);
	yachtly_ci_set_lang( $yachtly_ci_en_extra, 'en' );
	yachtly_ci_set_lang( $yachtly_ci_fr_extra, 'fr' );
	yachtly_ci_link_translations( $yachtly_ci_en_extra, $yachtly_ci_fr_extra );
	set_post_thumbnail( $yachtly_ci_en_extra, $yachtly_ci_img_card );
	set_post_thumbnail( $yachtly_ci_fr_extra, $yachtly_ci_img_card );
	wp_set_post_categories( $yachtly_ci_en_extra, array( $yachtly_ci_cat_en_id ) );
	wp_set_post_categories( $yachtly_ci_fr_extra, array( $yachtly_ci_cat_fr_id ) );
	wp_set_post_tags( $yachtly_ci_en_extra, array( $yachtly_ci_tag_en_id ) );
	wp_set_post_tags( $yachtly_ci_fr_extra, array( $yachtly_ci_tag_fr_id ) );

	if ( 7 === $yachtly_ci_i ) {
		$yachtly_ci_lead_en_post = $yachtly_ci_en_extra;
		$yachtly_ci_lead_fr_post = $yachtly_ci_fr_extra;
	}
}

if ( $yachtly_ci_lead_en_post ) {
	wp_insert_comment(
		array(
			'comment_post_ID'      => $yachtly_ci_lead_en_post,
			'comment_author'       => 'Kevin Martin',
			'comment_author_email' => 'kevin.martin@example.com',
			'comment_content'      => 'Wonderful charter advice for planning coastal voyages.',
			'comment_approved'     => 1,
		)
	);
	wp_insert_comment(
		array(
			'comment_post_ID'      => $yachtly_ci_lead_en_post,
			'comment_author'       => 'Sarah Albert',
			'comment_author_email' => 'sarah.albert@example.com',
			'comment_content'      => 'Our Mediterranean trip was unforgettable thanks to these tips.',
			'comment_approved'     => 1,
		)
	);
}

if ( $yachtly_ci_lead_fr_post ) {
	wp_insert_comment(
		array(
			'comment_post_ID'      => $yachtly_ci_lead_fr_post,
			'comment_author'       => 'Kevin Martin',
			'comment_author_email' => 'kevin.martin@example.com',
			'comment_content'      => 'Excellents conseils pour préparer notre croisière privée.',
			'comment_approved'     => 1,
		)
	);
}

// 17. T12 Contact Us pages (EN & FR) + accessible Contact Form 7 forms.
$yachtly_ci_cf7_contact_en = yachtly_ci_create_cf7(
	'Contact Us',
	'<div class="row">'
	. '<div class="col-sm-6 mb-3"><label for="contact-page-name-en">Your Name <span aria-hidden="true">*</span></label>[text* your-name id:contact-page-name-en class:form-control autocomplete:name placeholder "Enter Name"]</div>'
	. '<div class="col-sm-6 mb-3"><label for="contact-page-email-en">Email Address <span aria-hidden="true">*</span></label>[email* your-email id:contact-page-email-en class:form-control autocomplete:email placeholder "Enter Email"]</div>'
	. '</div>'
	. '<div class="row">'
	. '<div class="col-sm-6 mb-3"><label for="contact-page-subject-en">Subject <span aria-hidden="true">*</span></label>[text* your-subject id:contact-page-subject-en class:form-control placeholder "Enter Subject"]</div>'
	. '<div class="col-sm-6 mb-3"><label for="contact-page-phone-en">Phone Number</label>[tel your-phone id:contact-page-phone-en class:form-control autocomplete:tel placeholder "Enter Phone"]</div>'
	. '</div>'
	. '<div class="mb-3"><label for="contact-page-message-en">Message <span aria-hidden="true">*</span></label>[textarea* your-message id:contact-page-message-en class:form-control rows:7 placeholder "Enter Message"]</div>'
	. '<div class="yachtly-contact-form-actions">[submit class:theme-btn class:btn-style-two "Send message"]<button type="reset" class="theme-btn btn-style-two yachtly-contact-btn-reset">Reset</button></div>'
);
$yachtly_ci_cf7_contact_fr = yachtly_ci_create_cf7(
	'Contactez-nous',
	'<div class="row">'
	. '<div class="col-sm-6 mb-3"><label for="contact-page-name-fr">Votre nom <span aria-hidden="true">*</span></label>[text* your-name id:contact-page-name-fr class:form-control autocomplete:name placeholder "Votre nom"]</div>'
	. '<div class="col-sm-6 mb-3"><label for="contact-page-email-fr">Adresse e-mail <span aria-hidden="true">*</span></label>[email* your-email id:contact-page-email-fr class:form-control autocomplete:email placeholder "Votre e-mail"]</div>'
	. '</div>'
	. '<div class="row">'
	. '<div class="col-sm-6 mb-3"><label for="contact-page-subject-fr">Objet <span aria-hidden="true">*</span></label>[text* your-subject id:contact-page-subject-fr class:form-control placeholder "Objet du message"]</div>'
	. '<div class="col-sm-6 mb-3"><label for="contact-page-phone-fr">Téléphone</label>[tel your-phone id:contact-page-phone-fr class:form-control autocomplete:tel placeholder "Numéro de téléphone"]</div>'
	. '</div>'
	. '<div class="mb-3"><label for="contact-page-message-fr">Message <span aria-hidden="true">*</span></label>[textarea* your-message id:contact-page-message-fr class:form-control rows:7 placeholder "Votre message"]</div>'
	. '<div class="yachtly-contact-form-actions">[submit class:theme-btn class:btn-style-two "Envoyer le message"]<button type="reset" class="theme-btn btn-style-two yachtly-contact-btn-reset">Réinitialiser</button></div>'
);

$yachtly_ci_contact_en = (int) wp_insert_post(
	array(
		'post_type'   => 'page',
		'post_status' => 'publish',
		'post_title'  => 'Contact Us',
		'post_name'   => 'contact',
	)
);
$yachtly_ci_contact_fr = (int) wp_insert_post(
	array(
		'post_type'   => 'page',
		'post_status' => 'publish',
		'post_title'  => 'Contactez-nous',
		'post_name'   => 'contactez-nous',
	)
);
update_post_meta( $yachtly_ci_contact_en, '_wp_page_template', 'template-contact.php' );
update_post_meta( $yachtly_ci_contact_fr, '_wp_page_template', 'template-contact.php' );
yachtly_ci_set_lang( $yachtly_ci_contact_en, 'en' );
yachtly_ci_set_lang( $yachtly_ci_contact_fr, 'fr' );
yachtly_ci_link_translations( $yachtly_ci_contact_en, $yachtly_ci_contact_fr );

$yachtly_ci_contact_en_fields = array(
	'field_contact_page_banner_title'      => 'Contact Us',
	'field_contact_page_banner_breadcrumb' => 'Contact Us',
	'field_contact_page_banner_image'      => $yachtly_ci_img_banner,
	'field_contact_form_subtitle'          => 'Send us email',
	'field_contact_form_heading'           => 'Feel free to write',
	'field_contact_form_shortcode'         => $yachtly_ci_cf7_contact_en,
	'field_contact_info_subtitle'          => 'Need any help?',
	'field_contact_info_heading'           => 'Get in touch with us',
	'field_contact_info_text'              => 'Lorem ipsum is simply free text available dolor sit amet consectetur notted adipisicing elit sed do eiusmod tempor incididunt simply dolore magna.',
	'field_contact_phone_label'            => 'Have any question?',
	'field_contact_phone_prefix'           => 'Free',
	'field_contact_phone_number'           => '+92 (020)-9850',
	'field_contact_email_label'            => 'Write email',
	'field_contact_email_address'          => 'needhelp@company.com',
	'field_contact_address_label'          => 'Visit anytime',
	'field_contact_address_text'           => '66 broklyn golden street. New York',
	'field_contact_map_embed_url'          => 'https://maps.google.com/maps?width=100%25&height=600&hl=en&q=1%20Grafton%20Street,%20Dublin,%20Ireland+(Yachtly)&t=&z=14&ie=UTF8&iwloc=B&output=embed',
	'field_contact_map_title'              => 'Yachtly office location map',
	'field_contact_page_empty_text'        => 'Contact details will be published soon.',
);
foreach ( $yachtly_ci_contact_en_fields as $yachtly_ci_fk => $yachtly_ci_fv ) {
	if ( function_exists( 'update_field' ) ) {
		update_field( $yachtly_ci_fk, $yachtly_ci_fv, $yachtly_ci_contact_en );
	}
}

$yachtly_ci_contact_fr_fields = array(
	'field_contact_page_banner_title'      => 'Contactez-nous',
	'field_contact_page_banner_breadcrumb' => 'Contactez-nous',
	'field_contact_page_banner_image'      => $yachtly_ci_img_banner,
	'field_contact_form_subtitle'          => 'Envoyez-nous un e-mail',
	'field_contact_form_heading'           => 'N’hésitez pas à nous écrire',
	'field_contact_form_shortcode'         => $yachtly_ci_cf7_contact_fr,
	'field_contact_info_subtitle'          => 'Besoin d’aide ?',
	'field_contact_info_heading'           => 'Prenez contact avec nous',
	'field_contact_info_text'              => 'Notre équipe de conciergerie maritime vous accompagne dans la préparation de votre croisière privée, de l’itinéraire sur mesure jusqu’à l’équipage à bord.',
	'field_contact_phone_label'            => 'Une question ?',
	'field_contact_phone_prefix'           => 'Appel',
	'field_contact_phone_number'           => '+92 (020)-9850',
	'field_contact_email_label'            => 'Écrire un e-mail',
	'field_contact_email_address'          => 'needhelp@company.com',
	'field_contact_address_label'          => 'Nous rendre visite',
	'field_contact_address_text'           => '66 broklyn golden street. New York',
	'field_contact_map_embed_url'          => 'https://maps.google.com/maps?width=100%25&height=600&hl=fr&q=1%20Grafton%20Street,%20Dublin,%20Ireland+(Yachtly)&t=&z=14&ie=UTF8&iwloc=B&output=embed',
	'field_contact_map_title'              => 'Carte de localisation de Yachtly',
	'field_contact_page_empty_text'        => 'Nos coordonnées seront publiées prochainement.',
);
foreach ( $yachtly_ci_contact_fr_fields as $yachtly_ci_fk => $yachtly_ci_fv ) {
	if ( function_exists( 'update_field' ) ) {
		update_field( $yachtly_ci_fk, $yachtly_ci_fv, $yachtly_ci_contact_fr );
	}
}

flush_rewrite_rules();
