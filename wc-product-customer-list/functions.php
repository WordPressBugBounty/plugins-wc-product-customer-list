<?php
/**
 * Helper functions for WC Product Customer List.
 *
 * @package WC_Product_Customer_List
 * @version 3.1.6
 */

// WooCommerce version check.

if ( ! function_exists( 'woocommerce_version_check' ) ) {
	/**
	 * Check if the installed WooCommerce version meets the minimum requirement.
	 *
	 * @param string $version Minimum WooCommerce version to check against.
	 * @return bool True if WooCommerce is active and meets the version requirement.
	 */
	function woocommerce_version_check( $version = '3.0' ) {
		if ( class_exists( 'WooCommerce' ) ) {
			global $woocommerce;
			if ( version_compare( $woocommerce->version, $version, '>=' ) ) {
				return true;
			}
		}
		return false;
	}
}

// Admin notice.

if ( ! function_exists( 'wpcl_admin_message' ) ) {
	/**
	 * Display an admin error notice; hooked only when WooCommerce is not active.
	 *
	 * @return void
	 */
	function wpcl_admin_message() {
		// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Legacy code; the fix changes behavior.
		echo '<div class="error"><p>' . __( 'Woocommerce Product Customer List is enabled but not effective. It requires WooCommerce 2.2+ in order to work.', 'wc-product-customer-list' ) . '</p></div>';
	}
}

// Localize plugin.

if ( ! function_exists( 'wpcl_load_textdomain' ) ) {
	/**
	 * Load the plugin text domain for translations.
	 *
	 * @return void
	 */
	function wpcl_load_textdomain() {
		load_plugin_textdomain( 'wc-product-customer-list', false, dirname( plugin_basename( __FILE__ ) ) . '/languages/' );
	}
	add_action( 'plugins_loaded', 'wpcl_load_textdomain' );
}
