<?php

namespace Pronamic\WordPress\Pay\Gateways\PayNL;

use WP_UnitTestCase;
use WP_Http;

/**
 * Title: Pay.nl client test
 * Description:
 * Copyright: 2005-2026 Pronamic
 * Company: Pronamic
 *
 * @version 2.0.4
 * @since   1.0.0
 */
class ClientTest extends \WP_UnitTestCase {
	/**
	 * Mock HTTP responses.
	 *
	 * @var array
	 */
	private $mock_http_responses;

	/**
	 * Setup.
	 */
	public function set_up() {
		parent::set_up();

		$this->mock_http_responses = [];

		// Mock HTTP response.
		add_filter( 'pre_http_request', [ $this, 'pre_http_request' ], 10, 3 );
	}

	/**
	 * Mock HTTP response.
	 *
	 * @param string $url  URL.
	 * @param string $file File with HTTP response.
	 */
	public function mock_http_response( $url, $file ) {
		$this->mock_http_responses[ $url ] = $file;
	}

	/**
	 * Pre HTTP request
	 *
	 * @link https://github.com/WordPress/WordPress/blob/3.9.1/wp-includes/class-http.php#L150-L164
	 *
	 * @param false|array|\WP_Error $preempt Whether to preempt an HTTP request's return value. Default false.
	 * @param array                 $r       HTTP request arguments.
	 * @param string                $url     The request URL.
	 *
	 * @return array
	 */
	public function pre_http_request( $preempt, $r, $url ) {
		if ( ! isset( $this->mock_http_responses[ $url ] ) ) {
			return $preempt;
		}

		$file = $this->mock_http_responses[ $url ];

		$response = file_get_contents( $file, true );

		$processed_response = WP_Http::processResponse( $response );

		$processed_headers = WP_Http::processHeaders( $processed_response['headers'], $url );

		$processed_headers['body'] = $processed_response['body'];

		return $processed_headers;
	}

	/**
	 * Test authorization header on all requests.
	 *
	 * @link https://github.com/pronamic/wp-pronamic-pay-pay-nl/issues/7
	 *
	 * @dataProvider authorization_header_provider
	 *
	 * @param string|null $token_code           Token code.
	 * @param string      $expected_credentials Expected credentials.
	 * @param string      $client_method        Client method.
	 * @param array       $client_args          Client method arguments.
	 * @param string      $expected_method      Expected HTTP method.
	 * @param string      $expected_url         Expected URL.
	 */
	public function test_authorization_header( $token_code, $expected_credentials, $client_method, $client_args, $expected_method, $expected_url ) {
		$config = new Config();

		$config->token_code = $token_code;
		$config->token      = 'test-api-token';
		$config->service_id = 'SL-1234-5678';

		$requests = [];

		add_filter(
			'pre_http_request',
			function ( $preempt, $args, $url ) use ( &$requests ) {
				$requests[] = [
					'method'        => $args['method'],
					'url'           => $url,
					'authorization' => $args['headers']['Authorization'] ?? null,
				];

				return [
					'headers'  => [],
					'body'     => '{}',
					'response' => [
						'code'    => 200,
						'message' => 'OK',
					],
					'cookies'  => [],
					'filename' => null,
				];
			},
			20,
			3
		);

		$client = new Client( $config );

		$client->$client_method( ...$client_args );

		$this->assertSame(
			[
				[
					'method'        => $expected_method,
					'url'           => $expected_url,
					'authorization' => 'Basic ' . base64_encode( $expected_credentials ), // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode -- Required for HTTP Basic authentication.
				],
			],
			$requests
		);
	}

	/**
	 * Authorization header provider.
	 *
	 * @return array
	 */
	public function authorization_header_provider() {
		$credentials = [
			'token code'       => [ 'AT-1234-5678', 'AT-1234-5678:test-api-token' ],
			'null token code'  => [ null, 'token:test-api-token' ],
			'empty token code' => [ '', 'token:test-api-token' ],
		];

		$requests = [
			'create order'   => [ 'create_order', [ [] ], 'POST', 'https://connect.pay.nl/v1/orders' ],
			'order status'   => [ 'get_order_status', [ '1234' ], 'GET', 'https://connect.pay.nl/v1/orders/1234/status' ],
			'refund'         => [ 'create_refund', [ '1234', [] ], 'PATCH', 'https://rest.pay.nl/v2/transactions/1234/refund' ],
			'service config' => [ 'get_service_config', [], 'GET', 'https://rest.pay.nl/v2/services/config?serviceId=SL-1234-5678' ],
		];

		$data = [];

		foreach ( $credentials as $credentials_name => $credentials_args ) {
			foreach ( $requests as $request_name => $request_args ) {
				$data[ $request_name . ' with ' . $credentials_name ] = array_merge( $credentials_args, $request_args );
			}
		}

		return $data;
	}
}
