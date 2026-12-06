<?php
namespace Yachtly\Traits;

defined( 'ABSPATH' ) || exit;

/**
 * One instance per using class, so hooks are registered once.
 */
trait Singleton {

	/**
	 * Instance of the using class.
	 *
	 * @var static|null
	 */
	private static $instance = null;

	/**
	 * Shared instance.
	 *
	 * @return static
	 */
	final public static function get_instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	/**
	 * Protected: templates must use get_instance(), never `new`.
	 */
	protected function __construct() {
		$this->hooks();
	}

	/**
	 * Register actions and filters. Override in the using class.
	 */
	protected function hooks() {}

	/**
	 * Singletons cannot be cloned.
	 */
	private function __clone() {}

	/**
	 * Singletons cannot be unserialized.
	 *
	 * @throws \LogicException Always.
	 */
	public function __wakeup() {
		throw new \LogicException( 'Cannot unserialize a singleton.' );
	}
}
