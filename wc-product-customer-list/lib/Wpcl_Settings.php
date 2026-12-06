<?php
/**
 * Settings class for WooCommerce Product Customer List.
 *
 * @package WC_Product_Customer_List
 */

use Automattic\WooCommerce\Utilities\OrderUtil;

/**
 * Handles plugin settings registration and retrieval.
 */
class Wpcl_Settings {
	/**
	 * Constructor.
	 */
	public function __construct() {
	}

	/**
	 * Initialize hooks for settings pages.
	 *
	 * @return void
	 */
	public function init() {
		add_filter( 'woocommerce_get_sections_products', array( $this, 'add_woo_section' ) );
		add_filter(
			'woocommerce_get_settings_products',
			array( $this, 'all_settings' ),
			10,
			2
		);
		add_action( 'admin_menu', array( $this, 'maybe_add_settings_item_under_woo_menu' ) );
	}

	/**
	 * Add the WPCL section to WooCommerce product settings.
	 *
	 * @param array $sections Existing sections.
	 * @return array Modified sections.
	 */
	function add_woo_section( $sections ) { // phpcs:ignore Squiz.Scope.MethodScope.Missing -- The fix changes code, not formatting.
		$sections['wpcl'] = __( 'Product Customer List', 'wc-product-customer-list' );
		return $sections;
	}

	/**
	 * Optionally add a settings shortcut under the WooCommerce admin menu.
	 *
	 * @return void
	 */
	function maybe_add_settings_item_under_woo_menu() { // phpcs:ignore Squiz.Scope.MethodScope.Missing -- The fix changes code, not formatting.
		// phpcs:ignore Universal.Operators.StrictComparisons.LooseEqual -- Mixed types; the fix changes behavior.
		$add_link = get_option( 'wpcl_add_admin_shortcut', true ) == 'yes';
		if ( $add_link ) {
			global $submenu;
			$url = admin_url( 'admin.php?page=wc-settings&tab=products&section=wpcl' );
			// phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- The fix changes behavior.
			$submenu['woocommerce'][] = array( __( 'Product Customer List', 'wc-product-customer-list' ), 'manage_options', $url );
		}
	}

	/**
	 * Return all settings for the WPCL section.
	 *
	 * @param array  $settings        Existing settings.
	 * @param string $current_section  The current section slug.
	 * @return array Settings array.
	 */
	public function all_settings( $settings, $current_section ) {
		// Enqueue admin stylesheet.
		wp_register_style(
			'wpcl-settings-css',
			WPCL_PLUGIN_URL . '/assets/settings.css',
			false,
			'2.7.4'
		);
		wp_enqueue_style( 'wpcl-settings-css' );
		// Get all available statuses.
		$statuses = array();
		foreach ( get_post_stati(
			array(
				'show_in_admin_status_list' => true,
			),
			'objects'
		) as $status ) {
			// phpcs:ignore WordPress.PHP.StrictInArray.MissingTrueStrict -- Mixed types; the fix changes behavior.
			if ( ! in_array(
				$status->name,
				array(
					'publish',
					'draft',
					'pending',
					'trash',
					'future',
					'private',
					'auto-draft',
				)
			) ) {
				$statuses[ $status->name ] = $status->label;
			}
		}
		// phpcs:ignore Universal.Operators.StrictComparisons.LooseEqual, WordPress.PHP.YodaConditions.NotYoda -- Mixed types; the fix changes behavior.
		if ( $current_section == 'wpcl' ) {
			$settings_wpcl   = array();
			$settings_wpcl[] = array(
				'name' => __( 'Product Customer List for WooCommerce', 'wc-product-customer-list' ),
				'type' => 'title',
				'desc' => __( 'The following options are used to configure Product Customer List for WooCommerce', 'wc-product-customer-list' ),
				'id'   => 'wpcl-settings',
			);
			$all_fields      = Wpcl_Options::get_table_options();
			// we want to order them by  'settings_order'.
			$normal_fields_ordered = array();
			foreach ( $all_fields as $setting_code => $setting ) {
				if ( empty( $setting['is_setting'] ) || empty( $setting['setting'] ) || ! empty( $setting['is_premium'] ) ) {
					continue;
				}
				$current_order = $setting['setting']['settings_order'];
				// in case they overlap.
				if ( ! empty( $normal_fields_ordered[ $current_order ] ) ) {
					while ( ! empty( $normal_fields_ordered[ $current_order ] ) ) {
						// phpcs:ignore Universal.Operators.DisallowStandalonePostIncrementDecrement.PostIncrementFound -- The fix changes code, not formatting.
						$current_order++;
					}
				}
				$normal_fields_ordered[ $current_order ] = $setting['setting'];
			}
			foreach ( $normal_fields_ordered as $normal_field ) {
				$settings_wpcl[] = $normal_field;
			}
			// SETTINGS ORDER.
			$settings_wpcl[] = array(
				'type' => 'sectionend',
				'id'   => 'wpcl-settings',
			);
			$settings_wpcl[] = array(
				'name' => __( 'Looking for other options?', 'wc-product-customer-list' ),
				'id'   => 'wpcl_upgrade',
				'type' => 'title',
				/* translators: %s: URL to the premium version. */
				'desc' => sprintf( __( 'For more options, please upgrade to the <a href="$1%s" target="_blank">premium version</a>.', 'wc-product-customer-list' ), WPCL_PRO_URL ),
			);
			$settings_wpcl[] = array(
				'type' => 'sectionend',
				'id'   => 'wpcl_upgrade',
			);
			return $settings_wpcl;
		} else {
			return $settings;
		}
	}

