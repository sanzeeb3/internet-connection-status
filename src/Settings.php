<?php
/**
 * Settings storage, defaults and validation.
 *
 * @package InternetConnectionStatus
 */

namespace Sanzeeb3\InternetConnectionStatus;

defined( 'ABSPATH' ) || exit;

/**
 * All settings live in one option array.
 */
final class Settings {

	const OPTION = 'icstatus_settings';

	const STYLES    = array( 'toast', 'bar', 'overlay' );
	const POSITIONS = array( 'bottom-left', 'bottom-center', 'bottom-right', 'top-left', 'top-center', 'top-right' );
	const THEMES    = array( 'auto', 'light', 'dark' );

	/**
	 * Default values. Message defaults are translated at runtime.
	 *
	 * @return array<string, mixed>
	 */
	public static function defaults() {
		return array(
			'show_frontend'   => true,
			'show_admin'      => true,
			'style'           => 'toast',
			'position'        => 'bottom-center',
			'theme'           => 'auto',
			'offline_color'   => '#ef4444',
			'online_color'    => '#10b981',
			'slow_color'      => '#f59e0b',
			'offline_title'   => __( 'You are offline', 'internet-connection-status' ),
			'offline_text'    => __( 'Check your Wi-Fi or mobile data. We will reconnect automatically.', 'internet-connection-status' ),
			'online_title'    => __( 'Back online', 'internet-connection-status' ),
			'online_text'     => __( 'Your connection has been restored.', 'internet-connection-status' ),
			'slow_title'      => __( 'Slow connection', 'internet-connection-status' ),
			'slow_text'       => __( 'Pages may take a little longer to load.', 'internet-connection-status' ),
			'show_online'     => true,
			'online_duration' => 4,
			'detect_slow'     => true,
			'verify'          => true,
			'verify_interval' => 30,
			'protect_forms'   => true,
			'show_timer'      => true,
			'show_retry'      => true,
			'sound'           => false,
		);
	}

	/**
	 * Saved settings merged over the defaults.
	 *
	 * @return array<string, mixed>
	 */
	public static function get() {
		$saved = get_option( self::OPTION, array() );

		return array_merge( self::defaults(), is_array( $saved ) ? $saved : array() );
	}

	/**
	 * Register the option with the Settings API.
	 *
	 * @return void
	 */
	public static function register() {
		register_setting(
			'icstatus',
			self::OPTION,
			array(
				'type'              => 'array',
				'sanitize_callback' => array( self::class, 'sanitize' ),
				'default'           => array(),
			)
		);
	}

	/**
	 * Remove the options left behind by 1.x, which shares nothing with this version.
	 *
	 * @return void
	 */
	public static function remove_legacy() {
		if ( false !== get_option( 'internet_connection_status' ) || false !== get_option( 'ics_review_notice_dismissed' ) ) {
			delete_option( 'internet_connection_status' );
			delete_option( 'ics_review_notice_dismissed' );
		}
	}

	/**
	 * Sanitize and validate a submitted settings array.
	 *
	 * @param mixed $input Raw input.
	 * @return array<string, mixed>
	 */
	public static function sanitize( $input ) {
		$input    = is_array( $input ) ? $input : array();
		$defaults = self::defaults();
		$clean    = array();

		foreach ( array( 'show_frontend', 'show_admin', 'show_online', 'detect_slow', 'verify', 'protect_forms', 'show_timer', 'show_retry', 'sound' ) as $key ) {
			$clean[ $key ] = ! empty( $input[ $key ] );
		}

		$clean['style']    = self::choice( $input, 'style', self::STYLES, $defaults['style'] );
		$clean['position'] = self::choice( $input, 'position', self::POSITIONS, $defaults['position'] );
		$clean['theme']    = self::choice( $input, 'theme', self::THEMES, $defaults['theme'] );

		foreach ( array( 'offline_color', 'online_color', 'slow_color' ) as $key ) {
			$color         = isset( $input[ $key ] ) ? sanitize_hex_color( (string) $input[ $key ] ) : '';
			$clean[ $key ] = $color ? $color : $defaults[ $key ];
		}

		foreach ( array( 'offline_title', 'online_title', 'slow_title' ) as $key ) {
			$clean[ $key ] = isset( $input[ $key ] ) ? sanitize_text_field( (string) $input[ $key ] ) : $defaults[ $key ];
		}

		foreach ( array( 'offline_text', 'online_text', 'slow_text' ) as $key ) {
			$clean[ $key ] = isset( $input[ $key ] ) ? sanitize_textarea_field( (string) $input[ $key ] ) : $defaults[ $key ];
		}

		$clean['online_duration'] = self::number( $input, 'online_duration', 1, 30, $defaults['online_duration'] );
		$clean['verify_interval'] = self::number( $input, 'verify_interval', 10, 300, $defaults['verify_interval'] );

		return $clean;
	}

