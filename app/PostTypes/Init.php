<?php
namespace Yachtly\PostTypes;

defined( 'ABSPATH' ) || exit;

/**
 * Boots every custom post type class.
 */
final class Init {

	/**
	 * Post type classes to boot, one per line.
	 */
	private const CLASSES = array(
		Yacht::class,
		Crew::class,
		Destination::class,
		Package::class,
		Testimonial::class,
	);

	/**
	 * Instantiate each registered post type class.
	 */
	public static function init() {
		foreach ( self::CLASSES as $class_name ) {
			$class_name::get_instance();
		}
	}
}