	/**
	 * Gather all distinct meta keys from orders.
	 *
	 * @return array Associative array of order meta keys.
	 */
	public static function gather_order_meta_keys() {
		global $wpdb;
		$post_type = 'shop_order';
		if ( OrderUtil::custom_orders_table_usage_is_enabled() ) {
			$meta_keys     = $wpdb->get_col( "SELECT DISTINCT meta_key FROM {$wpdb->prefix}wc_orders_meta" );
			$custom_fields = array();
		} else {
			$query = "\n\t\t        SELECT DISTINCT({$wpdb->postmeta}.meta_key)\n\t\t        FROM {$wpdb->posts}\n\t\t        LEFT JOIN {$wpdb->postmeta}\n\t\t        ON {$wpdb->posts}.ID = {$wpdb->postmeta}.post_id\n\t\t        WHERE {$wpdb->posts}.post_type = '%s'\n\t\t        AND {$wpdb->postmeta}.meta_key != ''\n\t\t        ORDER BY {$wpdb->postmeta}.meta_key ASC;\n\t\t    ";
			// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- Legacy code; the fix changes behavior.
			$meta_keys     = $wpdb->get_col( $wpdb->prepare( $query, $post_type ) );
			$custom_fields = array();
		}
		foreach ( $meta_keys as $meta_key ) {
			$custom_fields[ $meta_key ] = $meta_key;
		}
		return $custom_fields;
	}

	/**
	 * Gather all distinct user meta keys.
	 *
	 * @return array Associative array of user meta keys.
	 */
	public static function gather_user_meta() {
		global $wpdb;
		$select = "\n    \t\tSELECT distinct {$wpdb->usermeta}.meta_key\n    \t\tFROM {$wpdb->usermeta}\n\t\t\tORDER BY {$wpdb->usermeta}.meta_key ASC;\n    \t";
		// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- Legacy code; the fix changes behavior.
		$user_meta_keys = $wpdb->get_results( $select );
		$user_fields    = array();
		foreach ( $user_meta_keys as $user_meta_key ) {
			$user_fields[ $user_meta_key->meta_key ] = $user_meta_key->meta_key;
		}
		return $user_fields;
	}

	/**
	 * Gather RightPress product custom fields.
	 *
	 * @return array Associative array of product field keys to labels.
	 */
	public static function gather_rightpress_product_fields() {
		$rightpress_product_fields = array();
		// Query Arguments.
		$args = array(
			'post_type'      => array( 'wccf_product_field' ),
			'post_status'    => array( 'publish' ),
			'posts_per_page' => -1,
			'nopaging'       => true,
			'order'          => 'DESC',
			'orderby'        => 'none',
		);
		// The Query.
		$query = new WP_Query( $args );
		// The Loop.
		if ( $query->have_posts() ) {
			while ( $query->have_posts() ) {
				$query->the_post();
				$rightpress_label                             = get_post_meta( get_the_ID(), 'label', true );
				$rightpress_key                               = get_post_meta( get_the_ID(), 'key', true );
				$rightpress_product_fields[ $rightpress_key ] = $rightpress_label;
			}
		}
		/* Restore original Post Data */
		wp_reset_postdata();
		return $rightpress_product_fields;
	}

	/**
	 * Gather RightPress checkout custom fields.
	 *
	 * @return array Associative array of checkout field keys to labels.
	 */
	public static function gather_rightpress_checkout_fields() {
		$rightpress_checkout_fields = array();
		// Query Arguments.
		$args = array(
			'post_type'      => array( 'wccf_checkout_field' ),
			'post_status'    => array( 'publish' ),
			'posts_per_page' => -1,
			'nopaging'       => true,
			'order'          => 'DESC',
			'orderby'        => 'none',
		);
		// The Query.
		$query = new WP_Query( $args );
		// The Loop.
		if ( $query->have_posts() ) {
			while ( $query->have_posts() ) {
				$query->the_post();
				$rightpress_checkout_label                              = get_post_meta( get_the_ID(), 'label', true );
				$rightpress_checkout_key                                = get_post_meta( get_the_ID(), 'key', true );
				$rightpress_checkout_fields[ $rightpress_checkout_key ] = $rightpress_checkout_label;
			}
		}
		/* Restore original Post Data */
		wp_reset_postdata();
		return $rightpress_checkout_fields;
	}

	// Get order fields (Rightpress).
	/**
	 * Gather RightPress order custom fields.
	 *
	 * @return array Associative array of order field keys to labels.
	 */
	public static function gather_rightpress_order_fields() {
		$rightpress_order_fields = array();
		// Query Arguments.
		$args = array(
			'post_type'      => array( 'wccf_order_field' ),
			'post_status'    => array( 'publish' ),
			'posts_per_page' => -1,
			'nopaging'       => true,
			'order'          => 'DESC',
			'orderby'        => 'none',
		);
		// The Query.
		$query = new WP_Query( $args );
		// The Loop.
		if ( $query->have_posts() ) {
			while ( $query->have_posts() ) {
				$query->the_post();
				$rightpress_order_label                           = get_post_meta( get_the_ID(), 'label', true );
				$rightpress_order_key                             = get_post_meta( get_the_ID(), 'key', true );
				$rightpress_order_fields[ $rightpress_order_key ] = $rightpress_order_label;
			}
		}
		/* Restore original Post Data */
		wp_reset_postdata();
		return $rightpress_order_fields;
	}
}