	/**
	 * Configuration handed to the browser script.
	 *
	 * @param bool $monitor Whether the script should watch the connection (false = preview only).
	 * @return array<string, mixed>
	 */
	public static function for_script( $monitor = true ) {
		$s = self::get();

		$config = array(
			'monitor'        => (bool) $monitor,
			'pingUrl'        => plugins_url( 'assets/ping.txt', ICSTATUS_FILE ),
			'style'          => $s['style'],
			'position'       => $s['position'],
			'theme'          => $s['theme'],
			'colors'         => array(
				'offline' => $s['offline_color'],
				'online'  => $s['online_color'],
				'slow'    => $s['slow_color'],
			),
			'messages'       => array(
				'offline' => array(
					'title' => $s['offline_title'],
					'text'  => $s['offline_text'],
				),
				'online'  => array(
					'title' => $s['online_title'],
					'text'  => $s['online_text'],
				),
				'slow'    => array(
					'title' => $s['slow_title'],
					'text'  => $s['slow_text'],
				),
			),
			'showOnline'     => (bool) $s['show_online'],
			'onlineDuration' => (int) $s['online_duration'],
			'detectSlow'     => (bool) $s['detect_slow'],
			'verify'         => (bool) $s['verify'],
			'verifyInterval' => (int) $s['verify_interval'],
			'protectForms'   => (bool) $s['protect_forms'],
			'showTimer'      => (bool) $s['show_timer'],
			'showRetry'      => (bool) $s['show_retry'],
			'sound'          => (bool) $s['sound'],
			'i18n'           => array(
				'retry'       => __( 'Try now', 'internet-connection-status' ),
				'checking'    => __( 'Checking…', 'internet-connection-status' ),
				'dismiss'     => __( 'Dismiss', 'internet-connection-status' ),
				/* translators: %s: elapsed time, e.g. 1:05 */
				'offlineFor'  => __( 'Offline for %s', 'internet-connection-status' ),
				/* translators: %d: seconds until the next reconnection attempt */
				'retryIn'     => __( 'Retrying in %ds', 'internet-connection-status' ),
				'unreachable' => __( 'Your device is connected, but the site cannot be reached right now.', 'internet-connection-status' ),
				'formBlocked' => __( 'Your form was not sent because you are offline. Nothing was lost: submit it again once you are back online.', 'internet-connection-status' ),
			),
		);

		/**
		 * Filter the configuration passed to the connection monitor script.
		 *
		 * @param array $config Script configuration.
		 */
		return apply_filters( 'icstatus_script_config', $config );
	}

	/**
	 * Pick an allowed value or fall back.
	 *
	 * @param array<string, mixed> $input   Input.
	 * @param string               $key     Key.
	 * @param string[]             $allowed Allowed values.
	 * @param string               $fallback Fallback.
	 * @return string
	 */
	private static function choice( $input, $key, $allowed, $fallback ) {
		$value = isset( $input[ $key ] ) ? sanitize_key( (string) $input[ $key ] ) : '';

		return in_array( $value, $allowed, true ) ? $value : $fallback;
	}

	/**
	 * Clamp an integer into a range.
	 *
	 * @param array<string, mixed> $input    Input.
	 * @param string               $key      Key.
	 * @param int                  $min      Minimum.
	 * @param int                  $max      Maximum.
	 * @param int                  $fallback Fallback.
	 * @return int
	 */
	private static function number( $input, $key, $min, $max, $fallback ) {
		if ( ! isset( $input[ $key ] ) || ! is_numeric( $input[ $key ] ) ) {
			return $fallback;
		}

		return max( $min, min( $max, absint( $input[ $key ] ) ) );
	}
}
