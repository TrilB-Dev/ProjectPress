<?php
/**
 * Project financial service.
 *
 * @package ProjectPress
 */
namespace ProjectPress\Includes\Project\Financial;

use ProjectPress\Includes\Project\Core\ProjectClassificationRegistry;
use WP_Error;

if (!defined("ABSPATH")) {
    exit();
}

final class FinancialService {
    /**
     * Financial repository instance.
     *
     * @since 1.0.0
     */
    private FinancialRepository $repository;
    /**
     * Financial validator instance.
     *
     * @since 1.0.0
     */
    private FinancialValidator $validator;
    /**
     * Constructor.
     *
     * @since 1.0.0
     */
    public function __construct(?FinancialRepository $repository = null, ?FinancialValidator $validator = null) {
        $this->repository = $repository ?? new FinancialRepository();
        $this->validator = $validator ?? new FinancialValidator();
    }
    /**
     * Get the financial summary for a project.
     *
     * @param int $project_id Project ID.
     * @return Financial|null Financial summary or null if not found.
     * @since 1.0.0
     */
    public function get_for_project(int $project_id): ?Financial {
        return $this->repository->find_by_project($project_id);
    }
    /**
     * Save the financial summary for a project.
     *
     * @param int   $project_id Project ID.
     * @param array $input Financial summary data.
     * @return Financial|WP_Error Saved financial summary or WP_Error on failure.
     * @since 1.0.0
     */
    public function save_for_project(int $project_id, array $input) {
        $input["project_id"] = $project_id;
        $input["currency"] = FinancialCurrency::system();
        $data = $this->validator->validate_summary($input);
        if (is_wp_error($data)) {
            return $data;
        }
        $financial = new Financial($data);
        $saved = $this->repository->save($financial);
        if ($saved) {
            do_action("projectpress_financial_updated", $saved);
        }
        return $saved ?:
            new WP_Error(
                "projectpress_financial_save_failed",
                __("The project financial summary could not be saved.", "projectpress"),
            );
    }

    public function delete_for_project(int $project_id): bool {
        return $project_id > 0 && $this->repository->delete_by_project($project_id);
    }

    public function get_expenses(int $project_id): array {
        return $this->repository->expenses_for_project($project_id);
    }

    public function save_expense(int $project_id, array $input) {
        $input["currency"] = FinancialCurrency::system();
        $data = $this->validator->validate_expense($input);
        if (is_wp_error($data)) {
            return $data;
        }
        if (isset($input["id"])) {
            $data["id"] = absint($input["id"]);
        }
        $expense = $this->repository->save_expense($project_id, $data);
        if ($expense) {
            do_action("projectpress_expense_saved", $expense);
        }
        return $expense ?:
            new WP_Error("projectpress_expense_save_failed", __("The expense could not be saved.", "projectpress"));
    }

    /**
     * Delete an expense.
     *
     * @param Expense $expense Expense to delete.
     * @return bool|WP_Error True on success, WP_Error on failure.
     * @since 1.0.0
     */
    public function delete_expense(Expense $expense): bool|WP_Error {
        $deleted = $this->repository->delete_expense($expense);
        if ($deleted) {
            do_action("projectpress_expense_deleted", $expense);
        }
        return $deleted;
    }

    public function get_quotes(int $project_id): array {
        return $this->repository->quotes_for_project($project_id);
    }

    public function save_quote(int $project_id, array $input) {
        $client_id = absint($input["client_id"] ?? 0);
        $input["currency"] = isset($input["currency"]) && "" !== (string) $input["currency"]
            ? FinancialCurrency::normalize((string) $input["currency"], FinancialCurrency::for_client($client_id))
            : FinancialCurrency::for_client($client_id);
        $data = $this->validator->validate_quote($input);
        if (is_wp_error($data)) {
            return $data;
        }
        if (isset($input["id"])) {
            $data["id"] = absint($input["id"]);
        }
        $quote = $this->repository->save_quote($project_id, $data);
        if ($quote) {
            do_action("projectpress_quote_saved", $quote);
        }
        return $quote ?:
            new WP_Error("projectpress_quote_save_failed", __("The quote could not be saved.", "projectpress"));
    }

