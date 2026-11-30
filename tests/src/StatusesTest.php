<?php

namespace Pronamic\WordPress\Pay\Gateways\PayNL;

use PHPUnit\Framework\TestCase;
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
class StatusesTest extends TestCase {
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
			[ Statuses::PENDING, Core_Statuses::OPEN ],
			[ Statuses::PENDING_DATA, Core_Statuses::OPEN ],
			[ Statuses::PENDING_BANK, Core_Statuses::OPEN ],
			[ Statuses::PENDING_FUNDS, Core_Statuses::OPEN ],
			[ Statuses::PARTIAL_PAYMENT, Core_Statuses::OPEN ],
			[ Statuses::PAID, Core_Statuses::SUCCESS ],
			[ Statuses::AUTHORIZED, Core_Statuses::AUTHORIZED ],
			[ Statuses::PARTLY_CAPTURED, Core_Statuses::AUTHORIZED ],
			[ Statuses::CANCELLED, Core_Statuses::CANCELLED ],
			[ Statuses::DENIED_BY_CONSUMER, Core_Statuses::CANCELLED ],
			[ Statuses::VOIDED, Core_Statuses::CANCELLED ],
			[ Statuses::DENIED_BY_PROCESSOR, Core_Statuses::FAILURE ],
			[ Statuses::FAILURE, Core_Statuses::FAILURE ],
			[ Statuses::EXPIRED, Core_Statuses::EXPIRED ],
			[ Statuses::CHECK_AMOUNT, Core_Statuses::ON_HOLD ],
			[ Statuses::VERIFY, Core_Statuses::ON_HOLD ],
			[ '100', Core_Statuses::SUCCESS ],
			[ '-90', Core_Statuses::CANCELLED ],
			[ null, null ],
			[ 'not existing status', null ],
		];
	}
}
