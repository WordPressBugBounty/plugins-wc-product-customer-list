<?php
/**
 * Helper for the customer list table: finds the highest number of RightPress display values sharing one key.
 *
 * @package WC_Product_Customer_List
 * @version 2.8.5
 */

if ( ! function_exists( 'wpcl_count_rightpress_entries' ) ) {
	/**
	 * Return the highest number of display values that share the same 'key'.
	 *
	 * @param array $display_values Array of display values with 'key' elements.
	 * @return int The highest count found.
	 */
	function wpcl_count_rightpress_entries( $display_values ) {
		$found_keys    = array();
		$highest_count = 0;

		foreach ( $display_values as $display_value ) {
			if ( ! isset( $found_keys[ $display_value['key'] ] ) ) {
				$found_keys[ $display_value['key'] ] = 1;
			} else {
				// phpcs:ignore Universal.Operators.DisallowStandalonePostIncrementDecrement.PostIncrementFound -- The fix changes code, not formatting.
				$found_keys[ $display_value['key'] ]++;
			}

			$highest_count = $found_keys[ $display_value['key'] ] > $highest_count ? $found_keys[ $display_value['key'] ] : $highest_count;
		}

		return $highest_count;
	}
}
