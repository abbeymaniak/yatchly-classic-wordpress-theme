<?php
/**
 * Sidebar template.
 *
 * @package Yachtly
 */

defined( 'ABSPATH' ) || exit;

if ( ! is_active_sidebar( 'sidebar-1' ) ) {
	return;
}
?>
<aside id="secondary" class="sidebar widget-area" aria-label="<?php esc_attr_e( 'Sidebar', 'yachtly' ); ?>">
	<?php dynamic_sidebar( 'sidebar-1' ); ?>
</aside>
