<?php
/**
 * Project financial service.
 *
 * @package ProjectPress
 */
namespace ProjectPress\Includes\Project\Financial;

use WP_Error;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class FinancialService {
	private FinancialRepository $repository;
	private FinancialValidator $validator;

	public function __construct( ?FinancialRepository $repository = null, ?FinancialValidator $validator = null ) {
		$this->repository = $repository ?? new FinancialRepository();
		$this->validator = $validator ?? new FinancialValidator();
	}

	public function get_for_project( int $project_id ): ?Financial {
		return $this->repository->find_by_project( $project_id );
	}

	public function save_for_project( int $project_id, array $input ) {
		$input['project_id'] = $project_id;
		$data = $this->validator->validate_summary( $input );
		if ( is_wp_error( $data ) ) {
			return $data;
		}
		$financial = new Financial( $data );
		$saved = $this->repository->save( $financial );
		if ( $saved ) {
			do_action( 'projectpress_financial_updated', $saved );
		}
		return $saved ?: new WP_Error( 'projectpress_financial_save_failed', __( 'The project financial summary could not be saved.', 'projectpress' ) );
	}

	public function delete_for_project( int $project_id ): bool {
		return $project_id > 0 && $this->repository->delete_by_project( $project_id );
	}

	public function get_expenses( int $project_id ): array {
		return $this->repository->expenses_for_project( $project_id );
	}

	public function save_expense( int $project_id, array $input ) {
		$data = $this->validator->validate_expense( $input );
		if ( is_wp_error( $data ) ) {
			return $data;
		}
		if ( isset( $input['id'] ) ) {
			$data['id'] = absint( $input['id'] );
		}
		$expense = $this->repository->save_expense( $project_id, $data );
		if ( $expense ) {
			do_action( 'projectpress_expense_saved', $expense );
		}
		return $expense ?: new WP_Error( 'projectpress_expense_save_failed', __( 'The expense could not be saved.', 'projectpress' ) );
	}

	public function delete_expense( Expense $expense ): bool|WP_Error {
		$deleted = $this->repository->delete_expense( $expense );
		if ( $deleted ) {
			do_action( 'projectpress_expense_deleted', $expense );
		}
		return $deleted;
	}

	public function get_quotes( int $project_id ): array {
		return $this->repository->quotes_for_project( $project_id );
	}

	public function save_quote( int $project_id, array $input ) {
		$data = $this->validator->validate_quote( $input );
		if ( is_wp_error( $data ) ) {
			return $data;
		}
		if ( isset( $input['id'] ) ) {
			$data['id'] = absint( $input['id'] );
		}
		$quote = $this->repository->save_quote( $project_id, $data );
		if ( $quote ) {
			do_action( 'projectpress_quote_saved', $quote );
		}
		return $quote ?: new WP_Error( 'projectpress_quote_save_failed', __( 'The quote could not be saved.', 'projectpress' ) );
	}

	public function delete_quote( Quote $quote ): bool {
		$deleted = $this->repository->delete_quote( $quote );
		if ( $deleted ) {
			do_action( 'projectpress_quote_deleted', $quote );
		}
		return $deleted;
	}

	public function get_invoices( int $project_id ): array {
		return $this->repository->invoices_for_project( $project_id );
	}

	public function save_invoice( int $project_id, array $input, array $items = array() ) {
		$data = $this->validator->validate_invoice( $input );
		if ( is_wp_error( $data ) ) {
			return $data;
		}
		if ( isset( $input['id'] ) ) {
			$data['id'] = absint( $input['id'] );
		}
		$invoice = $this->repository->save_invoice( $project_id, $data );
		if ( ! $invoice ) {
			return new WP_Error( 'projectpress_invoice_save_failed', __( 'The invoice could not be saved.', 'projectpress' ) );
		}
		$this->repository->replace_invoice_items( $invoice->get_id(), $items );
		do_action( 'projectpress_invoice_saved', $invoice, $items );
		return $invoice;
	}

	public function delete_invoice( Invoice $invoice ): bool {
		$deleted = $this->repository->delete_invoice( $invoice );
		if ( $deleted ) {
			do_action( 'projectpress_invoice_deleted', $invoice );
		}
		return $deleted;
	}

	public function get_payments( int $invoice_id ): array {
		return $this->repository->payments_for_invoice( $invoice_id );
	}

	public function record_payment( array $input ) {
		$invoice_id = absint( $input['invoice_id'] ?? 0 );
		$amount_major = (float) ( $input['amount'] ?? 0 );
		$amount = (int) round( $amount_major * 100 );
		if ( $invoice_id <= 0 || $amount_major <= 0 || $amount <= 0 ) {
			return new WP_Error( 'projectpress_payment_invalid', __( 'A valid invoice and payment amount are required.', 'projectpress' ) );
		}
		$payment = $this->repository->record_payment( array(
			'invoice_id' => $invoice_id,
			'client_id' => absint( $input['client_id'] ?? 0 ),
			'amount' => $amount,
			'currency' => strtoupper( sanitize_text_field( (string) ( $input['currency'] ?? 'GBP' ) ) ),
			'payment_method' => sanitize_key( (string) ( $input['payment_method'] ?? '' ) ),
			'reference' => sanitize_text_field( (string) ( $input['reference'] ?? '' ) ),
			'payment_date' => sanitize_text_field( (string) ( $input['payment_date'] ?? current_time( 'Y-m-d' ) ) ),
			'status' => sanitize_key( (string) ( $input['status'] ?? 'completed' ) ),
			'notes' => sanitize_textarea_field( (string) ( $input['notes'] ?? '' ) ),
		) );
		if ( $payment ) {
			do_action( 'projectpress_payment_recorded', $payment );
		}
		return $payment ?: new WP_Error( 'projectpress_payment_save_failed', __( 'The payment could not be recorded.', 'projectpress' ) );
	}
}
