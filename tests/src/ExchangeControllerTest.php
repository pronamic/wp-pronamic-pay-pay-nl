<?php

namespace Pronamic\WordPress\Pay\Gateways\PayNL;

use Pronamic\WordPress\Money\Money;
use Pronamic\WordPress\Pay\Payments\Payment;
use Pronamic\WordPress\Pay\Payments\PaymentStatus;

/**
 * Title: Pay.nl exchange controller test
 * Description:
 * Copyright: 2005-2026 Pronamic
 * Company: Pronamic
 *
 * @link https://github.com/pronamic/wp-pronamic-pay-pay-nl/issues/5
 */
class ExchangeControllerTest extends \WP_UnitTestCase {
	/**
	 * Payment.
	 *
	 * @var Payment
	 */
	private $payment;

	/**
	 * Status code in Pay. API response.
	 *
	 * @var int
	 */
	private $api_status = 20;

	/**
	 * Requested URLs.
	 *
	 * @var string[]
	 */
	private $requested_urls = [];

	/**
	 * Setup.
	 */
	public function set_up() {
		parent::set_up();

		add_filter(
			'pre_http_request',
			function ( $preempt, $args, $url ) {
				$this->requested_urls[] = $url;

				return [
					'headers'  => [],
					'body'     => wp_json_encode( [ 'status' => [ 'code' => $this->api_status ] ] ),
					'response' => [
						'code'    => 200,
						'message' => 'OK',
					],
					'cookies'  => [],
					'filename' => null,
				];
			},
			10,
			3
		);

		$config_id = self::factory()->post->create(
			[
				'post_type'   => 'pronamic_gateway',
				'post_status' => 'publish',
			]
		);

		update_post_meta( $config_id, '_pronamic_gateway_id', 'pay_nl' );
		update_post_meta( $config_id, '_pronamic_gateway_pay_nl_token', 'test-api-token' );
		update_post_meta( $config_id, '_pronamic_gateway_pay_nl_service_id', 'SL-1234-5678' );

		$this->payment = new Payment();

		$this->payment->key = 'pay_abc123';

		$this->payment->set_config_id( $config_id );
		$this->payment->set_total_amount( new Money( '10', 'EUR' ) );
		$this->payment->set_transaction_id( '1234' );
		$this->payment->set_status( PaymentStatus::OPEN );
		$this->payment->save();

		$GLOBALS['wp_rest_server'] = new \Spy_REST_Server();

		do_action( 'rest_api_init', $GLOBALS['wp_rest_server'] );
	}

	/**
	 * Tear down.
	 */
	public function tear_down() {
		$GLOBALS['wp_rest_server'] = null;

		parent::tear_down();
	}

	/**
	 * Get number of notes about exchange calls.
	 *
	 * @return int
	 */
	private function count_notes() {
		$notes = get_comments(
			[
				'post_id' => $this->payment->get_id(),
				'type'    => 'payment_note',
			]
		);

		return count( array_filter( $notes, fn( $note ) => str_contains( $note->comment_content, 'exchange call' ) ) );
	}

	/**
	 * Get number of scheduled actions.
	 *
	 * @return int
	 */
	private function count_actions() {
		return count(
			as_get_scheduled_actions(
				[
					'hook'     => 'pronamic_pay_pay_nl_exchange_status_check',
					'args'     => [ 'payment_id' => $this->payment->get_id() ],
					'per_page' => -1,
				],
				'ids'
			)
		);
	}

	/**
	 * Create request.
	 *
	 * @param string      $method  Method.
	 * @param string|null $key     Key.
	 * @param array       $headers Headers.
	 * @param string      $body    Body.
	 * @return \WP_REST_Request
	 */
	private function create_request( $method = 'GET', $key = 'pay_abc123', $headers = [], $body = '' ) {
		$request = new \WP_REST_Request( $method, sprintf( '/pronamic-pay/pay-nl/v1/exchange/%d/%s', $this->payment->get_id(), $key ) );

		$request->set_headers( $headers );
		$request->set_body( $body );

		return $request;
	}

	/**
	 * Serve response like WordPress does.
	 *
	 * @param \WP_REST_Request  $request  Request.
	 * @param \WP_REST_Response $response Response.
	 * @return string|null Output, null if not served by a filter.
	 */
	private function serve( $request, $response ) {
		ob_start();

		$served = apply_filters( 'rest_pre_serve_request', false, $response, $request, rest_get_server() );

		$output = ob_get_clean();

		return $served ? $output : null;
	}

	/**
	 * Test response formats.
	 *
	 * @dataProvider format_provider
	 *
	 * @param string $method  Method.
	 * @param array  $headers Headers.
	 * @param string $body    Body.
	 * @param bool   $is_json Is JSON response expected.
	 */
	public function test_format( $method, $headers, $body, $is_json ) {
		$request  = $this->create_request( $method, 'pay_abc123', $headers, $body );
		$response = rest_do_request( $request );
		$output   = $this->serve( $request, $response );

		$this->assertSame( 200, $response->get_status() );
		$this->assertSame( 'no-store', $response->get_headers()['Cache-Control'] );

		if ( $is_json ) {
			$this->assertNull( $output );
			$this->assertTrue( $response->get_data()['result'] );
		} else {
			$this->assertSame( 'TRUE|Exchange received', $output );
		}

		$this->assertSame( 1, $this->count_actions() );
		$this->assertSame( 1, $this->count_notes() );
		$this->assertNotEmpty( get_post_meta( $this->payment->get_config_id(), '_pronamic_gateway_webhook_log', true ) );
		$this->assertSame( [], $this->requested_urls );
	}

