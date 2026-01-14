<?php
/**
 * Utility Functions
 *
 * Helper functions for calculations and data formatting.
 *
 * @package Product_Insights
 * @since 1.0.0
 */

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class WPI_Utils
 *
 * Provides utility methods for calculations and data processing.
 */
class WPI_Utils {

	/**
	 * Calculate conversion rate as a percentage.
	 *
	 * Calculates what percentage of views resulted in add-to-cart actions.
	 * Uses defensive coding to handle edge cases and invalid inputs.
	 *
	 * @param int|float $views Number of product views.
	 * @param int|float $adds  Number of add-to-cart actions.
	 * @return float Conversion rate as a percentage (0.00 - 100.00), or 0.00 if views is 0.
	 */
	public static function get_conversion_rate( $views, $adds ) {
		// Step 1: Convert inputs to float to handle both integers and decimals.
		// floatval() safely converts strings, null, or other types to float.
		$views = floatval( $views );
		$adds  = floatval( $adds );

		// Step 2: Ensure both values are non-negative.
		// Negative values don't make sense for views or add-to-cart counts.
		if ( $views < 0 ) {
			$views = 0;
		}
		if ( $adds < 0 ) {
			$adds = 0;
		}

		// Step 3: Check for division by zero.
		// If there are no views, conversion rate is 0%.
		if ( $views === 0.0 || $views === 0 ) {
			return 0.00;
		}

		// Step 4: Calculate the conversion rate.
		// Formula: (adds / views) * 100
		// Example: (25 adds / 100 views) * 100 = 25.00%
		$rate = ( $adds / $views ) * 100;

		// Step 5: Round to 2 decimal places for clean display.
		// round() with precision 2 gives us values like 25.47, 0.00, 100.00
		$rate = round( $rate, 2 );

		// Step 6: Ensure the rate doesn't exceed 100%.
		// This can happen if $adds is somehow greater than $views due to data errors.
		// Cap it at 100% for logical consistency.
		if ( $rate > 100.00 ) {
			$rate = 100.00;
		}

		// Step 7: Return the final conversion rate.
		return $rate;
	}

	/**
	 * Calculate click-through rate (CTR) as a percentage.
	 *
	 * Similar to conversion rate, but for different metrics.
	 * Example: views to add-to-cart, add-to-cart to purchases, etc.
	 *
	 * @param int|float $impressions Number of impressions (views, clicks, etc.).
	 * @param int|float $actions     Number of resulting actions.
	 * @return float CTR as a percentage (0.00 - 100.00), or 0.00 if impressions is 0.
	 */
	public static function get_ctr( $impressions, $actions ) {
		// Reuse the same logic as get_conversion_rate.
		// CTR and conversion rate use the same calculation formula.
		return self::get_conversion_rate( $impressions, $actions );
	}

	/**
	 * Format a number as a percentage string.
	 *
	 * Converts a decimal number to a formatted percentage string.
	 *
	 * @param float $rate      The rate to format (e.g., 25.47).
	 * @param int   $decimals  Number of decimal places (default: 2).
	 * @return string Formatted percentage string (e.g., "25.47%").
	 */
	public static function format_percentage( $rate, $decimals = 2 ) {
		// Ensure rate is a float.
		$rate = floatval( $rate );

		// Ensure decimals is a non-negative integer.
		$decimals = absint( $decimals );

		// Format the number with the specified decimal places.
		// number_format_i18n() respects WordPress locale settings.
		return number_format_i18n( $rate, $decimals ) . '%';
	}

	/**
	 * Safely divide two numbers with zero-division protection.
	 *
	 * A general-purpose division method that handles edge cases.
	 *
	 * @param int|float $numerator   The number to divide.
	 * @param int|float $denominator The number to divide by.
	 * @param int|float $default     Value to return if denominator is 0 (default: 0).
	 * @return float The result of the division, or $default if denominator is 0.
	 */
	public static function safe_divide( $numerator, $denominator, $default = 0 ) {
		// Convert to float.
		$numerator   = floatval( $numerator );
		$denominator = floatval( $denominator );
		$default     = floatval( $default );

		// Check for division by zero.
		if ( $denominator === 0.0 || $denominator === 0 ) {
			return $default;
		}

		// Perform the division.
		return $numerator / $denominator;
	}

