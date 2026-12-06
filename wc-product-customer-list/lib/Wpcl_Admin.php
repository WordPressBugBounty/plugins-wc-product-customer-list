<?php
/**
 * Admin functionality for WC Product Customer List.
 *
 * @package WC_Product_Customer_List
 */

/**
 * Handles admin-related features such as row actions.
 */
class Wpcl_Admin {
	/**
	 * Constructor.
	 */
	public function __construct() { }

	/**
	 * Register hooks for admin functionality.
	 *
	 * @return void
	 */
	public function init() {
		add_filter( 'post_row_actions', array( $this, 'wpcl_row_action' ), 10, 2 );
	}


	/**
	 * Add a "Customers" link to product row actions.
	 *
	 * @param array    $actions Existing row actions.
	 * @param \WP_Post $post    The row's post; shadowed by the global $post inside the method.
	 * @return array Modified row actions.
	 */
	public function wpcl_row_action( $actions, $post ) {
		global $post;

		// phpcs:ignore Universal.Operators.StrictComparisons.LooseEqual, WordPress.PHP.YodaConditions.NotYoda -- Mixed types; the fix changes behavior.
		if ( $post->post_type == 'product' ) {
			$actions['wpcl-customers'] = '<a href="' . admin_url( 'post.php' ) . '?post=' . $post->ID . '&action=edit#wc-product-customer-list-meta-box">' . __( 'Customers', 'wc-product-customer-list' ) . '</a>';
		}

		return $actions;
	}
}