	/**
	 * Format provider.
	 *
	 * @return array
	 */
	public function format_provider() {
		return [
			'GET'         => [ 'GET', [], '', false ],
			'form POST'   => [ 'POST', [ 'Content-Type' => 'application/x-www-form-urlencoded' ], 'action=new_ppt&order_id=1234', false ],
			'JSON'        => [ 'POST', [ 'Content-Type' => 'application/json' ], '{"event":"status_changed"}', true ],
			'signed JSON' => [ 'POST', [ 'Signature-Method' => 'HMAC' ], '{"event":"status_changed"}', true ],
		];
	}

	/**
	 * Test invalid key, also if the valid key is sent as parameter.
	 */
	public function test_invalid_key() {
		$request = $this->create_request( 'POST', 'pay_invalid' );

		$request->set_query_params( [ 'key' => 'pay_abc123' ] );
		$request->set_body_params( [ 'key' => 'pay_abc123' ] );

		$response = rest_do_request( $request );

		$this->assertSame( 'TRUE|Exchange received', $this->serve( $request, $response ) );
		$this->assertSame( 0, $this->count_actions() );
		$this->assertSame( 0, $this->count_notes() );
	}

	/**
	 * Test parameters can not override the path.
	 */
	public function test_parameters_do_not_override_path() {
		$request = $this->create_request( 'POST' );

		$request->set_query_params( [ 'payment_id' => '999999' ] );
		$request->set_body_params(
			[
				'payment_id' => '999999',
				'key'        => 'other',
			]
		);

		rest_do_request( $request );

		$this->assertSame( 1, $this->count_actions() );
	}

	/**
	 * Test payment without key.
	 */
	public function test_empty_key() {
		$this->payment->key = '';
		$this->payment->save();

		rest_do_request( $this->create_request() );

		$this->assertSame( 0, $this->count_actions() );
	}

	/**
	 * Test unknown payment.
	 */
	public function test_unknown_payment() {
		$request = new \WP_REST_Request( 'GET', '/pronamic-pay/pay-nl/v1/exchange/999999/pay_abc123' );

		$response = rest_do_request( $request );

		$this->assertSame( 'TRUE|Exchange received', $this->serve( $request, $response ) );
	}

	/**
	 * Test other gateway.
	 */
	public function test_other_gateway() {
		// New configuration, because gateways are cached per configuration.
		$config_id = self::factory()->post->create( [ 'post_type' => 'pronamic_gateway' ] );

		update_post_meta( $config_id, '_pronamic_gateway_id', 'other' );

		$this->payment->set_config_id( $config_id );
		$this->payment->save();

		rest_do_request( $this->create_request() );

		$this->assertSame( 0, $this->count_actions() );
	}

	/**
	 * Test payment without transaction ID.
	 */
	public function test_no_transaction_id() {
		$this->payment->set_transaction_id( null );
		$this->payment->save();

		$request  = $this->create_request();
		$response = rest_do_request( $request );

		$this->assertSame( 200, $response->get_status() );
		$this->assertStringStartsWith( 'FALSE|', $this->serve( $request, $response ) );
		$this->assertSame( 0, $this->count_actions() );
	}

	/**
	 * Test status is retrieved from the API, regardless of the payload.
	 *
	 * @dataProvider status_provider
	 *
	 * @param int    $api_status Status code in Pay. API response.
	 * @param string $expected   Expected payment status.
	 */
	public function test_status( $api_status, $expected ) {
		$this->api_status = $api_status;

		rest_do_request( $this->create_request( 'POST', 'pay_abc123', [ 'Content-Type' => 'application/json' ], '{"object":{"status":{"code":100}}}' ) );

		do_action( 'pronamic_pay_pay_nl_exchange_status_check', $this->payment->get_id() );

		$this->assertContains( 'https://connect.pay.nl/v1/orders/1234/status', $this->requested_urls );
		$this->assertSame( $expected, get_pronamic_payment( $this->payment->get_id() )->get_status() );
	}

	/**
	 * Status provider.
	 *
	 * @return array
	 */
	public function status_provider() {
		return [
			'open' => [ 20, PaymentStatus::OPEN ],
			'paid' => [ 100, PaymentStatus::SUCCESS ],
		];
	}

	/**
	 * Test fallback if the action can not be scheduled.
	 */
	public function test_fallback() {
		add_filter( 'pre_as_enqueue_async_action', fn() => 0 );

		$this->api_status = 100;

		rest_do_request( $this->create_request() );

		$this->assertSame( PaymentStatus::SUCCESS, get_pronamic_payment( $this->payment->get_id() )->get_status() );
	}

	/**
	 * Test the exchange controller is set up once for multiple integrations.
	 */
	public function test_setup_once_for_multiple_integrations() {
		$count = fn() => count( $GLOBALS['wp_filter']['pronamic_pay_pay_nl_exchange_status_check']->callbacks[10] ?? [] );

		$this->assertSame( 1, $count() );

		foreach ( [ 'ing-checkout', 'ing-checkout-test' ] as $id ) {
			$integration = new Integration(
				[
					'id'       => $id,
					'provider' => 'ing',
				]
			);

			$integration->setup();
		}

		$this->assertSame( 1, $count() );
	}

	/**
	 * Test other REST API routes are served by WordPress.
	 */
	public function test_other_route() {
		$request = new \WP_REST_Request( 'GET', '/wp/v2/types' );

		$this->assertNull( $this->serve( $request, new \WP_REST_Response( 'test' ) ) );
	}
}
