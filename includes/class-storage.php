<?php
/**
 * Product Analytics Storage Handler
 *
 * Handles storing and retrieving product analytics data from the database.
 *
 * IMPORTANT:
 * This table MUST have a UNIQUE index on (product_id, date)
 * Example:
 * UNIQUE KEY product_date (product_id, date)
 *
 * @package Product_Insights
 * @since 1.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class WPI_Storage
 *
 * Manages product analytics data storage and retrieval.
 */
class WPI_Storage {

	/**
	 * Table name without WordPress prefix.
	 *
	 * @var string
	 */
	private static $table_name = 'wc_product_insights';

	/**
	 * Get the full table name with WordPress prefix.
	 *
	 * @return string
	 */
	private static function get_table_name() {
		global $wpdb;
		return $wpdb->prefix . self::$table_name;
	}

	/**
	 * Increment a specific statistic for a product.
	 *
	 * @param int    $product_id Product ID.
	 * @param string $type       views | add_to_cart | purchases.
	 * @param int    $count      Increment amount.
	 * @return bool
	 */
	public static function increment_stat( $product_id, $type, $count = 1 ) {
		global $wpdb;

		$product_id = absint( $product_id );
		if ( $product_id <= 0 ) {
			return false;
		}

		$allowed_types = array( 'views', 'add_to_cart', 'purchases' );
		if ( ! in_array( $type, $allowed_types, true ) ) {
			return false;
		}

		$count = absint( $count );
		if ( $count <= 0 ) {
			return false;
		}

		$today = current_time( 'Y-m-d' );
		$table = self::get_table_name();

		$sql = $wpdb->prepare(
			"INSERT INTO {$table} (product_id, date, {$type})
			 VALUES (%d, %s, %d)
			 ON DUPLICATE KEY UPDATE {$type} = {$type} + %d",
			$product_id,
			$today,
			$count,
			$count
		);

		$result = $wpdb->query( $sql );

		return $result !== false;
	}

	/**
	 * Get aggregated statistics for a product.
	 *
	 * @param int $product_id Product ID.
	 * @param int $days       Lookback days.
	 * @return object
	 */
	public static function get_stats( $product_id, $days = 7 ) {
		global $wpdb;

		$product_id = absint( $product_id );
		if ( $product_id <= 0 ) {
			return (object) array(
				'views'       => 0,
				'add_to_cart' => 0,
				'purchases'   => 0,
			);
		}

		$days = absint( $days );
		if ( $days <= 0 ) {
			$days = 7;
		}

		$current_timestamp = current_time( 'timestamp' );
		$start_date        = date( 'Y-m-d', strtotime( "-{$days} days", $current_timestamp ) );
		$table             = self::get_table_name();

		$sql = $wpdb->prepare(
			"SELECT 
				COALESCE(SUM(views), 0) AS views,
				COALESCE(SUM(add_to_cart), 0) AS add_to_cart,
				COALESCE(SUM(purchases), 0) AS purchases
			 FROM {$table}
			 WHERE product_id = %d
			 AND date >= %s",
			$product_id,
			$start_date
		);

		$result = $wpdb->get_row( $sql, OBJECT );

		if ( ! $result ) {
			return (object) array(
				'views'       => 0,
				'add_to_cart' => 0,
				'purchases'   => 0,
			);
		}

		return $result;
	}

	/**
	 * Get daily breakdown stats.
	 *
	 * @param int $product_id Product ID.
	 * @param int $days       Lookback days.
	 * @return array
	 */
	public static function get_daily_stats( $product_id, $days = 7 ) {
		global $wpdb;

		$product_id = absint( $product_id );
		if ( $product_id <= 0 ) {
			return array();
		}

		$days = absint( $days );
		if ( $days <= 0 ) {
			$days = 7;
		}

		$current_timestamp = current_time( 'timestamp' );
		$start_date        = date( 'Y-m-d', strtotime( "-{$days} days", $current_timestamp ) );
		$table             = self::get_table_name();

		$sql = $wpdb->prepare(
			"SELECT 
				date,
				views,
				add_to_cart,
				purchases
			 FROM {$table}
			 WHERE product_id = %d
			 AND date >= %s
			 ORDER BY date DESC",
			$product_id,
			$start_date
		);

		$results = $wpdb->get_results( $sql, OBJECT );

		return $results ? $results : array();
	}

	/**
	 * Cleanup old data.
	 *
	 * @param int $days_to_keep Days to keep.
	 * @return int|false
	 */
	public static function cleanup_old_data( $days_to_keep = 90 ) {
		global $wpdb;

		$days_to_keep = absint( $days_to_keep );
		if ( $days_to_keep <= 0 ) {
			$days_to_keep = 90;
		}

		$current_timestamp = current_time( 'timestamp' );
		$cutoff_date       = date( 'Y-m-d', strtotime( "-{$days_to_keep} days", $current_timestamp ) );
		$table             = self::get_table_name();

		$sql = $wpdb->prepare(
			"DELETE FROM {$table} WHERE date < %s",
			$cutoff_date
		);

		return $wpdb->query( $sql );
	}
}
