<?php
/**
 * Helper utilities for WC Product Customer List.
 *
 * @package WC_Product_Customer_List
 */

// If this file is called directly, abort.
if ( ! defined( 'WPINC' ) ) {
	die;
}

/**
 * Provides shared helper methods used across the plugin.
 */
class Wpcl_Helpers {

	/**
	 * Constructor.
	 */
	public function __construct() {
	}


	/**
	 * Recursively apply a callback to all values in an array.
	 *
	 * @see https://www.php.net/manual/en/function.array-map.php#112857
	 *
	 * @param callable $callback The callback function to apply.
	 * @param array    $array    The array to process recursively.
	 * @return array The processed array.
	 */
	public static function array_map_recursive( $callback, $array ) { // phpcs:ignore Universal.NamingConventions.NoReservedKeywordParameterNames.arrayFound -- The fix changes code, not formatting.
		foreach ( $array as $key => $value ) {
			if ( is_array( $array[ $key ] ) ) {
				$array[ $key ] = self::array_map_recursive( $callback, $array[ $key ] );
			} else {
				$array[ $key ] = call_user_func( $callback, $array[ $key ] );
			}
		}

		return $array;
	}


	/**
	 * Check whether a given post ID is a WooCommerce product or variation.
	 *
	 * @param int $post_id The post ID to check.
	 * @return bool True if the post is a product or variation, false otherwise.
	 */
	public static function is_it_a_woo_product( $post_id ) {
		$product_test = get_post( $post_id );

		if ( empty( $product_test )
			// phpcs:ignore WordPress.PHP.StrictInArray.MissingTrueStrict -- Mixed types; the fix changes behavior.
			|| in_array(
				$product_test->post_type,
				array(
					'product',
					'product_variation',
				)
			) === false ) {

			return false;
		}

		return true;
	}
}
