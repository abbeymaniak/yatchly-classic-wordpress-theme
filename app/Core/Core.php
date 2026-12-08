<?php
namespace Yachtly\Core;

use Yachtly\Traits\Singleton;

defined( 'ABSPATH' ) || exit;

/**
 * Theme setup: supports, sidebars, image sizes, and SCF/ACF Local JSON paths.
 */
final class Core {
	use Singleton;

	/**
	 * Register hooks.
	 */
	protected function hooks() {
		add_action( 'after_setup_theme', array( $this, 'setup' ) );
		add_action( 'after_setup_theme', array( $this, 'content_width' ), 0 );
		add_action( 'widgets_init', array( $this, 'register_sidebars' ) );
		add_action(
			'after_switch_theme',
			static function () {
				flush_rewrite_rules();
			}
		);

		add_filter( 'acf/settings/save_json', array( $this, 'acf_json_save_path' ) );
		add_filter( 'acf/settings/load_json', array( $this, 'acf_json_load_paths' ) );
		add_filter( 'acf/settings/show_admin', array( $this, 'acf_show_admin' ) );

		Assets::get_instance();
		AdminCustomizer::get_instance();
		Menus::get_instance();
		Login::get_instance();
	}

	/**
	 * Text domain, theme supports and image sizes.
	 */
	public function setup() {
		load_theme_textdomain( 'yachtly', YACHTLY_DIR . '/languages' );

		add_theme_support( 'title-tag' );
		add_theme_support( 'automatic-feed-links' );
		add_theme_support( 'post-thumbnails' );
		add_theme_support(
			'custom-logo',
			array(
				'height'      => 100,
				'width'       => 300,
				'flex-width'  => true,
				'flex-height' => true,
			)
		);
		add_theme_support(
			'html5',
			array(
				'search-form',
				'comment-form',
				'comment-list',
				'gallery',
				'caption',
				'style',
				'script',
				'navigation-widgets',
			)
		);
		add_theme_support( 'customize-selective-refresh-widgets' );

		add_image_size( 'yachtly-card', 600, 420, true );
		add_image_size( 'yachtly-hero', 1920, 1080, true );
		add_image_size( 'yachtly-portrait', 450, 560, true );
		add_image_size( 'yachtly-thumbnail', 160, 160, true );
	}

	/**
	 * Set the content width used by embeds and media.
	 */
	public function content_width() {
		/**
		 * Filters the theme content width in pixels.
		 *
		 * @param int $width Default content width.
		 */
		$GLOBALS['content_width'] = (int) apply_filters( 'yachtly_content_width', 1320 );
	}

	/**
	 * Register widget areas.
	 */
	public function register_sidebars() {
		register_sidebar(
			array(
				'name'          => __( 'Blog Sidebar', 'yachtly' ),
				'id'            => 'sidebar-1',
				'description'   => __( 'Widgets displayed on fallback single templates.', 'yachtly' ),
				'before_widget' => '<section id="%1$s" class="sidebar__single widget %2$s">',
				'after_widget'  => '</section>',
				'before_title'  => '<h2 class="sidebar__title widget-title">',
				'after_title'   => '</h2>',
			)
		);
	}

	/**
	 * SCF/ACF Local JSON save path.
	 *
	 * @return string
	 */
	public function acf_json_save_path() {
		return YACHTLY_DIR . '/acf-json';
	}

	/**
	 * SCF/ACF Local JSON load paths: the theme's folder only.
	 *
	 * @param string[] $paths Default paths.
	 * @return string[]
	 */
	public function acf_json_load_paths( $paths ) {
		unset( $paths[0] );
		$paths[] = YACHTLY_DIR . '/acf-json';
		return $paths;
	}

	/**
	 * Show SCF/ACF's field-group admin screens outside production only.
	 *
	 * @return bool
	 */
	public function acf_show_admin() {
		return in_array( wp_get_environment_type(), array( 'local', 'development', 'staging' ), true );
	}
}
