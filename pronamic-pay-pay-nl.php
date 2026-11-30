<?php
/**
 * Plugin Name: Pronamic Pay Pay.nl (development)
 * Plugin URI: https://github.com/pronamic/wp-pronamic-pay-pay-nl
 * Description: Development plugin that loads the Pay.nl library from this repository in the Pronamic Pay plugin, via the Jetpack autoloader and the `JETPACK_AUTOLOAD_DEV` constant.
 *
 * Version: 4.7.0
 * Requires PHP: 8.2
 * Requires Plugins: pronamic-ideal
 *
 * Author: Pronamic
 * Author URI: https://www.pronamic.eu/
 *
 * License: GPL-3.0-or-later
 *
 * GitHub URI: https://github.com/pronamic/wp-pronamic-pay-pay-nl
 *
 * @author    Pronamic <info@pronamic.eu>
 * @copyright 2005-2026 Pronamic
 * @license   GPL-3.0-or-later
 * @package   Pronamic\WordPress\Pay\Gateways\PayNL
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Autoload.
 *
 * The Pronamic Pay plugin already registers the Pay.nl gateway integration,
 * so loading the autoloader is all that is needed here.
 */
require_once __DIR__ . '/vendor/autoload_packages.php';
