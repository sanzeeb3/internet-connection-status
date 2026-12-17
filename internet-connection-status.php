<?php
/**
 * Plugin Name:       Internet Connection Status
 * Plugin URI:        https://github.com/sanzeeb3/internet-connection-status
 * Description:       Tell visitors the moment their internet connection drops, slows down or comes back, and stop forms from being sent into the void while offline.
 * Version:           2.0.0
 * Requires at least: 6.3
 * Requires PHP:      7.4
 * Author:            Sanjeev Aryal
 * Author URI:        https://sanjeebaryal.com.np
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       internet-connection-status
 *
 * @package InternetConnectionStatus
 */

namespace Sanzeeb3\InternetConnectionStatus;

defined( 'ABSPATH' ) || exit;

define( 'ICSTATUS_VERSION', '2.0.0' );
define( 'ICSTATUS_FILE', __FILE__ );

require_once __DIR__ . '/src/Settings.php';
require_once __DIR__ . '/src/Assets.php';
require_once __DIR__ . '/src/Admin.php';

add_action( 'plugins_loaded', array( Assets::class, 'init' ) );

if ( is_admin() ) {
	add_action( 'plugins_loaded', array( Admin::class, 'init' ) );
}
