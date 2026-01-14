<?php
/**
 * Plugin uninstall cleanup
 *
 * Fired when the plugin is deleted (not deactivated).
 *
 * @package Woo_Product_Insights
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

global $wpdb;

// Delete custom analytics table
$table_name = $wpdb->prefix . 'wc_product_insights';
$wpdb->query( "DROP TABLE IF EXISTS {$table_name}" );

