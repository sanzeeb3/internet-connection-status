<?php
/**
 * Loads the connection monitor on the front end and in the dashboard.
 *
 * @package InternetConnectionStatus
 */

namespace Sanzeeb3\InternetConnectionStatus;

defined( 'ABSPATH' ) || exit;

/**
 * Script and style loading.
 */
final class Assets {

	const HANDLE = 'icstatus';

	/**
	 * Hook in.
	 *
	 * @return void
	 */
	public static function init() {
		add_action( 'wp_enqueue_scripts', array( self::class, 'frontend' ) );
		add_action( 'admin_enqueue_scripts', array( self::class, 'admin' ) );
	}

	/**
	 * Front end.
	 *
	 * @return void
	 */
	public static function frontend() {
		$settings = Settings::get();

		/**
		 * Filter whether the connection monitor loads on the current front-end request.
		 *
		 * @param bool $load Whether to load.
		 */
		if ( apply_filters( 'icstatus_load_frontend', (bool) $settings['show_frontend'] ) ) {
			self::enqueue( true );
		}
	}

	/**
	 * Dashboard and block editor. The settings page always loads the script so the preview works.
	 *
	 * @param string $hook_suffix Current admin page.
	 * @return void
	 */
	public static function admin( $hook_suffix ) {
		$settings = Settings::get();
		$monitor  = (bool) $settings['show_admin'];

		if ( $monitor || Admin::HOOK_SUFFIX === $hook_suffix ) {
			self::enqueue( $monitor );
		}
	}

	/**
	 * Register and enqueue the monitor.
	 *
	 * @param bool $monitor Whether to watch the connection.
	 * @return void
	 */
	public static function enqueue( $monitor ) {
		if ( wp_script_is( self::HANDLE, 'enqueued' ) ) {
			return;
		}

		wp_enqueue_style(
			self::HANDLE,
			plugins_url( 'assets/css/icstatus.css', ICSTATUS_FILE ),
			array(),
			ICSTATUS_VERSION
		);

		wp_enqueue_script(
			self::HANDLE,
			plugins_url( 'assets/js/icstatus.js', ICSTATUS_FILE ),
			array(),
			ICSTATUS_VERSION,
			array(
				'in_footer' => true,
				'strategy'  => 'defer',
			)
		);

		wp_add_inline_script(
			self::HANDLE,
			'window.icstatusConfig = ' . wp_json_encode( Settings::for_script( $monitor ) ) . ';',
			'before'
		);
	}
}
