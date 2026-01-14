<?php
/**
 * Admin Product Insights Panel
 *
 * Adds an insights panel to the WooCommerce product edit screen.
 *
 * @package Product_Insights
 * @since 1.0.0
 */

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class WPI_Admin_Product_Insights
 *
 * Manages the product insights panel on the product edit screen.
 */
class WPI_Admin_Product_Insights {

	/**
	 * Constructor.
	 *
	 * Sets up hooks for product insights panel.
	 */
	public function __construct() {
		// Only run in admin area.
		if ( ! is_admin() ) {
			return;
		}

		// Add insights tab to product data tabs.
		add_filter( 'woocommerce_product_data_tabs', array( $this, 'add_insights_tab' ), 99 );

		// Add insights panel content.
		add_action( 'woocommerce_product_data_panels', array( $this, 'render_insights_panel' ) );

		// Add CSS for insights panel.
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_styles' ) );
	}

	/**
	 * Add insights tab to product data tabs.
	 *
	 * @param array $tabs Existing tabs.
	 * @return array Modified tabs.
	 */
	public function add_insights_tab( $tabs ) {
		$tabs['wpi_insights'] = array(
			'label'    => __( 'Product Insights', 'product-insights-for-woocommerce' ),
			'target'   => 'wpi_insights_panel',
			'class'    => array( 'show_if_simple', 'show_if_variable' ),
			'priority' => 100,
		);

		return $tabs;
	}

	/**
	 * Render insights panel content.
	 *
	 * @return void
	 */
	public function render_insights_panel() {
		global $post;

		// Get product ID.
		$product_id = absint( $post->ID );

		// Get stats for last 7 days.
		$stats = WPI_Storage::get_stats( $product_id, 7 );

		// Extract data or set defaults.
		$views = 0;
		$adds  = 0;

		if ( $stats && is_object( $stats ) ) {
			$views = isset( $stats->views ) ? absint( $stats->views ) : 0;
			$adds  = isset( $stats->add_to_cart ) ? absint( $stats->add_to_cart ) : 0;
		}

		// Calculate conversion rate.
		$conversion = WPI_Utils::get_conversion_rate( $views, $adds );

		$status = WPI_Utils::get_conversion_status( $views, $adds );

		// Format values for display.
        $has_enough_data = ( $views >= 10 );
		$views_display      = $views > 0 ? number_format_i18n( $views ) : '—';
		$adds_display       = $adds > 0 ? number_format_i18n( $adds ) : '—';
		$conversion_display = $has_enough_data ? number_format_i18n( $conversion, 2 ) . '%' : '—';


		?>
		<div id="wpi_insights_panel" class="panel woocommerce_options_panel">
			<div class="wpi-insights-container">
				<div class="wpi-insights-header">
					<h3><?php esc_html_e( 'Product Analytics (Last 7 Days)', 'product-insights-for-woocommerce' ); ?></h3>
					<p class="description"><?php esc_html_e( 'View-only analytics data for this product.', 'product-insights-for-woocommerce' ); ?></p>
				</div>

				<div class="options_group wpi-insights-stats">
					<div class="wpi-stat-box">
						<div class="wpi-stat-label">
							<span class="dashicons dashicons-visibility"></span>
							<?php esc_html_e( 'Views', 'product-insights-for-woocommerce' ); ?>
						</div>
						<div class="wpi-stat-value">
							<?php echo esc_html( $views_display ); ?>
						</div>
					</div>

					<div class="wpi-stat-box">
						<div class="wpi-stat-label">
							<span class="dashicons dashicons-cart"></span>
							<?php esc_html_e( 'Add to Cart', 'product-insights-for-woocommerce' ); ?>
						</div>
						<div class="wpi-stat-value">
							<?php echo esc_html( $adds_display ); ?>
						</div>
					</div>

					<div class="wpi-stat-box wpi-stat-highlight">
						<div class="wpi-stat-label">
							<span class="dashicons dashicons-chart-line"></span>
							<?php esc_html_e( 'Conversion Rate', 'product-insights-for-woocommerce' ); ?>
						</div>
						<div class="wpi-stat-value wpi-conversion-value">
							<?php echo esc_html( $conversion_display ); ?>
						</div>
                        <?php if ( $has_enough_data && $status ) : ?>
                            <div class="wpi-status <?php echo esc_attr( $status['class'] ); ?>">
                                <?php echo esc_html( $status['icon'] . ' ' . $status['label'] ); ?>
                            </div>
                        <?php endif; ?>


						<?php if ( $has_enough_data ) : ?>

							<div class="wpi-stat-note">
								<?php
								printf(
									/* translators: %1$d: number of add-to-cart actions, %2$d: number of views */
									esc_html__( '%1$d of %2$d viewers added to cart', 'product-insights-for-woocommerce' ),
									absint( $adds ),
									absint( $views )
								);
								?>
							</div>
						<?php endif; ?>
					</div>
				</div>

				<?php if ( $views > 0 && ! $has_enough_data ) : ?>
                    <div class="wpi-no-data-message">
                        <span class="dashicons dashicons-info"></span>
                        <?php esc_html_e( 'At least 10 product views are required to show reliable conversion data.', 'product-insights-for-woocommerce' ); ?>
                    </div>
                <?php endif; ?>


				<div class="wpi-insights-footer">
					<p class="description">
						<?php esc_html_e( 'Conversion rate shows the percentage of product views that resulted in add-to-cart actions.', 'product-insights-for-woocommerce' ); ?>
					</p>
				</div>
			</div>
		</div>
		<?php

        
	}

	/**
	 * Enqueue styles for insights panel.
	 *
	 * @param string $hook Current admin page hook.
	 * @return void
	 */

public function enqueue_styles( $hook ) {

	// Only load on product edit screens
	if ( ! in_array( $hook, array( 'post.php', 'post-new.php' ), true ) ) {
		return;
	}

	global $post;

	// Only for WooCommerce products
	if ( ! $post || 'product' !== $post->post_type ) {
		return;
	}

	wp_enqueue_style(
		'wpi-admin-insights',
		plugin_dir_url( dirname( __FILE__ ) ) . 'assets/css/admin-insights.css',
		array( 'woocommerce_admin_styles' ),
		'1.0.0'
	);
}




}

// Initialize the class.
new WPI_Admin_Product_Insights();


