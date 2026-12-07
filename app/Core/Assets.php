<?php
namespace Yachtly\Core;

use Yachtly\Traits\Singleton;

defined( 'ABSPATH' ) || exit;

/**
 * Site-wide stylesheets, self-hosted fonts, and scripts.
 */
final class Assets {
	use Singleton;

	/**
	 * Register hooks.
	 */
	protected function hooks() {
		add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_styles' ) );
		add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_scripts' ) );
	}

	/**
	 * Enqueue site-wide stylesheets and self-hosted fonts.
	 */
	public function enqueue_styles() {
		$styles = array(
			'yachtly-fonts'      => array(
				'path' => 'assets/styles/fonts.css',
				'deps' => array(),
			),
			'yachtly-bootstrap'  => array(
				'path' => 'assets/vendor/bootstrap/bootstrap.min.css',
				'deps' => array(),
			),
			'yachtly-icons'      => array(
				'path' => 'assets/styles/icons.css',
				'deps' => array(),
			),
			'yachtly-vendors'    => array(
				'path' => 'assets/styles/vendors.css',
				'deps' => array( 'yachtly-bootstrap' ),
			),
			'yachtly-main-style' => array(
				'path' => 'assets/styles/main.css',
				'deps' => array( 'yachtly-fonts', 'yachtly-bootstrap', 'yachtly-icons', 'yachtly-vendors' ),
			),
			'yachtly-theme'      => array(
				'path' => 'assets/styles/theme-overrides.css',
				'deps' => array( 'yachtly-main-style' ),
			),
		);

		foreach ( $styles as $handle => $style ) {
			if ( ! is_readable( YACHTLY_DIR . '/' . $style['path'] ) ) {
				continue;
			}
			wp_enqueue_style(
				$handle,
				yachtly_asset_url( $style['path'] ),
				$style['deps'],
				yachtly_asset_version( $style['path'] )
			);
		}
	}

	/**
	 * Enqueue site-wide scripts with defer strategy.
	 */
	public function enqueue_scripts() {
		$defer_args = array(
			'strategy'  => 'defer',
			'in_footer' => true,
		);

		if ( is_readable( YACHTLY_DIR . '/assets/vendor/bootstrap/popper.min.js' ) ) {
			wp_enqueue_script(
				'yachtly-popper',
				yachtly_asset_url( 'assets/vendor/bootstrap/popper.min.js' ),
				array(),
				yachtly_asset_version( 'assets/vendor/bootstrap/popper.min.js' ),
				$defer_args
			);
		}

		if ( is_readable( YACHTLY_DIR . '/assets/vendor/bootstrap/bootstrap.min.js' ) ) {
			wp_enqueue_script(
				'yachtly-bootstrap',
				yachtly_asset_url( 'assets/vendor/bootstrap/bootstrap.min.js' ),
				array( 'yachtly-popper' ),
				yachtly_asset_version( 'assets/vendor/bootstrap/bootstrap.min.js' ),
				$defer_args
			);
		}

		if ( is_readable( YACHTLY_DIR . '/assets/scripts/main.js' ) ) {
			wp_enqueue_script(
				'yachtly-main',
				yachtly_asset_url( 'assets/scripts/main.js' ),
				array(),
				yachtly_asset_version( 'assets/scripts/main.js' ),
				$defer_args
			);

			wp_add_inline_script(
				'yachtly-main',
				'window.yachtlyStrings = ' . wp_json_encode(
					array(
						'openMenu'    => __( 'Open navigation menu', 'yachtly' ),
						'closeMenu'   => __( 'Close navigation menu', 'yachtly' ),
						'openSearch'  => __( 'Open search', 'yachtly' ),
						'closeSearch' => __( 'Close search', 'yachtly' ),
						'expandSub'   => __( 'Expand submenu', 'yachtly' ),
						'collapseSub' => __( 'Collapse submenu', 'yachtly' ),
					)
				) . ';',
				'before'
			);
		}

		if ( is_singular() && ! post_password_required() && comments_open() && get_option( 'thread_comments' ) ) {
			wp_enqueue_script( 'comment-reply' );
		}
	}
}
