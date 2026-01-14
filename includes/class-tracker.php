<?php
/**
 * Product Tracker
 *
 * Tracks product views and add-to-cart events.
 *
 * @package Product_Insights
 * @since 1.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class WPI_Tracker {

	/**
	 * Session key for viewed products.
	 *
	 * @var string
	 */
	private $view_session_key = 'wpi_viewed_products';

	/**
	 * Constructor.
	 */
	public function __construct() {

		// Track product views (front-end only)
		add_action( 'template_redirect', array( $this, 'track_product_view' ) );

		// Track add-to-cart events (NO deduplication)
		add_action( 'woocommerce_add_to_cart', array( $this, 'track_add_to_cart' ), 10, 2 );
	}

	/* ======================================================
	 * PRODUCT VIEW TRACKING (DEDUP PER SESSION)
	 * ====================================================== */

	public function track_product_view() {

		if ( ! $this->should_track_view() ) {
			return;
		}

		$product_id = $this->get_trackable_product_id();
		if ( ! $product_id ) {
			return;
		}

		// Prevent multiple counts per session
		if ( $this->has_user_viewed_product( $product_id ) ) {
			return;
		}

		$this->mark_product_as_viewed( $product_id );
		WPI_Storage::increment_stat( $product_id, 'views', 1 );
	}

	private function should_track_view() {

		if ( is_admin() ) {
			return false;
		}

		if ( wp_doing_ajax() ) {
			return false;
		}

		if ( defined( 'REST_REQUEST' ) && REST_REQUEST ) {
			return false;
		}

		return is_product();
	}

	private function get_trackable_product_id() {

		$product = wc_get_product( get_the_ID() );
		if ( ! $product ) {
			return false;
		}

		if ( $product->is_type( 'variation' ) ) {
			$parent_id = $product->get_parent_id();
			return $parent_id ? absint( $parent_id ) : false;
		}

		return absint( $product->get_id() );
	}

	private function has_user_viewed_product( $product_id ) {

		if ( ! WC()->session ) {
			return false;
		}

		$viewed = WC()->session->get( $this->view_session_key, array() );

		return is_array( $viewed ) && in_array( absint( $product_id ), $viewed, true );
	}

	private function mark_product_as_viewed( $product_id ) {

		if ( ! WC()->session ) {
			return;
		}

		$viewed   = WC()->session->get( $this->view_session_key, array() );
		$viewed   = is_array( $viewed ) ? $viewed : array();
		$viewed[] = absint( $product_id );

		// Limit memory growth
		$viewed = array_unique( array_slice( $viewed, -50 ) );

		WC()->session->set( $this->view_session_key, $viewed );
	}

	/* ======================================================
	 * ADD TO CART TRACKING (NO DEDUP — ANALYTICS CORRECT)
	 * ====================================================== */

	public function track_add_to_cart( $cart_item_key, $cart ) {

		if ( ! WC()->cart ) {
			return;
		}

		$cart_item = WC()->cart->get_cart_item( $cart_item_key );
		if ( ! $cart_item ) {
			return;
		}

		// Determine product ID
		if ( ! empty( $cart_item['variation_id'] ) ) {
			$product_id = absint( wp_get_post_parent_id( $cart_item['variation_id'] ) );
		} else {
			$product_id = absint( $cart_item['product_id'] );
		}

		if ( $product_id <= 0 ) {
			return;
		}

		// IMPORTANT: No session-based blocking here
		WPI_Storage::increment_stat( $product_id, 'add_to_cart', 1 );
	}
}

// Initialize tracker
new WPI_Tracker();
