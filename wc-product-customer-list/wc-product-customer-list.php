<?php

/*
Plugin Name: Product Customer List for WooCommerce
Plugin URI: https://wordpress.org/plugins/wc-product-customer-list/
Description: Displays a list of customers that bought a product on the edit page.
Version: 3.1.13
Author: Kokomo
Author URI: https://productcustomerlist.com/
Developer: Thierry Lavergne
Developer URI: https://productcustomerlist.com
Text Domain: wc-product-customer-list
Domain Path: /languages
License: GPLv2 or later
License URI: http://www.gnu.org/licenses/gpl-2.0.html
WC requires at least: 5.0.0
WC tested up to: 10.3
*/
/**
 * Declares custom order tables compatibility, starts the Freemius SDK and loads the plugin classes on plugins_loaded.
 *
 * @package WC_Product_Customer_List
 * @version 3.0.0
 */
// Prevent direct access.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
	// Exit if accessed directly.
}
add_action(
	'before_woocommerce_init',
	function () {
		if ( class_exists( \Automattic\WooCommerce\Utilities\FeaturesUtil::class ) ) {
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', __FILE__, true );
		}
	}
);
if ( function_exists( 'wpcl_activation' ) ) {
	wpcl_activation()->set_basename( false, __FILE__ );
	return;
}
if ( ! function_exists( 'wpcl_activation' ) ) {
	/**
	 * Initialize the Freemius SDK on first call and return its instance.
	 *
	 * @return Freemius The Freemius SDK instance.
	 */
	function wpcl_activation() {
		global $wpcl_activation;
		if ( ! isset( $wpcl_activation ) ) {
			// Include Freemius SDK.
			// phpcs:ignore Modernize.FunctionCalls.Dirname.FileConstant -- The fix changes code, not formatting.
			require_once dirname( __FILE__ ) . '/freemius/start.php';
			$wpcl_activation = fs_dynamic_init(
				array(
					'id'             => '2009',
					'slug'           => 'wc-product-customer-list',
					'type'           => 'plugin',
					'public_key'     => 'pk_680750999c75010124cc910626309',
					'is_premium'     => false,
					'premium_suffix' => 'Premium',
					'has_addons'     => false,
					'has_paid_plans' => true,
					'menu'           => array(
						'slug'           => 'wc-settings',
						'override_exact' => true,
						'contact'        => false,
						'support'        => false,
						'parent'         => array(
							'slug' => 'woocommerce',
						),
						'account'        => false,
						'pricing'        => false,
					),
					'is_live'        => true,
				)
			);
		}
		return $wpcl_activation;
	}

	// Init Freemius.
	wpcl_activation();
	/**
	 * Signal that SDK was initiated.
	 *
	 * @since 2.6.7
	 */
	do_action( 'wpcl_activation_loaded' );
	/**
	 * Return the settings URL for the plugin activation redirect.
	 *
	 * @return string The settings page URL.
	 */
	function wpcl_activation_settings_url() {
		return admin_url( 'admin.php?page=wc-settings&tab=products&section=wpcl' );
	}

	wpcl_activation()->add_filter( 'connect_url', 'wpcl_activation_settings_url' );
	wpcl_activation()->add_filter( 'after_skip_url', 'wpcl_activation_settings_url' );
	wpcl_activation()->add_filter( 'after_connect_url', 'wpcl_activation_settings_url' );
	wpcl_activation()->add_filter( 'after_pending_connect_url', 'wpcl_activation_settings_url' );
	// Add action links.
	if ( ! function_exists( 'wpcl_action_links' ) ) {
		/**
		 * Add plugin action links to the plugins page.
		 *
		 * @param array $links Existing action links.
		 * @return array Modified action links.
		 */
		function wpcl_action_links( $links ) {
			$actionlinks = array( '<a href="' . admin_url( 'admin.php?page=wc-settings&tab=products&section=wpcl' ) . '">Settings</a>' );
			return array_merge( $links, $actionlinks );
		}

		add_filter( 'plugin_action_links_' . plugin_basename( __FILE__ ), 'wpcl_action_links' );
	}
	// Define plugin path.
	define( 'WPCL_PLUGIN_PATH', plugin_dir_path( __FILE__ ) );
	define( 'WPCL_PLUGIN_URL', plugin_dir_url( __FILE__ ) );
	define( 'WPCL_PRO_URL', 'https://productcustomerlist.com/' );
	/**
	 * Initialize the plugin and load dependencies.
	 */
	function wpcl_init() {
		// Init functions.
		require_once WPCL_PLUGIN_PATH . 'functions.php';
		// Check if WooCommerce is activated.
		if ( class_exists( 'woocommerce' ) ) {
			require_once WPCL_PLUGIN_PATH . 'lib/Wpcl_Helpers.php';
			require_once WPCL_PLUGIN_PATH . 'lib/Wpcl_Options.php';
			// Register the admin-ajax handler that compiles the table data.
			require_once WPCL_PLUGIN_PATH . 'lib/Wpcl_Data_Compilation.php';
			$wpcl_api = new Wpcl_Data_Compilation();
			$wpcl_api->init();
			require_once WPCL_PLUGIN_PATH . 'lib/Wpcl_Data_Formatters.php';
			$wpcl_formatters = new Wpcl_Data_Formatters();
			require_once WPCL_PLUGIN_PATH . 'lib/Wpcl_Display.php';
			$wpcl_display = new Wpcl_Display();
			$wpcl_display->init();
			require_once WPCL_PLUGIN_PATH . 'lib/Wpcl_Admin.php';
			$wpcl_admin = new Wpcl_Admin();
			$wpcl_admin->init();
			// Woocommerce Settings.
			require_once WPCL_PLUGIN_PATH . 'lib/Wpcl_Settings.php';
			$wpcl_settings = new Wpcl_Settings();
			$wpcl_settings->init();
			require_once WPCL_PLUGIN_PATH . 'lib/Wpcl_Timing.php';
			// Display customer table in product edit page.
			if ( woocommerce_version_check() ) {
				// 3.0+ customer table
				require_once WPCL_PLUGIN_PATH . 'views/table-customer-list.php';
				// 3.0+ shortcode
				require_once WPCL_PLUGIN_PATH . 'lib/Wpcl_Shortcode.php';
				$wpcl_shortcode = new Wpcl_Shortcode();
				$wpcl_shortcode->init();
				require_once WPCL_PLUGIN_PATH . 'lib/Wpcl_Assets.php';
				$wpcl_assets = new Wpcl_Assets();
				$wpcl_assets->init();
			} else {
				// Pre 3.0 customer table.
				require_once WPCL_PLUGIN_PATH . 'views/legacy/table-customer-list-2-6.php';
				// Pre 3.0 Shortcode.
				require_once WPCL_PLUGIN_PATH . 'views/legacy/shortcodes-2-6.php';
			}
		} else {
			// Output error message if Woocommerce is not activated.
			add_action( 'admin_notices', 'wpcl_admin_message' );
		}
	}

	add_action( 'plugins_loaded', 'wpcl_init' );
}
