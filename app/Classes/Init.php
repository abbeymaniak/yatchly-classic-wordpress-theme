<?php
namespace Yachtly\Classes;

defined( 'ABSPATH' ) || exit;

/**
 * Boots every cross-cutting feature class.
 */
final class Init {

	/**
	 * Feature classes to boot, one per line.
	 */
	private const CLASSES = array();

	/**
	 * Instantiate each registered feature class.
	 */
	public static function init() {
		foreach ( self::CLASSES as $class_name ) {
			$class_name::get_instance();
		}
	}
}
