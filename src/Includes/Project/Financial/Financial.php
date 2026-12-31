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

if (!defined("ABSPATH")) {
    exit();
}

/**
 * Represents the financial summary for a project.
 *
 * Monetary values are normalised to integer minor units.
 */
final class Financial extends ProjectRecord {
    /**
     * Constructor.
     *
     * @param array|int $data Project ID or data array.
     * @param int       $budget Budget amount in minor units.
     * @param int       $cost Actual cost in minor units.
     * @param string    $currency Currency code.
     */
    public function __construct(array|int $data = 0, int $budget = 0, int $cost = 0, string $currency = "") {
        if (is_int($data)) {
            $data = [
                "project_id" => $data,
                "budget_amount" => max(0, $budget),
                "actual_cost" => max(0, $cost),
                "currency" => "" !== $currency
                    ? FinancialCurrency::normalize($currency, FinancialCurrency::system())
                    : FinancialCurrency::system(),
            ];
        }
        parent::__construct($data);
    }
    /**
     * Get the budget amount.
     *
     * @return int Budget amount in minor units.
     * @since 1.0.0
     */
    public function get_budget(): int {
        return max(0, (int) $this->get("budget_amount", $this->get("budget", 0)));
    }

    /**
     * Get the actual cost.
     *
     * @return int Actual cost in minor units.
     * @since 1.0.0
     */
    public function get_cost(): int {
        return max(0, (int) $this->get("actual_cost", $this->get("cost", 0)));
    }

    /**
     * Get the currency code.
     *
     * @return string Currency code.
     * @since 1.0.0
     */
    public function get_currency(): string {
        return FinancialCurrency::normalize((string) $this->get("currency", ""), FinancialCurrency::system());
    }

    /**
     * Get the remaining budget.
     *
     * @return int Remaining budget in minor units.
     * @since 1.0.0
     */
    public function get_remaining_budget(): int {
        return $this->get_budget() - $this->get_cost();
    }

    /**
     * Get the invoiced amount.
     *
     * @return int Invoiced amount in minor units.
     * @since 1.0.0
     */
    public function get_invoiced_amount(): int {
        return max(0, (int) $this->get("invoiced_amount", 0));
    }

    /**
     * Get the paid amount.
     *
     * @return int Paid amount in minor units.
     * @since 1.0.0
     */
    public function get_paid_amount(): int {
        return max(0, (int) $this->get("paid_amount", 0));
    }

    /**
     * Get the billable amount.
     *
     * @return int Billable amount in minor units.
     * @since 1.0.0
     */
    public function get_billable_amount(): int {
        return max(0, (int) $this->get("billable_amount", 0));
    }

    /**
     * Convert the financial record to an array.
     *
     * @return array Array representation of the financial record.
     * @since 1.0.0
     */
    public function to_array(): array {
        $data = parent::to_array();
        $data["remaining_budget"] = $this->get_remaining_budget();
        return $data;
    }
}