	/**
	 * Calculate percentage change between two values.
	 *
	 * Useful for comparing current vs previous period metrics.
	 *
	 * @param int|float $old_value The original/previous value.
	 * @param int|float $new_value The new/current value.
	 * @return float Percentage change (can be negative for decrease).
	 */
	public static function get_percentage_change( $old_value, $new_value ) {
		// Convert to float.
		$old_value = floatval( $old_value );
		$new_value = floatval( $new_value );

		// If old value is 0, we can't calculate percentage change.
		// Return 0 if both are 0, or 100 if new value > 0 (infinite increase).
		if ( $old_value === 0.0 || $old_value === 0 ) {
			if ( $new_value === 0.0 || $new_value === 0 ) {
				return 0.00; // No change.
			}
			return 100.00; // New value appeared from nothing = 100% increase.
		}

		// Calculate percentage change.
		// Formula: ((new - old) / old) * 100
		// Example: ((120 - 100) / 100) * 100 = 20% increase
		// Example: ((80 - 100) / 100) * 100 = -20% decrease
		$change = ( ( $new_value - $old_value ) / $old_value ) * 100;

		// Round to 2 decimal places.
		return round( $change, 2 );
	}

	/**
	 * Validate that a value is a positive number.
	 *
	 * @param mixed $value The value to validate.
	 * @return bool True if positive number, false otherwise.
	 */
	public static function is_positive_number( $value ) {
		// Check if it's numeric (int, float, or numeric string).
		if ( ! is_numeric( $value ) ) {
			return false;
		}

		// Convert to float and check if positive.
		return floatval( $value ) > 0;
	}

	/**
	 * Validate that a value is a non-negative number (0 or positive).
	 *
	 * @param mixed $value The value to validate.
	 * @return bool True if non-negative number, false otherwise.
	 */
	public static function is_non_negative_number( $value ) {
		// Check if it's numeric.
		if ( ! is_numeric( $value ) ) {
			return false;
		}

		// Convert to float and check if >= 0.
		return floatval( $value ) >= 0;
	}

    /**
	 * Get conversion status information based on conversion rate.
	 *
	 * Analyzes the conversion rate and returns appropriate status data.
	 *
	 * @param int|float $views Number of product views.
	 * @param int|float $adds  Number of add-to-cart actions.
	 * @return array Associative array with 'label', 'icon', and 'class' keys.
	 */
	public static function get_conversion_status( $views, $adds ) {
	// Normalize inputs.
	$views = max( 0, (float) $views );
	$adds  = max( 0, (float) $adds );

	/**
	 * 1️⃣ No views at all → no data
	 */
	if ( $views === 0.0 ) {
		return array(
			'label' => __( 'No data yet', 'product-insights-for-woocommerce' ),
			'icon'  => '📊',
			'class' => 'wpi-status-no-data',
		);
	}

	/**
	 * 2️⃣ Not enough data (below minimum threshold)
	 */
	if ( $views < 10 ) {
		return array(
			'label' => __( 'Not enough data', 'product-insights-for-woocommerce' ),
			'icon'  => '⚠️',
			'class' => 'wpi-status-no-data',
		);
	}

	/**
	 * 3️⃣ Calculate conversion rate
	 */
	$conversion = self::get_conversion_rate( $views, $adds );

	/**
	 * 4️⃣ Determine status based on conversion %
	 */
	if ( $conversion < 2.0 ) {
		return array(
			'label' => __( 'Low conversion', 'product-insights-for-woocommerce' ),
			'icon'  => '🔴',
			'class' => 'wpi-status-low',
		);
	}

	if ( $conversion <= 8.0 ) {
		return array(
			'label' => __( 'Average', 'product-insights-for-woocommerce' ),
			'icon'  => '🟡',
			'class' => 'wpi-status-average',
		);
	}

	return array(
		'label' => __( 'High-performing', 'product-insights-for-woocommerce' ),
		'icon'  => '🟢',
		'class' => 'wpi-status-high',
	);
}


}


   