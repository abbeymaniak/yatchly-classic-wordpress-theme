<?php
namespace Yachtly\Pages;

defined( 'ABSPATH' ) || exit;

/**
 * Boots every page class.
 */
final class Init {

	/**
	 * Page classes to boot, one per line.
	 */
	private const CLASSES = array(
		Homepage::class,
		About::class,
		Yachts::class,
		Destination::class,
		Packages::class,
		Pricing::class,
		Crew::class,
		Testimonials::class,
		Faq::class,
		News::class,
		Contact::class,
	);

	/**
	 * Instantiate each registered page class.
	 */
	public static function init() {
		foreach ( self::CLASSES as $class_name ) {
			$class_name::get_instance();
		}
	}
}
