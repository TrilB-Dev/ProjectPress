<?php
/**
 * Project financial value object.
 *
 * Monetary values are stored as integer minor units (for example, pence).
 *
 * @package ProjectPress
 */
namespace ProjectPress\Includes\Project\Financial;

use ProjectPress\Includes\Project\Core\ProjectRecord;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Represents the financial summary for a project.
 *
 * Monetary values are normalised to integer minor units.
 */
final class Financial extends ProjectRecord {
	public function __construct( array|int $data = 0, int $budget = 0, int $cost = 0, string $currency = 'GBP' ) {
		if ( is_int( $data ) ) {
			$data = array(
				'project_id' => $data,
				'budget_amount' => max( 0, $budget ),
				'actual_cost' => max( 0, $cost ),
				'currency' => strtoupper( trim( $currency ) ),
			);
		}
		parent::__construct( $data );
	}
	public function get_budget(): int {
		return max( 0, (int) $this->get( 'budget_amount', $this->get( 'budget', 0 ) ) );
	}

	public function get_cost(): int {
		return max( 0, (int) $this->get( 'actual_cost', $this->get( 'cost', 0 ) ) );
	}

	public function get_currency(): string {
		return strtoupper( (string) $this->get( 'currency', 'GBP' ) );
	}

	public function get_remaining_budget(): int {
		return $this->get_budget() - $this->get_cost();
	}

	public function get_invoiced_amount(): int {
		return max( 0, (int) $this->get( 'invoiced_amount', 0 ) );
	}

	public function get_paid_amount(): int {
		return max( 0, (int) $this->get( 'paid_amount', 0 ) );
	}

	public function get_billable_amount(): int {
		return max( 0, (int) $this->get( 'billable_amount', 0 ) );
	}

	public function to_array(): array {
		$data = parent::to_array();
		$data['remaining_budget'] = $this->get_remaining_budget();
		return $data;
	}
}
