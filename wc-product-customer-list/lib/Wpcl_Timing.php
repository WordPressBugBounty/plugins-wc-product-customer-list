<?php
/**
 * Timing utility for debugging performance.
 *
 * @package WC_Product_Customer_List
 */

/**
 * Singleton class to track and display execution timings for debugging.
 */
class Wpcl_Timing {
	/**
	 * Singleton instance.
	 *
	 * @var Wpcl_Timing|null
	 */
	private static $instance = null;

	/**
	 * Array of recorded timings keyed by microtime.
	 *
	 * @var array
	 */
	private $timings = array();

	/**
	 * Private constructor to enforce singleton pattern.
	 */
	private function __construct() {
	}

	/**
	 * Get the singleton instance.
	 *
	 * @return Wpcl_Timing The singleton instance.
	 */
	public static function getInstance() { // phpcs:ignore WordPress.NamingConventions.ValidFunctionName.MethodNameInvalid -- The fix changes behavior.
		// phpcs:ignore Universal.Operators.StrictComparisons.LooseEqual, WordPress.PHP.YodaConditions.NotYoda -- Mixed types; the fix changes behavior.
		if ( self::$instance == null ) {
			self::$instance = new Wpcl_Timing();
		}

		return self::$instance;
	}

	/**
	 * Record a timing entry with the current microtime; does nothing unless WPCL_DEBUG is on.
	 *
	 * @param string $text Label describing the timing checkpoint.
	 * @return void
	 */
	public function add_timing( $text ) {

		// phpcs:ignore Universal.Operators.StrictComparisons.LooseEqual -- Mixed types; the fix changes behavior.
		if ( ! defined( 'WPCL_DEBUG' ) || WPCL_DEBUG == false ) {
			return;
		}

		$this->timings[ (string) microtime( true ) ] = $text;
	}

	/**
	 * Calculate and display all recorded timings.
	 *
	 * @param bool $display_in_js_console Whether to output timings to the browser JS console.
	 * @return array|false Calculated timing data, or false if debugging is disabled.
	 */
	public function display_timings( $display_in_js_console = true ) {

		// phpcs:ignore Universal.Operators.StrictComparisons.LooseEqual -- Mixed types; the fix changes behavior.
		if ( ! defined( 'WPCL_DEBUG' ) || WPCL_DEBUG == false ) {
			return false;
		}

		$sorted_timings = $this->timings;
		ksort( $sorted_timings );

		$calculated    = array();
		$previous_time = 0;
		$first_entry   = true;
		$start_time    = 0;

		foreach ( $sorted_timings as $microtime => $text ) {

			$microtime = floatval( $microtime );

			if ( $first_entry ) {
				$start_time = $microtime;
			}

			if ( $previous_time > 0 ) {
				$duration             = $microtime - $previous_time;
				$duration_since_start = $microtime - $start_time;
			} else {
				// phpcs:ignore Squiz.PHP.DisallowMultipleAssignments.Found -- The fix changes code, not formatting.
				$duration = $duration_since_start = 'begin';
			}

			$pretty_time = DateTime::createFromFormat( 'U.u', sprintf( '%.f', $microtime ) );

			$calculated[] = array(
				$pretty_time->format( 'Y-m-dH:i:s.u' ),
				$text,
				round( $duration, 3 ),
				round( $duration_since_start, 3 ),
			);

			$previous_time = $microtime;
			$first_entry   = false;
		}

		if ( $display_in_js_console ) {
			// phpcs:ignore WordPress.WP.AlternativeFunctions.json_encode_json_encode -- Legacy code; the fix changes behavior.
			echo '<script>console.table(' . json_encode( $calculated ) . ')</script>';
		}

		return $calculated;
	}
}
