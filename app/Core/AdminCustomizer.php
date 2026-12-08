<?php
namespace Yachtly\Core;

use WP_Customize_Manager;
use WP_Customize_Media_Control;
use Yachtly\Traits\Singleton;

defined( 'ABSPATH' ) || exit;

/**
 * Customizer panels, sections, settings, controls, sanitizers, and Polylang string sync.
 */
final class AdminCustomizer {
	use Singleton;

	private const PANEL = 'yachtly_theme_settings';

	/**
	 * Defaults for every registered setting.
	 */
	private const DEFAULTS = array(
		'yachtly_mobile_logo'                 => 0,
		'yachtly_footer_logo'                 => 0,
		'yachtly_header_cta_label'            => '',
		'yachtly_header_cta_url'              => '',
		'yachtly_contact_heading'             => '',
		'yachtly_contact_phone_label'         => '',
		'yachtly_contact_phone'               => '',
		'yachtly_contact_email_label'         => '',
		'yachtly_contact_email'               => '',
		'yachtly_contact_hours_label'         => '',
		'yachtly_contact_hours'               => '',
		'yachtly_contact_address'             => '',
		'yachtly_social_facebook'             => '',
		'yachtly_social_twitter'              => '',
		'yachtly_social_linkedin'             => '',
		'yachtly_social_pinterest'            => '',
		'yachtly_social_instagram'            => '',
		'yachtly_footer_bg_image'             => 0,
		'yachtly_footer_newsletter_title'     => '',
		'yachtly_footer_newsletter_shortcode' => '',
		'yachtly_footer_newsletter_note'      => '',
		'yachtly_footer_col1_title'           => '',
		'yachtly_footer_col2_title'           => '',
		'yachtly_footer_copyright'            => '',
		'yachtly_footer_brand_wordmark'       => '',
		'yachtly_404_image'                   => 0,
		'yachtly_404_title'                   => '',
		'yachtly_404_text'                    => '',
		'yachtly_404_button_label'            => '',
	);

	/**
	 * Text settings registered with Polylang for multilingual translation.
	 */
	private const TRANSLATABLE_KEYS = array(
		'yachtly_header_cta_label',
		'yachtly_header_cta_url',
		'yachtly_contact_heading',
		'yachtly_contact_phone_label',
		'yachtly_contact_email_label',
		'yachtly_contact_hours_label',
		'yachtly_contact_hours',
		'yachtly_contact_address',
		'yachtly_footer_newsletter_title',
		'yachtly_footer_newsletter_shortcode',
		'yachtly_footer_newsletter_note',
		'yachtly_footer_col1_title',
		'yachtly_footer_col2_title',
		'yachtly_footer_copyright',
		'yachtly_404_title',
		'yachtly_404_text',
		'yachtly_404_button_label',
	);

	/**
	 * Register hooks.
	 */
	protected function hooks() {
		add_action( 'customize_register', array( $this, 'register' ) );
		add_action( 'admin_init', array( $this, 'register_polylang_strings' ) );
	}

