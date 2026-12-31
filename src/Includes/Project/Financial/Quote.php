<?php
/**
 * Project quote domain record.
 *
 * @package ProjectPress\Includes\Project\Financial
 * @since 1.0.0
 */

namespace ProjectPress\Includes\Project\Financial;

use ProjectPress\Includes\Project\Core\ProjectRecord;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class Quote extends ProjectRecord {
	public function get_client_id(): int {
		return absint( $this->get( 'client_id', 0 ) );
	}

	public function get_quote_number(): string {
		return sanitize_text_field( (string) $this->get( 'quote_number', '' ) );
	}

	public function get_status(): string {
		return sanitize_key( (string) $this->get( 'status', 'draft' ) );
	}

	public function get_currency(): string {
		return FinancialCurrency::normalize(
			(string) $this->get( 'currency', '' ),
			FinancialCurrency::for_client( $this->get_client_id() ),
		);
	}

	public function get_total(): int {
		return max( 0, (int) $this->get( 'total', 0 ) );
	}
}
