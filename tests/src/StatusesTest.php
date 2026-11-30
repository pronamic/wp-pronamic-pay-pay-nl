<?php

namespace Pronamic\WordPress\Pay\Gateways\PayNL;

use PHPUnit_Framework_TestCase;
use Pronamic\WordPress\Pay\Payments\PaymentStatus as Core_Statuses;

/**
 * Title: Pay.nl states constants tests
 * Description:
 * Copyright: 2005-2026 Pronamic
 * Company: Pronamic
 *
 * @version 2.0.4
 * @since   1.0.0
 */
class StatusesTest extends \PHPUnit_Framework_TestCase {
	/**
	 * Test transform.
	 *
	 * @dataProvider states_matrix_provider
	 */
	public function test_transform( $state, $expected ) {
		$status = Statuses::transform( $state );

		$this->assertEquals( $expected, $status );
	}

	public function states_matrix_provider() {
		return [
			[ Statuses::PAID, Core_Statuses::SUCCESS ],
			[ Statuses::PARTLY_CAPTURED, Core_Statuses::AUTHORIZED ],
			[ Statuses::CANCELLED, Core_Statuses::CANCELLED ],
			[ Statuses::DENIED_BY_CONSUMER, Core_Statuses::CANCELLED ],
			[ Statuses::DENIED_BY_PROCESSOR, Core_Statuses::FAILURE ],
			[ 'not existing status', null ],
		];
	}
}
