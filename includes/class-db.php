<?php
/**
 * Database Table Handler
 *
 * Creates and manages the custom database table for storing product analytics.
 *
 * @package Product_Insights
 * @since 1.0.0
 */

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class WPI_Database
 *
 * Handles database table creation for the plugin.
 */
class WPI_Database {

	/**
	 * Table name without WordPress prefix.
	 *
	 * @var string
	 */
	private $table_name = 'wc_product_insights';

	/**
	 * WordPress database object.
	 *
	 * @var wpdb
	 */
	private $wpdb;

	/**
	 * Full table name with WordPress prefix.
	 *
	 * @var string
	 */
	private $full_table_name;

	/**
	 * Constructor.
	 *
	 * Sets up database connection and table name.
	 */
	public function __construct() {
		global $wpdb;
		
		// Store the WordPress database object.
		$this->wpdb = $wpdb;
		
		// Create full table name with WordPress prefix (e.g., wp_wc_product_insights).
		$this->full_table_name = $wpdb->prefix . $this->table_name;
	}

	/**
	 * Create the custom database table.
	 *
	 * This method is called when the plugin is activated.
	 * It creates a new table to store product analytics data.
	 *
	 * @return void
	 */
	public function create_table() {
		// Get the character set and collation for the database.
		// This ensures the table uses the same settings as WordPress.
		$charset_collate = $this->wpdb->get_charset_collate();

		// SQL statement to create the table.
		// Note: dbDelta() is very picky about formatting:
		// - Two spaces after PRIMARY KEY
		// - No space between KEY name and definition
		// - Each field on its own line
		$sql = "CREATE TABLE {$this->full_table_name} (
			id bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
			product_id bigint(20) UNSIGNED NOT NULL,
			date date NOT NULL,
			views int(11) UNSIGNED NOT NULL DEFAULT 0,
			add_to_cart int(11) UNSIGNED NOT NULL DEFAULT 0,
			purchases int(11) UNSIGNED NOT NULL DEFAULT 0,
			PRIMARY KEY  (id),
			UNIQUE KEY product_date (product_id, date),
			KEY product_id (product_id),
			KEY date (date)
		) $charset_collate;";

		// Load the dbDelta function.
		// This function is not loaded by default, so we need to include it.
		require_once ABSPATH . 'wp-admin/includes/upgrade.php';

		// Execute the SQL statement.
		// dbDelta() is smart - it will create the table if it doesn't exist,
		// or update it if the structure has changed.
		dbDelta( $sql );

		// Store the database version for future reference.
		// This is useful if you need to update the table structure later.
		update_option( 'wpi_db_version', '1.0' );
	}

	/**
	 * Drop the custom database table.
	 *
	 * This method can be called when the plugin is uninstalled.
	 * WARNING: This will permanently delete all analytics data!
	 *
	 * @return void
	 */
	public function drop_table() {
		// SQL statement to delete the table.
		$sql = "DROP TABLE IF EXISTS {$this->full_table_name}";
		
		// Execute the SQL statement.
		$this->wpdb->query( $sql );
		
		// Remove the database version option.
		delete_option( 'wpi_db_version' );
	}

	/**
	 * Check if the table exists.
	 *
	 * Useful for verifying the table was created successfully.
	 *
	 * @return bool True if table exists, false otherwise.
	 */
	public function table_exists() {
		// Query to check if the table exists in the database.
		$query = $this->wpdb->prepare(
			'SHOW TABLES LIKE %s',
			$this->full_table_name
		);
		
		// Execute the query and return true if table is found.
		return $this->wpdb->get_var( $query ) === $this->full_table_name;
	}
}