<?php
/**
 * Project expense domain record.
 *
 * @package ProjectPress\Includes\Project\Financial
 * @since 1.0.0
 */

namespace ProjectPress\Includes\Project\Financial;

use ProjectPress\Includes\Project\Core\ProjectRecord;

if (!defined("ABSPATH")) {
    exit();
}

final class Expense extends ProjectRecord {
    /**
     * Get the client ID associated with the expense.
     *
     * @return int Client ID.
     * @since 1.0.0
     */
    public function get_client_id(): int {
        return absint($this->get("client_id", 0));
    }

    /**
     * Get the amount of the expense.
     *
     * @return int Amount.
     * @since 1.0.0
     */
    public function get_amount(): int {
        return max(0, (int) $this->get("amount", 0));
    }

    /**
     * Get the tax amount of the expense.
     *
     * @return int Tax amount.
     * @since 1.0.0
     */
    public function get_tax_amount(): int {
        return max(0, (int) $this->get("tax_amount", 0));
    }

    /**
     * Get the currency of the expense.
     *
     * @return string Currency.
     * @since 1.0.0
     */
    public function get_currency(): string {
        return FinancialCurrency::normalize((string) $this->get("currency", ""), FinancialCurrency::system());
    }

    /**
     * Get the status of the expense.
     *
     * @return string Status.
     * @since 1.0.0
     */
    public function get_status(): string {
        return sanitize_key((string) $this->get("status", "draft"));
    }

    /**
     * Check if the expense is billable.
     *
     * @return bool True if billable, false otherwise.
     * @since 1.0.0
     */
    public function is_billable(): bool {
        return 1 === (int) $this->get("billable", 0);
    }

    /**
     * Check if the expense is reimbursable.
     *
     * @return bool True if reimbursable, false otherwise.
     * @since 1.0.0
     */
    public function is_reimbursable(): bool {
        return 1 === (int) $this->get("reimbursable", 0);
    }
}