	/**
	 * Section and field definitions. Called inside customize_register (after after_setup_theme).
	 *
	 * @return array
	 */
	private function sections() {
		return array(
			'yachtly_header'    => array(
				'title'    => __( 'Header', 'yachtly' ),
				'priority' => 10,
				'fields'   => array(
					'yachtly_header_cta_label' => array(
						'type'     => 'text',
						'label'    => __( 'CTA button label', 'yachtly' ),
						'selector' => '.main-header .contact-btn',
					),
					'yachtly_header_cta_url'   => array(
						'type'  => 'url',
						'label' => __( 'CTA button URL', 'yachtly' ),
					),
				),
			),
			'yachtly_contact'   => array(
				'title'    => __( 'Contact Information', 'yachtly' ),
				'priority' => 20,
				'fields'   => array(
					'yachtly_contact_heading'     => array(
						'type'     => 'text',
						'label'    => __( 'Footer contact heading', 'yachtly' ),
						'selector' => '.yachtly-footer-contact-title',
					),
					'yachtly_contact_phone_label' => array(
						'type'  => 'text',
						'label' => __( 'Phone label (mobile menu)', 'yachtly' ),
					),
					'yachtly_contact_phone'       => array(
						'type'  => 'tel',
						'label' => __( 'Phone number', 'yachtly' ),
					),
					'yachtly_contact_email_label' => array(
						'type'  => 'text',
						'label' => __( 'Email label (mobile menu)', 'yachtly' ),
					),
					'yachtly_contact_email'       => array(
						'type'  => 'email',
						'label' => __( 'Email address', 'yachtly' ),
					),
					'yachtly_contact_hours_label' => array(
						'type'  => 'text',
						'label' => __( 'Opening hours label (mobile menu)', 'yachtly' ),
					),
					'yachtly_contact_hours'       => array(
						'type'  => 'text',
						'label' => __( 'Opening hours', 'yachtly' ),
					),
					'yachtly_contact_address'     => array(
						'type'  => 'textarea',
						'label' => __( 'Address', 'yachtly' ),
					),
				),
			),
			'yachtly_social'    => array(
				'title'    => __( 'Social Links', 'yachtly' ),
				'priority' => 30,
				'fields'   => array(
					'yachtly_social_facebook'  => array(
						'type'  => 'url',
						'label' => __( 'Facebook URL', 'yachtly' ),
					),
					'yachtly_social_twitter'   => array(
						'type'  => 'url',
						'label' => __( 'X / Twitter URL', 'yachtly' ),
					),
					'yachtly_social_linkedin'  => array(
						'type'  => 'url',
						'label' => __( 'LinkedIn URL', 'yachtly' ),
					),
					'yachtly_social_pinterest' => array(
						'type'  => 'url',
						'label' => __( 'Pinterest URL', 'yachtly' ),
					),
					'yachtly_social_instagram' => array(
						'type'  => 'url',
						'label' => __( 'Instagram URL', 'yachtly' ),
					),
				),
			),
			'yachtly_footer'    => array(
				'title'    => __( 'Footer', 'yachtly' ),
				'priority' => 40,
				'fields'   => array(
					'yachtly_footer_logo'                 => array(
						'type'  => 'image',
						'label' => __( 'Footer logo', 'yachtly' ),
					),
					'yachtly_footer_bg_image'             => array(
						'type'  => 'image',
						'label' => __( 'Footer background image', 'yachtly' ),
					),
					'yachtly_footer_newsletter_title'     => array(
						'type'     => 'textarea',
						'label'    => __( 'Newsletter heading', 'yachtly' ),
						'selector' => '.footer-form-content .title',
					),
					'yachtly_footer_newsletter_shortcode' => array(
						'type'  => 'cf7_shortcode',
						'label' => __( 'Newsletter form shortcode (Contact Form 7)', 'yachtly' ),
					),
					'yachtly_footer_newsletter_note'      => array(
						'type'     => 'text',
						'label'    => __( 'Newsletter caption', 'yachtly' ),
						'selector' => '.footer-form-content .lebel-text',
					),
					'yachtly_footer_col1_title'           => array(
						'type'     => 'text',
						'label'    => __( 'Column 1 menu heading', 'yachtly' ),
						'selector' => '.yachtly-footer-col1-title',
					),
					'yachtly_footer_col2_title'           => array(
						'type'     => 'text',
						'label'    => __( 'Column 2 menu heading', 'yachtly' ),
						'selector' => '.yachtly-footer-col2-title',
					),
					'yachtly_footer_copyright'            => array(
						'type'     => 'text',
						'label'    => __( 'Copyright text', 'yachtly' ),
						'selector' => '.yachtly-footer-copyright',
					),
					'yachtly_footer_brand_wordmark'       => array(
						'type'     => 'text',
						'label'    => __( 'Footer large wordmark', 'yachtly' ),
						'selector' => '.yachtly-title .title',
					),
				),
			),
			'yachtly_error_404' => array(
				'title'    => __( '404 Page', 'yachtly' ),
				'priority' => 50,
				'fields'   => array(
					'yachtly_404_image'        => array(
						'type'  => 'image',
						'label' => __( '404 illustration image', 'yachtly' ),
					),
					'yachtly_404_title'        => array(
						'type'  => 'text',
						'label' => __( '404 heading', 'yachtly' ),
					),
					'yachtly_404_text'         => array(
						'type'  => 'textarea',
						'label' => __( '404 description', 'yachtly' ),
					),
					'yachtly_404_button_label' => array(
						'type'  => 'text',
						'label' => __( '404 home button label', 'yachtly' ),
					),
				),
			),
		);
	}

