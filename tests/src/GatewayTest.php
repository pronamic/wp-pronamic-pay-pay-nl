<?php

namespace Pronamic\WordPress\Pay\Gateways\PayNL;

use Pronamic\WordPress\Pay\Payments\Payment;
use Pronamic\WordPress\Pay\Payments\PaymentStatus;

/**
 * Title: Pay.nl gateway test
 * Description:
 * Copyright: 2005-2026 Pronamic
 * Company: Pronamic
 */
class GatewayTest extends \WP_UnitTestCase {
	/**
	 * Test update status error.
	 *
	 * @link https://github.com/pronamic/wp-pronamic-pay-pay-nl/issues/12
	 */
	public function test_update_status_error() {
		add_filter(
			'pre_http_request',
			fn() => [
				'headers'  => [],
				'body'     => '',
				'response' => [
					'code'    => 403,
					'message' => 'Forbidden',
				],
				'cookies'  => [],
				'filename' => null,
			]
		);

		$config = new Config();

		$config->token      = 'test-api-token';
		$config->service_id = 'SL-1234-5678';

		$gateway = new Gateway( $config );

		$payment = new Payment();

		$payment->set_transaction_id( '1234' );
		$payment->set_status( PaymentStatus::OPEN );

		$message = null;

		try {
			$gateway->update_status( $payment );
		} catch ( \Exception $e ) {
			$message = $e->getMessage();
		}

		$this->assertIsString( $message );
		$this->assertStringContainsString( 'HTTP status code 403', $message );
		$this->assertSame( PaymentStatus::OPEN, $payment->get_status() );
	}
}
