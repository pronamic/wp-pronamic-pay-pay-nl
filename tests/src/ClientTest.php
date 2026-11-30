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

	/**
	 * Mock response to all requests.
	 *
	 * @param array|\WP_Error $response Response.
	 */
	private function mock_response( $response ) {
		add_filter( 'pre_http_request', fn() => $response, 20 );
	}

	/**
	 * Request the order status and return the exception.
	 *
	 * @return \Exception
	 */
	private function get_request_exception() {
		$config = new Config();

		$config->token_code = 'AT-1234-5678';
		$config->token      = 'test-api-token';
		$config->service_id = 'SL-1234-5678';

		$client = new Client( $config );

		try {
			$client->get_order_status( '1234' );
		} catch ( \Exception $e ) {
			return $e;
		}

		$this->fail( 'Expected exception was not thrown.' );
	}

	/**
	 * Test error message.
	 *
	 * @link https://github.com/pronamic/wp-pronamic-pay-pay-nl/issues/12
	 *
	 * @dataProvider error_message_provider
	 *
	 * @param int    $status   HTTP status code.
	 * @param string $body     Response body.
	 * @param string $expected Expected message.
	 */
	public function test_error_message( $status, $body, $expected ) {
		$this->mock_response(
			[
				'headers'  => [],
				'body'     => $body,
				'response' => [
					'code'    => $status,
					'message' => '',
				],
				'cookies'  => [],
				'filename' => null,
			]
		);

		$exception = $this->get_request_exception();

		$this->assertSame( $expected, $exception->getMessage() );
		$this->assertSame( 0, $exception->getCode() );
		$this->assertStringNotContainsString( 'test-api-token', $exception->getMessage() );
	}

	/**
	 * Error message provider.
	 *
	 * @return array
	 */
	public function error_message_provider() {
		$denied = 'Pay. denied the request (HTTP status code %s). Please check the token code, API token and service ID in the gateway configuration.';

		return [
			'401 empty'             => [ 401, '', sprintf( $denied, 401 ) ],
			'403 empty'             => [ 403, '', sprintf( $denied, 403 ) ],
			'403 HTML'              => [ 403, '<html><body>test-api-token</body></html>', sprintf( $denied, 403 ) ],
			'403 described'         => [ 403, '{"code":"PAY-2126","title":"The used Authentication does not have access to this terminal.","detail":""}', 'The used Authentication does not have access to this terminal. (PAY-2126)' ],
			'404 empty detail'      => [ 404, '{"type":"https:\/\/developer.pay.nl\/docs\/error-codes","code":"PAY-2001","title":"De gevraagde bestelling kon niet worden gevonden.","detail":""}', 'De gevraagde bestelling kon niet worden gevonden. (PAY-2001)' ],
			'422 connect'           => [ 422, '{"code":"PAY-2002","title":"The order amount is too low.","detail":"Order amount [0] is lower than the minimum of [1]"}', 'Order amount [0] is lower than the minimum of [1] (PAY-2002)' ],
			'400 REST with path'    => [ 400, '{"title":"An error occurred","detail":"amount: Is empty","violations":[{"propertyPath":"amount","message":"Is empty","code":"PAY-2828"}]}', 'amount: Is empty (PAY-2828)' ],
			'422 REST without path' => [ 422, '{"title":"An error occurred","detail":"Refund too fast","violations":[{"propertyPath":null,"message":"Refund too fast","code":"PAY-3000"}]}', 'Refund too fast (PAY-3000)' ],
			'same text, other path' => [ 400, '{"detail":"amount: Is empty","violations":[{"propertyPath":"amount","message":"Is empty","code":"PAY-1"},{"propertyPath":"currency","message":"Is empty","code":"PAY-1"}]}', 'amount: Is empty Is empty (currency) (PAY-1)' ],
			'violations only'       => [ 422, '{"violations":[null,{"propertyPath":"amount","message":"Is empty"}]}', 'Is empty (amount)' ],
			'unexpected types'      => [ 400, '{"title":[],"detail":{},"code":1,"violations":[{"message":[],"propertyPath":{},"code":[]}]}', 'Error response from Pay.nl with status code 400.' ],
			'429 empty'             => [ 429, '', 'Too many requests to Pay. (HTTP status code 429). Please try again later.' ],
			'500 empty'             => [ 500, '', 'Error response from Pay.nl with status code 500.' ],
			'400 empty object'      => [ 400, '{}', 'Error response from Pay.nl with status code 400.' ],
			'200 described error'   => [ 200, '{"title":"An error occurred"}', 'An error occurred' ],
			'200 empty'             => [ 200, '', 'Unknown response from Pay.nl with status code 200.' ],
			'200 invalid JSON'      => [ 200, '{', 'Unknown response from Pay.nl with status code 200.' ],
		];
	}

	/**
	 * Test transport error.
	 */
	public function test_transport_error() {
		$this->mock_response( new \WP_Error( 'http_request_failed', 'Connection timed out' ) );

		$exception = $this->get_request_exception();

		$this->assertSame( 'Request to Pay.nl failed: "Connection timed out".', $exception->getMessage() );
		$this->assertInstanceOf( \Pronamic\WordPress\Http\Exceptions\Exception::class, $exception->getPrevious() );
		$this->assertStringNotContainsString( 'test-api-token', $exception->getMessage() );
	}
}
