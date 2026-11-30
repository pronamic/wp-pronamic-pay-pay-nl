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

	/**
	 * Test exchange URL in create order request.
	 *
	 * @link https://github.com/pronamic/wp-pronamic-pay-pay-nl/issues/5
	 *
	 * @dataProvider exchange_url_provider
	 *
	 * @param string      $home     Home URL.
	 * @param string|null $expected Expected exchange URL.
	 */
	public function test_exchange_url( $home, $expected ) {
		update_option( 'permalink_structure', '/%postname%/' );

		$GLOBALS['wp_rewrite']->init();

		update_option( 'home', $home );

		$body = null;

		add_filter(
			'pre_http_request',
			function ( $preempt, $args ) use ( &$body ) {
				$body = json_decode( $args['body'], true );

				return [
					'headers'  => [],
					'body'     => '{"orderId":"1234"}',
					'response' => [
						'code'    => 200,
						'message' => 'OK',
					],
					'cookies'  => [],
					'filename' => null,
				];
			},
			10,
			2
		);

		$config = new Config();

		$config->token      = 'test-api-token';
		$config->service_id = 'SL-1234-5678';

		$gateway = new Gateway( $config );

		$payment = new Payment();

		$payment->set_id( 123 );

		$payment->key = 'pay_abc123';

		$payment->set_total_amount( new \Pronamic\WordPress\Money\Money( '10', 'EUR' ) );

		$gateway->start( $payment );

		$this->assertIsArray( $body );
		$this->assertSame( $expected, $body['exchangeUrl'] ?? null );
		$this->assertSame( null !== $expected, array_key_exists( 'exchangeUrl', $body ) );
	}

	/**
	 * Exchange URL provider.
	 *
	 * @return array
	 */
	public function exchange_url_provider() {
		return [
			'public'    => [ 'https://example.org', 'https://example.org/wp-json/pronamic-pay/pay-nl/v1/exchange/123/pay_abc123' ],
			'localhost' => [ 'http://localhost:8888', null ],
			'local'     => [ 'https://shop.local', null ],
			'test'      => [ 'https://shop.test', null ],
		];
	}
}
