<?php
/**
 * Project expense domain record.
 *
 * @package ProjectPress\Includes\Project\Financial
 * @since 1.0.0
 */

namespace ProjectPress\Includes\Project\Financial;

use ProjectPress\Includes\Project\Core\ProjectRecord;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class Expense extends ProjectRecord {
	public function get_client_id(): int {
		return absint( $this->get( 'client_id', 0 ) );
	}

	public function get_amount(): int {
		return max( 0, (int) $this->get( 'amount', 0 ) );
	}

	public function get_tax_amount(): int {
		return max( 0, (int) $this->get( 'tax_amount', 0 ) );
	}

	public function get_currency(): string {
		return strtoupper( sanitize_text_field( (string) $this->get( 'currency', 'GBP' ) ) );
	}

	public function get_status(): string {
		return sanitize_key( (string) $this->get( 'status', 'draft' ) );
	}

	public function is_billable(): bool {
		return 1 === (int) $this->get( 'billable', 0 );
	}

	public function is_reimbursable(): bool {
		return 1 === (int) $this->get( 'reimbursable', 0 );
	}
}
