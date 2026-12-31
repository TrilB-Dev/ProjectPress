<?php
/**
 * Project financial validation.
 *
 * @package ProjectPress
 */
namespace ProjectPress\Includes\Project\Financial;

use ProjectPress\Includes\Project\Core\ProjectClassificationRegistry;
use WP_Error;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class FinancialValidator {
	public function validate_summary( array $input ): array|WP_Error {
		$project_id = absint( $input['project_id'] ?? 0 );
		if ( $project_id <= 0 ) {
			return new WP_Error( 'projectpress_financial_project_required', __( 'A valid project is required.', 'projectpress' ) );
		}
		$currency = FinancialCurrency::system();
		if ( ! preg_match( '/^[A-Z]{3}$/', $currency ) ) {
			return new WP_Error( 'projectpress_financial_currency_invalid', __( 'Currency must be a three-letter ISO code.', 'projectpress' ) );
		}
		return array(
			'project_id' => $project_id,
			'budget_amount' => $this->minor_units( $input['budget_amount'] ?? $input['budget'] ?? 0 ),
			'actual_cost' => $this->minor_units( $input['actual_cost'] ?? $input['cost'] ?? 0 ),
			'billable_amount' => $this->minor_units( $input['billable_amount'] ?? 0 ),
			'invoiced_amount' => $this->minor_units( $input['invoiced_amount'] ?? 0 ),
			'paid_amount' => $this->minor_units( $input['paid_amount'] ?? 0 ),
			'currency' => $currency,
		);
	}

	public function validate_expense( array $input ): array|WP_Error {
		$amount = $this->minor_units( $input['amount'] ?? 0 );
		if ( $amount < 0 ) {
			return new WP_Error( 'projectpress_expense_amount_invalid', __( 'Expense amount cannot be negative.', 'projectpress' ) );
		}
		$status = sanitize_key( (string) ( $input['status'] ?? 'draft' ) );
		$status = $this->classification_status( 'pp_status', 'expense', $status );
		if ( is_wp_error( $status ) ) {
			return $status;
		}
		return array(
			'client_id' => absint( $input['client_id'] ?? 0 ),
			'user_id' => absint( $input['user_id'] ?? get_current_user_id() ),
			'expense_date' => $this->date( $input['expense_date'] ?? '' ),
			'category' => sanitize_key( (string) ( $input['category'] ?? '' ) ),
			'description' => sanitize_textarea_field( (string) ( $input['description'] ?? '' ) ),
			'amount' => $amount,
			'tax_amount' => $this->minor_units( $input['tax_amount'] ?? 0 ),
			'currency' => FinancialCurrency::system(),
			'billable' => ! empty( $input['billable'] ) ? 1 : 0,
			'reimbursable' => ! empty( $input['reimbursable'] ) ? 1 : 0,
			'receipt_attachment_id' => absint( $input['receipt_attachment_id'] ?? 0 ),
			'status' => $status,
			'approved_by' => absint( $input['approved_by'] ?? 0 ),
			'approved_at' => $this->datetime( $input['approved_at'] ?? '' ),
		);
	}

	public function validate_quote( array $input ): array|WP_Error {
		$status = sanitize_key( (string) ( $input['status'] ?? 'draft' ) );
		$status = $this->classification_status( 'pp_status', 'quote', $status );
		if ( is_wp_error( $status ) ) {
			return $status;
		}
		$number = sanitize_text_field( (string) ( $input['quote_number'] ?? '' ) );
		return array(
			'client_id' => absint( $input['client_id'] ?? 0 ),
			'quote_number' => $number,
			'title' => sanitize_text_field( (string) ( $input['title'] ?? '' ) ),
			'currency' => isset( $input['currency'] ) && '' !== (string) $input['currency']
				? FinancialCurrency::normalize( (string) $input['currency'], FinancialCurrency::for_client( absint( $input['client_id'] ?? 0 ) ) )
				: FinancialCurrency::for_client( absint( $input['client_id'] ?? 0 ) ),
			'subtotal' => $this->minor_units( $input['subtotal'] ?? 0 ),
			'tax_amount' => $this->minor_units( $input['tax_amount'] ?? 0 ),
			'discount_amount' => $this->minor_units( $input['discount_amount'] ?? 0 ),
			'total' => $this->minor_units( $input['total'] ?? 0 ),
			'status' => $status,
			'issue_date' => $this->date( $input['issue_date'] ?? '' ),
			'expiry_date' => $this->date( $input['expiry_date'] ?? '' ),
			'notes' => sanitize_textarea_field( (string) ( $input['notes'] ?? '' ) ),
			'terms' => sanitize_textarea_field( (string) ( $input['terms'] ?? '' ) ),
		);
	}

	public function validate_invoice( array $input ): array|WP_Error {
		$status = sanitize_key( (string) ( $input['status'] ?? 'draft' ) );
		$status = $this->classification_status( 'pp_status', 'invoice', $status );
		if ( is_wp_error( $status ) ) {
			return $status;
		}
		$number = sanitize_text_field( (string) ( $input['invoice_number'] ?? '' ) );
		if ( '' === $number ) {
			return new WP_Error( 'projectpress_invoice_number_required', __( 'An invoice number is required.', 'projectpress' ) );
		}
		return array(
			'client_id' => absint( $input['client_id'] ?? 0 ),
			'quote_id' => absint( $input['quote_id'] ?? 0 ),
			'invoice_number' => $number,
			'currency' => isset( $input['currency'] ) && '' !== (string) $input['currency']
				? FinancialCurrency::normalize( (string) $input['currency'], FinancialCurrency::for_client( absint( $input['client_id'] ?? 0 ) ) )
				: FinancialCurrency::for_client( absint( $input['client_id'] ?? 0 ) ),
			'subtotal' => $this->minor_units( $input['subtotal'] ?? 0 ),
			'tax_amount' => $this->minor_units( $input['tax_amount'] ?? 0 ),
			'discount_amount' => $this->minor_units( $input['discount_amount'] ?? 0 ),
			'total' => $this->minor_units( $input['total'] ?? 0 ),
			'balance' => $this->minor_units( $input['balance'] ?? $input['total'] ?? 0 ),
			'status' => $status,
			'issue_date' => $this->date( $input['issue_date'] ?? '' ),
			'due_date' => $this->date( $input['due_date'] ?? '' ),
			'paid_date' => $this->date( $input['paid_date'] ?? '' ),
			'billing_name' => sanitize_text_field( (string) ( $input['billing_name'] ?? '' ) ),
			'billing_email' => $this->email( $input['billing_email'] ?? '' ),
			'billing_address' => sanitize_textarea_field( (string) ( $input['billing_address'] ?? '' ) ),
			'notes' => sanitize_textarea_field( (string) ( $input['notes'] ?? '' ) ),
			'terms' => sanitize_textarea_field( (string) ( $input['terms'] ?? '' ) ),
		);
	}

	private function classification_status( string $taxonomy, string $module, string $status ): string|WP_Error {
		$choices = ProjectClassificationRegistry::choices( $taxonomy, $module );
		if ( ! empty( $choices ) ) {
			return array_key_exists( $status, $choices )
				? $status
				: new WP_Error( 'projectpress_financial_status_invalid', __( 'The financial status is invalid.', 'projectpress' ) );
		}
		return $status;
	}

	private function minor_units( mixed $value ): int {
		$string = str_replace( ',', '.', is_scalar( $value ) ? (string) $value : '0' );
		return (int) round( (float) $string * 100 );
	}

	private function date( mixed $value ): ?string {
		$value = sanitize_text_field( is_scalar( $value ) ? (string) $value : '' );
		if ( '' === $value ) {
			return null;
		}
		$timestamp = strtotime( $value );
		return false === $timestamp ? null : gmdate( 'Y-m-d', $timestamp );
	}

	private function datetime( mixed $value ): ?string {
		$value = sanitize_text_field( is_scalar( $value ) ? (string) $value : '' );
		if ( '' === $value ) {
			return null;
		}
		$timestamp = strtotime( $value );
		return false === $timestamp ? null : gmdate( 'Y-m-d H:i:s', $timestamp );
	}

	private function email( mixed $value ): string {
		$email = trim( is_scalar( $value ) ? (string) $value : '' );
		return function_exists( 'sanitize_email' ) ? sanitize_email( $email ) : (string) filter_var( $email, FILTER_SANITIZE_EMAIL );
	}
}
