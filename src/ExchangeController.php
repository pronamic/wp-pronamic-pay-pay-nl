<?php

namespace Pronamic\WordPress\Pay\Gateways\PayNL;

use Pronamic\WordPress\Pay\Plugin;
use WP_HTTP_Response;
use WP_REST_Request;
use WP_REST_Response;

/**
 * Title: Pay.nl exchange controller
 * Description: Handles the exchange calls (webhooks) of Pay.
 * Copyright: 2005-2026 Pronamic
 * Company: Pronamic
 *
 * An exchange call is only used as a signal to request the status at Pay., the
 * payload is not trusted and therefore not used.
 *
 * @link https://developer.pay.nl/docs/handling-the-exchange-calls
 * @link https://github.com/pronamic/wp-pronamic-pay-pay-nl/issues/5
 */
class ExchangeController {
	/**
	 * Setup.
	 *
	 * @return void
	 */
	public function setup() {
		\add_action( 'rest_api_init', $this->rest_api_init( ... ) );
		\add_filter( 'rest_pre_serve_request', $this->rest_pre_serve_request( ... ), 10, 3 );
		\add_action( 'pronamic_pay_pay_nl_exchange_status_check', $this->check_payment_status( ... ) );
	}

	/**
	 * REST API init.
	 *
	 * @return void
	 */
	private function rest_api_init() {
		\register_rest_route(
			'pronamic-pay/pay-nl/v1',
			'/exchange/(?P<payment_id>\d+)/(?P<key>[A-Za-z0-9_]+)',
			[
				'methods'             => [
					'GET',
					'POST',
				],
				'callback'            => $this->rest_api_exchange( ... ),
				// Pay. can't authenticate in WordPress, the payment key in the URL is checked in the callback.
				'permission_callback' => '__return_true',
			]
		);
	}

	/**
	 * REST API exchange handler.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return WP_REST_Response
	 *
	 * @phpstan-param WP_REST_Request<array<string, mixed>> $request
	 */
	private function rest_api_exchange( WP_REST_Request $request ): WP_REST_Response {
		// Use the URL parameters only, parameters sent by Pay. in the query or body have priority in `get_param()`.
		$params = $request->get_url_params();

		$payment_id = $params['payment_id'] ?? '';
		$key        = $params['key'] ?? '';

		$payment = \get_pronamic_payment( \is_string( $payment_id ) ? (int) $payment_id : 0 );

		// Same response as for valid requests, to not leak which payments exist and to prevent useless retries.
		if (
			null === $payment
				||
			! \is_string( $key )
				||
			! \is_string( $payment->key )
				||
			'' === $payment->key
				||
			! \hash_equals( $payment->key, $key )
				||
			! $payment->get_gateway() instanceof Gateway
		) {
			return $this->get_response( $request, true, 'Exchange received' );
		}

		// The exchange call can be faster than storing the transaction ID, let Pay. try again later.
		$transaction_id = $payment->get_transaction_id();

		if ( null === $transaction_id || '' === $transaction_id ) {
			return $this->get_response( $request, false, 'Transaction ID not available yet' );
		}

		/**
		 * Pay. waits a maximum of 5 seconds for a response, and meanwhile the customer
		 * also waits. Therefore the status is requested asynchronously.
		 *
		 * The action is deliberately not unique, a running action could already have
		 * requested the previous status.
		 */
		$action_id = \as_enqueue_async_action(
			'pronamic_pay_pay_nl_exchange_status_check',
			[
				'payment_id' => $payment->get_id(),
			],
			'pronamic-pay-pay-nl'
		);

		if ( $action_id > 0 ) {
			$payment->add_note(
				\sprintf(
					/* translators: %d: Action Scheduler action ID */
					\__( 'Pay. exchange call received. The payment status will be requested asynchronously via action ID %d.', 'pronamic-pay-pay-nl' ),
					$action_id
				)
			);
		} else {
			$payment->add_note( \__( 'Pay. exchange call received. The payment status will be requested immediately.', 'pronamic-pay-pay-nl' ) );

			Plugin::update_payment( $payment, false );
		}

		// Log webhook request.
		\do_action( 'pronamic_pay_webhook_log_payment', $payment );

		return $this->get_response( $request, true, 'Exchange received' );
	}

	/**
	 * Get response.
	 *
	 * Pay. requires a JSON object in response to JSON exchange calls and plain text
	 * in response to the other exchange calls.
	 *
	 * @link https://developer.pay.nl/docs/handling-the-exchange-calls#response-on-a-exchange-call
	 *
	 * @param WP_REST_Request $request     Request.
	 * @param bool            $result      Result, Pay. tries again later if false.
	 * @param string          $description Description.
	 * @return WP_REST_Response
	 *
	 * @phpstan-param WP_REST_Request<array<string, mixed>> $request
	 */
	private function get_response( WP_REST_Request $request, bool $result, string $description ): WP_REST_Response {
		$is_json = $request->is_json_content_type() || null !== $request->get_header( 'signature-method' );

		$data = $is_json ? [
			'result'      => $result,
			'description' => $description,
		] : ( $result ? 'TRUE' : 'FALSE' ) . '|' . $description;

		$response = new WP_REST_Response( $data );

		$response->header( 'Cache-Control', 'no-store' );

		return $response;
	}

	/**
	 * Serve plain text responses, WordPress would send these as JSON string including quotes.
	 *
	 * @link https://developer.wordpress.org/reference/hooks/rest_pre_serve_request/
	 *
	 * @param bool             $served  Whether the request has already been served.
	 * @param WP_HTTP_Response $result  Result to send to the client.
	 * @param WP_REST_Request  $request Request.
	 * @return bool
	 *
	 * @phpstan-param WP_REST_Request<array<string, mixed>> $request
	 */
	private function rest_pre_serve_request( $served, $result, $request ) {
		if ( $served || ! \str_starts_with( $request->get_route(), '/pronamic-pay/pay-nl/v1/exchange/' ) ) {
			return $served;
		}

		$data = $result->get_data();

		if ( ! \is_string( $data ) ) {
			return $served;
		}

		if ( ! \headers_sent() ) {
			\header( 'Content-Type: text/plain; charset=UTF-8' );
		}

		if ( 'HEAD' !== $request->get_method() ) {
			echo \esc_html( $data );
		}

		return true;
	}

	/**
	 * Check the payment status.
	 *
	 * @param int $payment_id Payment ID.
	 * @return void
	 */
	private function check_payment_status( int $payment_id ) {
		$payment = \get_pronamic_payment( $payment_id );

		if ( null === $payment ) {
			return;
		}

		Plugin::update_payment( $payment, false );
	}
}
