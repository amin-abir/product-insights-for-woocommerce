<?php
/**
 * Plugin Name: Product Insights for WooCommerce
 * Description: Lightweight analytics for WooCommerce that shows product views, add-to-cart counts, and conversion rate directly inside the admin — no external tracking required.
 * Version: 1.0.0
 * Requires at least: 6.0
 * Tested up to: 6.9
 * Requires PHP: 7.4
 * Author: amin7
 * Author URI: https://rashedamin.com
 * License: GPL v2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: product-insights-for-woocommerce
 * Domain Path: /languages
 */



if ( ! defined( 'ABSPATH' ) ) {
    exit;
}




// Define plugin constants.
define( 'WPI_PLUGIN_FILE', __FILE__ );
define( 'WPI_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );

/**
 * Activation hook - creates database table.
 */
function wpi_activate_plugin() {
	// Include the database class.
	require_once WPI_PLUGIN_DIR . 'includes/class-db.php';
	
	// Create an instance and create the table.
	$database = new WPI_Database();
	$database->create_table();
}
register_activation_hook( __FILE__, 'wpi_activate_plugin' );

/**
 * Deactivation hook (optional).
 */
function wpi_deactivate_plugin() {
	// Add any cleanup code here if needed.
	// Note: We don't drop the table on deactivation - only on uninstall.
}
register_deactivation_hook( __FILE__, 'wpi_deactivate_plugin' );

// Check if WooCommerce is active
add_action( 'plugins_loaded', function () {

    if ( ! class_exists( 'WooCommerce' ) ) {
        return;
    }

    // Load required files
    require_once __DIR__ . '/includes/class-db.php';
    require_once __DIR__ . '/includes/class-storage.php';
    require_once __DIR__ . '/includes/class-tracker.php';
    require_once __DIR__ . '/includes/class-admin-columns.php';
    require_once __DIR__ . '/includes/class-admin-product-insights.php';
    require_once __DIR__ . '/includes/class-utils.php';

});








