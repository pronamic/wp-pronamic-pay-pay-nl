<?php
/**
 * Plugin Name: Pronamic Pay with Pay.
 * Plugin URI: https://github.com/pronamic/wp-pronamic-pay-pay-nl
 * Description: Accept payments in WordPress via Pay. with the Pronamic Pay payment processing library.
 *
 * Version: 4.8.1
 * Requires at least: 5.9
 * Requires PHP: 8.3
 *
 * Author: Pronamic
 * Author URI: https://www.pronamic.eu/
 *
 * License: GPL-3.0-or-later
 *
 * Text Domain: pronamic-pay-pay-nl
 * Domain Path: /languages/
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
 */
require_once __DIR__ . '/vendor/autoload_packages.php';

/**
 * Bootstrap.
 */
\Pronamic\WordPress\Pay\Plugin::instance(
	[
		'action_scheduler' => __DIR__ . '/vendor/woocommerce/action-scheduler/action-scheduler.php',
		'file'             => __FILE__,
	]
);

add_filter(
	'pronamic_pay_gateways',
	static function ( $gateways ) {
		// The Pronamic Pay plugin (`pronamic-ideal`) also registers this gateway.
		foreach ( $gateways as $gateway ) {
			if ( $gateway instanceof \Pronamic\WordPress\Pay\Gateways\PayNL\Integration && 'pay_nl' === $gateway->get_id() ) {
				return $gateways;
			}
		}

		$gateways[] = new \Pronamic\WordPress\Pay\Gateways\PayNL\Integration();

		return $gateways;
	},
	20
);
