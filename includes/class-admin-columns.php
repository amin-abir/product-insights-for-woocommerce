<?php
/**
 * Admin Product List Columns
 *
 * Adds custom columns to the WooCommerce products list table.
 *
 * @package Product_Insights
 * @since 1.0.0
 */

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class WPI_Admin_Columns
 *
 * Manages custom columns in the WooCommerce products admin list table.
 */
class WPI_Admin_Columns {

	/**
	 * Minimum views required to show conversion.
	 */
	const MIN_VIEWS_THRESHOLD = 10;

	/**
	 * Constructor.
	 *
	 * Sets up hooks for admin columns.
	 */
	public function __construct() {
		if ( ! is_admin() ) {
			return;
		}

		add_filter( 'manage_edit-product_columns', array( $this, 'add_conversion_column' ), 20 );
		add_action( 'manage_product_posts_custom_column', array( $this, 'render_conversion_column' ), 10, 2 );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_styles' ) );

	}

	/**
	 * Add conversion column to products table.
	 */
	public function add_conversion_column( $columns ) {
		$new_columns = array();

		foreach ( $columns as $key => $title ) {
			$new_columns[ $key ] = $title;

			if ( 'name' === $key ) {
				$new_columns['wpi_conversion'] = __( 'Conversion', 'product-insights-for-woocommerce' );
			}
		}

		return $new_columns;
	}

	/**
	 * Render content for conversion column.
	 */
	public function render_conversion_column( $column, $post_id ) {
		if ( 'wpi_conversion' !== $column ) {
			return;
		}

		$product_id = absint( $post_id );
		if ( $product_id <= 0 ) {
			$this->render_no_data();
			return;
		}

		$product = wc_get_product( $product_id );
		if ( ! $product ) {
			$this->render_no_data();
			return;
		}

		// Always track parent product.
		if ( $product->is_type( 'variation' ) ) {
			$product_id = $product->get_parent_id();
			if ( ! $product_id ) {
				$this->render_no_data();
				return;
			}
		}

		$stats = WPI_Storage::get_stats( $product_id, 7 );
		if ( ! $stats || ! is_object( $stats ) ) {
			$this->render_no_data();
			return;
		}

		$views = isset( $stats->views ) ? absint( $stats->views ) : 0;
		$adds  = isset( $stats->add_to_cart ) ? absint( $stats->add_to_cart ) : 0;

		/**
		 * 🔴 No views at all
		 */
		if ( $views === 0 ) {
			$this->render_no_data();
			return;
		}

		/**
		 * ⚠️ Not enough data (below threshold)
		 */
		if ( $views < self::MIN_VIEWS_THRESHOLD ) {
			echo '<span class="wpi-no-data">—</span>';
			echo '<div class="wpi-hint">' . esc_html__( 'Insufficient data, minimum 10 views required to show conversion rate.', 'product-insights-for-woocommerce' ) . '</div>';
			return;
		}

		/**
		 * ✅ Enough data → show conversion
		 */
		$conversion = WPI_Utils::get_conversion_rate( $views, $adds );
		$formatted  = number_format_i18n( $conversion, 2 );
		$color_class = $this->get_conversion_color_class( $conversion );

		echo '<span class="wpi-conversion ' . esc_attr( $color_class ) . '">';
		echo esc_html( $formatted ) . '%';
		echo '</span>';
	}

	/**
	 * Render dash for no data.
	 */
	private function render_no_data() {
		echo '<span class="wpi-no-data">—</span>';
	}

	/**
	 * Get CSS class based on conversion rate performance.
	 */
	private function get_conversion_color_class( $conversion ) {
		if ( $conversion >= 20 ) {
			return 'wpi-excellent';
		} elseif ( $conversion >= 10 ) {
			return 'wpi-good';
		} elseif ( $conversion >= 5 ) {
			return 'wpi-average';
		}
		return 'wpi-low';
	}

	/**
	 * Add CSS styles for conversion column.
	 */
	
	public function enqueue_styles( $hook ) {

	// Only on Products list page
	if ( 'edit.php' !== $hook ) {
		return;
	}

	$screen = get_current_screen();
	if ( ! $screen || 'product' !== $screen->post_type ) {
		return;
	}

	wp_enqueue_style(
		'wpi-admin-columns',
		plugins_url(
			'assets/css/admin-columns.css',
			dirname( __FILE__, 2 ) . '/product-insights-for-woocommerce.php'
		),
		array(),
		'1.0.0'
	);
}



}

new WPI_Admin_Columns();