	/**
	 * Register sections, settings, controls and selective-refresh partials.
	 *
	 * @param WP_Customize_Manager $wp_customize Customizer manager.
	 */
	public function register( WP_Customize_Manager $wp_customize ) {
		$blogname_setting        = $wp_customize->get_setting( 'blogname' );
		$blogdescription_setting = $wp_customize->get_setting( 'blogdescription' );

		if ( $blogname_setting ) {
			$blogname_setting->transport = 'postMessage';
		}
		if ( $blogdescription_setting ) {
			$blogdescription_setting->transport = 'postMessage';
		}

		if ( isset( $wp_customize->selective_refresh ) ) {
			$wp_customize->selective_refresh->add_partial(
				'blogname',
				array(
					'selector'        => '.site-title-link .site-title',
					'render_callback' => array( $this, 'render_blogname' ),
				)
			);
			$wp_customize->selective_refresh->add_partial(
				'blogdescription',
				array(
					'selector'        => '.site-description',
					'render_callback' => array( $this, 'render_blogdescription' ),
				)
			);
		}

		$this->add_field(
			$wp_customize,
			'title_tagline',
			'yachtly_mobile_logo',
			array(
				'type'     => 'image',
				'label'    => __( 'Mobile Drawer Logo (Light)', 'yachtly' ),
				'priority' => 9,
			)
		);

		$wp_customize->add_panel(
			self::PANEL,
			array(
				'title'    => __( 'Theme Settings', 'yachtly' ),
				'priority' => 10,
			)
		);

		foreach ( $this->sections() as $section_id => $section ) {
			$wp_customize->add_section(
				$section_id,
				array(
					'title'    => $section['title'],
					'priority' => $section['priority'],
					'panel'    => self::PANEL,
				)
			);
			foreach ( $section['fields'] as $setting_id => $field ) {
				$this->add_field( $wp_customize, $section_id, $setting_id, $field );
			}
		}
	}

	/**
	 * Add one setting, its control, and an optional live-preview partial.
	 *
	 * @param WP_Customize_Manager $wp_customize Customizer manager.
	 * @param string               $section_id   Section ID.
	 * @param string               $setting_id   Theme mod name.
	 * @param array                $field        Field definition.
	 */
	private function add_field( WP_Customize_Manager $wp_customize, $section_id, $setting_id, array $field ) {
		$type = $field['type'];

		$wp_customize->add_setting(
			$setting_id,
			array(
				'type'              => 'theme_mod',
				'capability'        => 'edit_theme_options',
				'default'           => self::default_for( $setting_id ),
				'sanitize_callback' => $this->sanitizer_for( $type ),
				'transport'         => empty( $field['selector'] ) ? 'refresh' : 'postMessage',
			)
		);

		$control = array(
			'label'    => $field['label'],
			'section'  => $section_id,
			'priority' => isset( $field['priority'] ) ? $field['priority'] : 10,
		);

		if ( 'image' === $type ) {
			$wp_customize->add_control(
				new WP_Customize_Media_Control(
					$wp_customize,
					$setting_id,
					$control + array( 'mime_type' => 'image' )
				)
			);
		} else {
			$control_type = 'cf7_shortcode' === $type ? 'text' : $type;
			$wp_customize->add_control( $setting_id, $control + array( 'type' => $control_type ) );
		}

		if ( ! empty( $field['selector'] ) && isset( $wp_customize->selective_refresh ) ) {
			$wp_customize->selective_refresh->add_partial(
				$setting_id,
				array(
					'selector'        => $field['selector'],
					'render_callback' => static function () use ( $setting_id, $type ) {
						$text = esc_html( (string) self::get( $setting_id ) );
						echo 'textarea' === $type ? nl2br( $text ) : $text; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped above.
					},
				)
			);
		}
	}

