<?php
/**
 * Project financial validation.
 *
 * @package ProjectPress
 */
namespace ProjectPress\Includes\Project\Financial;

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
		$currency = strtoupper( sanitize_text_field( (string) ( $input['currency'] ?? 'GBP' ) ) );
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
		if ( ! in_array( $status, array( 'draft', 'pending', 'approved', 'rejected', 'paid', 'cancelled' ), true ) ) {
			$status = 'draft';
		}
		return array(
			'client_id' => absint( $input['client_id'] ?? 0 ),
			'user_id' => absint( $input['user_id'] ?? get_current_user_id() ),
			'expense_date' => $this->date( $input['expense_date'] ?? '' ),
			'category' => sanitize_key( (string) ( $input['category'] ?? '' ) ),
			'description' => sanitize_textarea_field( (string) ( $input['description'] ?? '' ) ),
			'amount' => $amount,
			'tax_amount' => $this->minor_units( $input['tax_amount'] ?? 0 ),
			'currency' => strtoupper( sanitize_text_field( (string) ( $input['currency'] ?? 'GBP' ) ) ),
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
		if ( ! in_array( $status, array( 'draft', 'sent', 'accepted', 'declined', 'expired', 'cancelled', 'converted' ), true ) ) {
			$status = 'draft';
		}
		$number = sanitize_text_field( (string) ( $input['quote_number'] ?? '' ) );
		return array(
			'client_id' => absint( $input['client_id'] ?? 0 ),
			'quote_number' => $number,
			'title' => sanitize_text_field( (string) ( $input['title'] ?? '' ) ),
			'currency' => strtoupper( sanitize_text_field( (string) ( $input['currency'] ?? 'GBP' ) ) ),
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
		if ( ! in_array( $status, array( 'draft', 'sent', 'part_paid', 'paid', 'overdue', 'void', 'cancelled' ), true ) ) {
			$status = 'draft';
		}
		$number = sanitize_text_field( (string) ( $input['invoice_number'] ?? '' ) );
		if ( '' === $number ) {
			return new WP_Error( 'projectpress_invoice_number_required', __( 'An invoice number is required.', 'projectpress' ) );
		}
		return array(
			'client_id' => absint( $input['client_id'] ?? 0 ),
			'quote_id' => absint( $input['quote_id'] ?? 0 ),
			'invoice_number' => $number,
			'currency' => strtoupper( sanitize_text_field( (string) ( $input['currency'] ?? 'GBP' ) ) ),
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
