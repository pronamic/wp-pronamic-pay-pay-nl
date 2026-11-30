<?php

namespace Pronamic\WordPress\Pay\Gateways\PayNL;

/**
 * Title: Pay.nl client
 * Description:
 * Copyright: 2005-2026 Pronamic
 * Company: Pronamic
 *
 * @version 3.0.0
 * @since   1.0.0
 *
 * @link https://developer.pay.nl/docs/orders-1
 */
class Client {
	/**
	 * Connect API URL.
	 *
	 * @var string
	 */
	const CONNECT_API_URL = 'https://connect.pay.nl/v1/';

	/**
	 * REST API URL.
	 *
	 * @var string
	 */
	const REST_API_URL = 'https://rest.pay.nl/v2/';

	/**
	 * The config for the client
	 *
	 * @var Config
	 */
	private $config;
	/**
	 * Token code.
	 *
	 * @var string|null
	 */
	private $token_code;

	/**
	 * API token.
	 *
	 * @var string
	 */
	private $token;

	/**
	 * Construct and initialize an Pay.nl client.
	 *
	 * @param Config $config     the configuration
	 */
	public function __construct( $config ) {
		$this->config     = $config;
		$this->token_code = $config->token_code;
		$this->token      = $config->token;
	}

	/**
	 * Get authorization header value.
	 *
	 * Authentication occurs via HTTP Basic authentication using:
	 *
	 * - Token code (AT-…) as username and API token as password, or
	 * - Service ID (SL-…) as username and secret as password.
	 *
	 * The token code is optional, configurations created for the previous API only have
	 * an API token. Pay. also accepts the literal username `token` in combination
	 * with the API token as password.
	 *
	 * @return string
	 *
	 * @link https://developer.pay.nl/docs/create-an-order#12-authentication
	 */
	private function get_authorization_header() {
		$username = ( null === $this->token_code || '' === $this->token_code ) ? 'token' : $this->token_code;

		return 'Basic ' . base64_encode( $username . ':' . $this->token ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode
	}

	/**
	 * Send request.
	 *
	 * @param string                          $method HTTP method.
	 * @param string                          $url    URL.
	 * @param object|array<string, mixed>|null $data  Data.
	 * @return object
	 * @throws \Exception Throws exception when the request fails.
	 */
	private function send_request( $method, $url, $data = null ) {
		$args = [
			'method'  => $method,
			'headers' => [
				'Accept'        => 'application/json',
				'Authorization' => $this->get_authorization_header(),
				'Content-Type'  => 'application/json',
			],
		];

		if ( null !== $data && 'GET' !== $method ) {
			$args['body'] = \wp_json_encode( $data );
		}

		if ( null !== $data && 'GET' === $method ) {
			$url = add_query_arg( $data, $url );
		}

		try {
			$response = \Pronamic\WordPress\Http\Facades\Http::request( $url, $args );
		} catch ( \Exception $e ) {
			throw new \Exception(
				\sprintf(
					/* translators: %s: error message */
					__( 'Request to Pay.nl failed: "%s".', 'pronamic-pay-pay-nl' ),
					$e->getMessage()
				),
				0,
				$e
			);
		}

		$status = (int) $response->status();

		// NULL is returned if the JSON cannot be decoded.
		$result = \json_decode( $response->body() );

		// Error described by Pay.
		if ( is_object( $result ) && ( $status >= 400 || isset( $result->title ) || isset( $result->detail ) ) ) {
			$message = $this->parse_error_message( $result );

			if ( '' !== $message ) {
				throw new \Exception( $message );
			}
		}

		// Error without description, for example due to an empty response body.
		if ( $status >= 400 ) {
			throw new \Exception( $this->get_status_error_message( $status ) );
		}

		if ( ! is_object( $result ) ) {
			throw new \Exception(
				\sprintf(
					/* translators: %s: HTTP status code */
					__( 'Unknown response from Pay.nl with status code %s.', 'pronamic-pay-pay-nl' ),
					$status
				)
			);
		}

		return $result;
	}

	/**
	 * Get error message for HTTP status code.
	 *
	 * Pay. responds to invalid credentials with a `401` or `403` status code and an empty body.
	 *
	 * @link https://github.com/pronamic/wp-pronamic-pay-pay-nl/issues/12
	 *
	 * @param int $status HTTP status code.
	 * @return string
	 */
	private function get_status_error_message( int $status ): string {
		switch ( $status ) {
			case 401:
			case 403:
				/* translators: %s: HTTP status code */
				$message = __( 'Pay. denied the request (HTTP status code %s). Please check the token code, API token and service ID in the gateway configuration.', 'pronamic-pay-pay-nl' );
				break;
			case 429:
				/* translators: %s: HTTP status code */
				$message = __( 'Too many requests to Pay. (HTTP status code %s). Please try again later.', 'pronamic-pay-pay-nl' );
				break;
			default:
				/* translators: %s: HTTP status code */
				$message = __( 'Error response from Pay.nl with status code %s.', 'pronamic-pay-pay-nl' );
		}

		return \sprintf( $message, $status );
	}

	/**
	 * Parse error message from result object.
	 *
	 * @param object $result Result.
	 * @return string Error message, empty if the result does not describe an error.
	 *
	 * @link https://developer.pay.nl/docs/error-codes
	 */
	private function parse_error_message( $result ): string {
		$message = '';

		// The detail can be an empty string, in that case use the title.
		foreach ( [ $result->detail ?? null, $result->title ?? null ] as $text ) {
			if ( is_string( $text ) && '' !== trim( $text ) ) {
				$message = trim( $text );

				break;
			}
		}

		$codes = [ $result->code ?? null ];

		$violations = $result->violations ?? null;

		foreach ( is_array( $violations ) ? $violations : [] as $violation ) {
			if ( ! is_object( $violation ) ) {
				continue;
			}

			$codes[] = $violation->code ?? null;

			$text = $violation->message ?? null;
			$path = $violation->propertyPath ?? null;

			if ( ! is_string( $text ) || '' === trim( $text ) ) {
				continue;
			}

			$text     = trim( $text );
			$has_path = is_string( $path ) && '' !== $path;

			// The REST API repeats violations in the detail, as "message" or "path: message".
			if ( str_contains( $message, $has_path ? $path . ': ' . $text : $text ) ) {
				continue;
			}

			$message .= ' ' . $text . ( $has_path ? ' (' . $path . ')' : '' );
		}

		$message = trim( $message );

		if ( '' === $message ) {
			return '';
		}

		$codes = array_unique( array_filter( $codes, fn( $code ) => is_string( $code ) && '' !== $code ) );

		if ( [] !== $codes ) {
			$message .= ' (' . implode( ', ', $codes ) . ')';
		}

		return $message;
	}

	/**
	 * Create order.
	 *
	 * @param array<string, mixed> $order Order.
	 * @return object
	 * @throws \Exception Throws exception when the request fails.
	 *
	 * @link https://developer.pay.nl/reference/api_create_order-1
	 */
	public function create_order( array $order ) {
		return $this->send_request( 'POST', self::CONNECT_API_URL . 'orders', $order );
	}

	/**
	 * Get order status.
	 *
	 * @param string $order_id Order ID.
	 * @return object
	 * @throws \Exception Throws exception when the request fails.
	 *
	 * @link https://developer.pay.nl/reference/api_get_status-1
	 */
	public function get_order_status( $order_id ) {
		return $this->send_request( 'GET', self::CONNECT_API_URL . 'orders/' . rawurlencode( (string) $order_id ) . '/status' );
	}

	/**
	 * Create refund.
	 *
	 * The transaction ID can be an EX code or a Pay. order ID.
	 *
	 * @param string                    $transaction_id Transaction ID.
	 * @param array<string, mixed>      $refund         Refund.
	 * @return object
	 * @throws \Exception Throws exception when the request fails.
	 *
	 * @link https://developer.pay.nl/reference/patch_transactions-transactionid-refund
	 */
	public function create_refund( $transaction_id, array $refund ) {
		return $this->send_request( 'PATCH', self::REST_API_URL . 'transactions/' . rawurlencode( (string) $transaction_id ) . '/refund', $refund );
	}

	/**
	 * Get the service configuration for this account.
	 *
	 * @return object
	 * @throws \Exception Throws exception when the request fails.
	 */
	public function get_service_config() {
		return $this->send_request(
			'GET',
			self::REST_API_URL . 'services/config',
			[
				'serviceId' => $this->config->service_id,
			]
		);
	}

	/**
	 * Get all the payment methods.
	 *
	 * @return array<int|string, array<string, mixed>>
	 * @throws \Exception Throws exception when the request fails.
	 */
	public function get_payment_methods(): array {
		$data            = (array) $this->get_service_config();
		$payment_methods = [];
		foreach ( $data['checkoutOptions'] ?? [] as $checkout_option ) {
			foreach ( $checkout_option->paymentMethods ?? [] as $payment_method ) {
				$payment_methods[ $payment_method->id ] = [
					'id'              => $payment_method->id,
					'name'            => $payment_method->name,
					'description'     => $payment_method->description ?? null,
					'image'           => $payment_method->image ?? null,
					'minAmount'       => $payment_method->minAmount ?? null,
					'maxAmount'       => $payment_method->maxAmount ?? null,
					'targetCountries' => $payment_method->targetCountries ?? [],
				];
			}
		}

		return $payment_methods;
	}
}