	/**
	 * Map field type to its sanitizer callback.
	 *
	 * @param string $type Field type.
	 * @return callable
	 */
	private function sanitizer_for( $type ) {
		$map = array(
			'text'          => 'sanitize_text_field',
			'tel'           => array( __CLASS__, 'sanitize_phone' ),
			'textarea'      => 'sanitize_textarea_field',
			'email'         => 'sanitize_email',
			'url'           => 'esc_url_raw',
			'image'         => 'absint',
			'cf7_shortcode' => array( __CLASS__, 'sanitize_cf7_shortcode' ),
		);
		return isset( $map[ $type ] ) ? $map[ $type ] : 'sanitize_text_field';
	}

	/**
	 * Sanitize a phone number keeping display punctuation.
	 *
	 * @param mixed $value Raw input.
	 * @return string
	 */
	public static function sanitize_phone( $value ) {
		$clean = sanitize_text_field( (string) $value );
		return trim( (string) preg_replace( '/[^0-9+\-\s().]/', '', $clean ) );
	}

	/**
	 * Allow only a Contact Form 7 shortcode (or empty string).
	 *
	 * @param mixed $value Raw input.
	 * @return string
	 */
	public static function sanitize_cf7_shortcode( $value ) {
		$clean = trim( sanitize_text_field( (string) $value ) );
		if ( '' === $clean ) {
			return '';
		}
		if ( 1 !== preg_match( '/^\[contact-form-7\s+[^\[\]]+\]$/', $clean ) ) {
			return '';
		}
		return $clean;
	}

	/**
	 * Register Customizer text settings with Polylang so editors can translate them.
	 */
	public function register_polylang_strings() {
		if ( ! function_exists( 'pll_register_string' ) ) {
			return;
		}
		foreach ( self::TRANSLATABLE_KEYS as $setting_id ) {
			$value = (string) get_theme_mod( $setting_id, self::default_for( $setting_id ) );
			if ( '' !== $value ) {
				pll_register_string( $setting_id, $value, 'Yachtly theme', true );
			}
		}
	}

	/**
	 * Selective-refresh partial: site title.
	 */
	public function render_blogname() {
		echo esc_html( get_bloginfo( 'name' ) );
	}

	/**
	 * Selective-refresh partial: tagline.
	 */
	public function render_blogdescription() {
		echo esc_html( get_bloginfo( 'description' ) );
	}

	/**
	 * Registered default for a theme mod.
	 *
	 * @param string $key Theme mod name.
	 * @return mixed
	 */
	public static function default_for( $key ) {
		return isset( self::DEFAULTS[ $key ] ) ? self::DEFAULTS[ $key ] : '';
	}

	/**
	 * Theme mod with its registered default and Polylang translation when applicable.
	 *
	 * @param string $key Theme mod name.
	 * @return mixed
	 */
	public static function get( $key ) {
		$value = get_theme_mod( $key, self::default_for( $key ) );
		if ( is_string( $value ) && '' !== $value && in_array( $key, self::TRANSLATABLE_KEYS, true ) && function_exists( 'pll__' ) ) {
			return pll__( $value );
		}
		return $value;
	}
}
