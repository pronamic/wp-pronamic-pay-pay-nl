<?php

namespace Pronamic\WordPress\Pay\Gateways\PayNL;

use Pronamic\WordPress\Pay\AbstractGatewayIntegration;
use Pronamic\WordPress\Pay\Payments\Payment;

/**
 * Title: Pay.nl integration
 * Description:
 * Copyright: 2005-2026 Pronamic
 * Company: Pronamic
 *
 * @version 3.0.0
 * @since   1.0.0
 */
class Integration extends AbstractGatewayIntegration {
	/**
	 * Exchange controller, shared by all Pay. integrations.
	 *
	 * @var ExchangeController|null
	 */
	private static $exchange_controller;

	/**
	 * Construct Pay.nl integration.
	 *
	 * @param array<string, mixed> $args Arguments.
	 */
	public function __construct( $args = [] ) {
		$args = wp_parse_args(
			$args,
			[
				'id'            => 'pay_nl',
				'name'          => 'Pay.',
				'url'           => 'https://www.pay.nl/',
				'product_url'   => 'https://www.pay.nl/',
				'dashboard_url' => 'https://my.pay.nl/',
				'register_url'  => 'https://www.pay.nl/registreren/?id=M-7393-3100',
				'provider'      => 'pay_nl',
				'manual_url'    => 'https://www.pronamicpay.com/en/manuals/how-to-connect-pay-nl-to-wordpress-with-pronamic-pay/',
				'supports'      => [
					'payment_status_request',
					'refunds',
					'webhook',
					'webhook_log',
					'webhook_no_config',
				],
			]
		);

		parent::__construct( $args );

		add_filter( 'pronamic_payment_provider_url_pay_nl', [ $this, 'payment_provider_url' ], 10, 2 );
	}

	/**
	 * Setup gateway integration.
	 *
	 * @return void
	 */
	public function setup() {
		// Check if dependencies are met and integration is active.
		if ( ! $this->is_active() ) {
			return;
		}

		/**
		 * Exchange controller.
		 *
		 * The exchange route and status check are not specific to an integration,
		 * so these are set up once. Plugins can register multiple Pay. integrations,
		 * for example for ING Checkout, and each extra setup would result in an
		 * extra status request at Pay. for every exchange call.
		 */
		if ( null !== self::$exchange_controller ) {
			return;
		}

		self::$exchange_controller = new ExchangeController();

		self::$exchange_controller->setup();
	}

	/**
	 * Get settings fields.
	 *
	 * @return array<int, array<string, mixed>>
	 */
	public function get_settings_fields() {
		$fields = [];

		$fields[] = [
			'section'  => 'general',
			'meta_key' => '_pronamic_gateway_pay_nl_token_code',
			'title'    => \__( 'Token code', 'pronamic-pay-pay-nl' ),
			'type'     => 'text',
			'classes'  => [ 'regular-text', 'code' ],
			'tooltip'  => \__( 'Optional. Token code as mentioned at <strong>Merchant → Company information</strong> in the Pay. dashboard.', 'pronamic-pay-pay-nl' ),
		];

		$fields[] = [
			'section'  => 'general',
			'meta_key' => '_pronamic_gateway_pay_nl_token',
			'title'    => \__( 'API token', 'pronamic-pay-pay-nl' ),
			'type'     => 'text',
			'classes'  => [ 'regular-text', 'code' ],
			'tooltip'  => \__( 'API token as mentioned at <strong>Merchant → Company information</strong> in the Pay. dashboard.', 'pronamic-pay-pay-nl' ),
		];

		$fields[] = [
			'section'  => 'general',
			'meta_key' => '_pronamic_gateway_pay_nl_service_id',
			'title'    => \__( 'Service ID', 'pronamic-pay-pay-nl' ),
			'type'     => 'text',
			'classes'  => [ 'regular-text', 'code' ],
			'tooltip'  => \__( 'Service ID as mentioned at <strong>Settings → Sales locations</strong> in the Pay. dashboard.', 'pronamic-pay-pay-nl' ),
		];

		return $fields;
	}

	/**
	 * Payment provider URL.
	 *
	 * @param string|null $url     Payment provider URL.
	 * @param Payment     $payment Payment.
	 * @return string|null
	 */
	public function payment_provider_url( ?string $url, Payment $payment ): ?string {
		$transaction_id = $payment->get_transaction_id();

		if ( null === $transaction_id ) {
			return $url;
		}

		return sprintf(
			'https://my.pay.nl/transactions/details/%s',
			$transaction_id
		);
	}

	/**
	 * Get config.
	 *
	 * @param int $post_id Post ID.
	 * @return Config
	 */
	public function get_config( $post_id ) {
		$config = new Config();

		$config->token_code = $this->get_meta( $post_id, 'pay_nl_token_code' );
		$config->token      = $this->get_meta( $post_id, 'pay_nl_token' );
		$config->service_id = $this->get_meta( $post_id, 'pay_nl_service_id' );

		return $config;
	}

	/**
	 * Get gateway.
	 *
	 * @param int $post_id Post ID.
	 * @return Gateway
	 */
	public function get_gateway( $post_id ) {
		return new Gateway( $this->get_config( $post_id ) );
	}
}