    public function delete_quote(Quote $quote): bool {
        $deleted = $this->repository->delete_quote($quote);
        if ($deleted) {
            do_action("projectpress_quote_deleted", $quote);
        }
        return $deleted;
    }

    public function get_invoices(int $project_id): array {
        return $this->repository->invoices_for_project($project_id);
    }

    public function save_invoice(int $project_id, array $input, array $items = []) {
        $client_id = absint($input["client_id"] ?? 0);
        $input["currency"] = isset($input["currency"]) && "" !== (string) $input["currency"]
            ? FinancialCurrency::normalize((string) $input["currency"], FinancialCurrency::for_client($client_id))
            : FinancialCurrency::for_client($client_id);
        $data = $this->validator->validate_invoice($input);
        if (is_wp_error($data)) {
            return $data;
        }
        if (isset($input["id"])) {
            $data["id"] = absint($input["id"]);
        }
        $invoice = $this->repository->save_invoice($project_id, $data);
        if (!$invoice) {
            return new WP_Error(
                "projectpress_invoice_save_failed",
                __("The invoice could not be saved.", "projectpress"),
            );
        }
        $this->repository->replace_invoice_items($invoice->get_id(), $items);
        do_action("projectpress_invoice_saved", $invoice, $items);
        return $invoice;
    }

    /**
     * Delete an invoice.
     *
     * @param Invoice $invoice Invoice to delete.
     * @return bool True on success, false on failure.
     * @since 1.0.0
     */
    public function delete_invoice(Invoice $invoice): bool {
        $deleted = $this->repository->delete_invoice($invoice);
        if ($deleted) {
            do_action("projectpress_invoice_deleted", $invoice);
        }
        return $deleted;
    }
    /**
     * Get all payments for an invoice.
     *
     * @param int $invoice_id Invoice ID.
     * @return Payment[] Array of payments.
     * @since 1.0.0
     */
    public function get_payments(int $invoice_id): array {
        return $this->repository->payments_for_invoice($invoice_id);
    }

    /**
     * Record a payment for an invoice.
     *
     * @param array $input Payment data.
     * @return Payment|WP_Error Recorded payment or WP_Error on failure.
     * @since 1.0.0
     */
    public function record_payment(array $input) {
        $invoice_id = absint($input["invoice_id"] ?? 0);
        $invoice_currency = FinancialCurrency::invoice($invoice_id);
        $amount_major = (float) ($input["amount"] ?? 0);
        $amount = (int) round($amount_major * 100);
        if ($invoice_id <= 0 || $amount_major <= 0 || $amount <= 0) {
            return new WP_Error(
                "projectpress_payment_invalid",
                __("A valid invoice and payment amount are required.", "projectpress"),
            );
        }
        $status = sanitize_key((string) ($input["status"] ?? "completed"));
        $status_choices = ProjectClassificationRegistry::choices("pp_status", "payment");
        if (!empty($status_choices) && !array_key_exists($status, $status_choices)) {
            return new WP_Error(
                "projectpress_payment_status_invalid",
                __("The payment status is invalid.", "projectpress"),
            );
        }
        $payment = $this->repository->record_payment([
            "invoice_id" => $invoice_id,
            "client_id" => absint($input["client_id"] ?? 0),
            "amount" => $amount,
            "currency" => isset($input["currency"]) && "" !== (string) $input["currency"]
                ? FinancialCurrency::normalize((string) $input["currency"], $invoice_currency)
                : $invoice_currency,
            "payment_method" => sanitize_key((string) ($input["payment_method"] ?? "")),
            "reference" => sanitize_text_field((string) ($input["reference"] ?? "")),
            "payment_date" => sanitize_text_field((string) ($input["payment_date"] ?? current_time("Y-m-d"))),
            "status" => $status,
            "notes" => sanitize_textarea_field((string) ($input["notes"] ?? "")),
        ]);
        if ($payment) {
            do_action("projectpress_payment_recorded", $payment);
        }
        return $payment ?:
            new WP_Error("projectpress_payment_save_failed", __("The payment could not be recorded.", "projectpress"));
    }
}
