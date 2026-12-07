<?php
/**
 * Financial persistence contract.
 *
 * @package ProjectPress
 */
namespace ProjectPress\Includes\Project\Financial;

use ProjectPress\Includes\Functions\Helpers\DBHelper;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Persists project financial summaries and financial records.
 */
final class FinancialRepository {
	public function find_by_project( int $project_id ): ?Financial {
		$row = DBHelper::get_row( 'project_financial', array( 'project_id' => absint( $project_id ) ) );
		return is_array( $row ) ? new Financial( $row ) : null;
	}

	public function save( Financial $financial ): ?Financial {
		$data = $financial->to_array();
		unset( $data['id'], $data['remaining_budget'] );
		$data['project_id'] = absint( $financial->get_project_id() );
		$data['budget_amount'] = $financial->get_budget();
		$data['actual_cost'] = $financial->get_cost();
		$data['currency'] = $financial->get_currency();
		$data['billable_amount'] = $financial->get_billable_amount();
		$data['invoiced_amount'] = $financial->get_invoiced_amount();
		$data['paid_amount'] = $financial->get_paid_amount();
		$data['updated_by'] = get_current_user_id();
		$data['updated_at'] = current_time( 'mysql', true );

		$existing = DBHelper::get_row( 'project_financial', array( 'project_id' => $financial->get_project_id() ) );
		if ( is_array( $existing ) ) {
			$updated = DBHelper::update(
				'project_financial',
				$data,
				array( 'id' => (int) $existing['id'] )
			);
		} else {
			$data['created_by'] = get_current_user_id();
			$data['created_at'] = current_time( 'mysql', true );
			$updated = false !== DBHelper::insert( 'project_financial', $data );
		}
		return $updated ? $this->find_by_project( $financial->get_project_id() ) : null;
	}

	public function delete_by_project( int $project_id ): bool {
		return DBHelper::delete( 'project_financial', array( 'project_id' => absint( $project_id ) ) );
	}

	public function find_expense( int $id ): ?Expense {
		$row = DBHelper::get_by_id( 'expenses', absint( $id ) );
		return is_array( $row ) ? new Expense( $row ) : null;
	}

	public function expenses_for_project( int $project_id ): array {
		return array_map(
			static fn( array $row ): Expense => new Expense( $row ),
			DBHelper::get_all( 'expenses', array( 'project_id' => absint( $project_id ) ), '*', 'expense_date DESC,created_at DESC' )
		);
	}

	public function save_expense( int $project_id, array $data ) {
		$id = absint( $data['id'] ?? 0 );
		unset( $data['id'] );
		$now = current_time( 'mysql', true );
		$data['project_id'] = absint( $project_id );
		$data['updated_by'] = get_current_user_id();
		$data['updated_at'] = $now;
		if ( $id > 0 ) {
			$updated = DBHelper::update(
				'expenses',
				$data,
				array( 'id' => $id, 'project_id' => absint( $project_id ) )
			);
			return $updated ? $this->find_expense( $id ) : null;
		}
		$data['created_by'] = get_current_user_id();
		$data['created_at'] = $now;
		$inserted = DBHelper::insert( 'expenses', $data );
		return false === $inserted ? null : $this->find_expense( (int) $inserted );
	}

	public function delete_expense( Expense $expense ): bool {
		return DBHelper::delete(
			'expenses',
			array( 'id' => $expense->get_id(), 'project_id' => $expense->get_project_id() )
		);
	}

	public function find_quote( int $id ): ?Quote {
		$row = DBHelper::get_by_id( 'quotes', absint( $id ) );
		return is_array( $row ) ? new Quote( $row ) : null;
	}

	public function quotes_for_project( int $project_id ): array {
		return array_map(
			static fn( array $row ): Quote => new Quote( $row ),
			DBHelper::get_all( 'quotes', array( 'project_id' => absint( $project_id ) ), '*', 'created_at DESC' )
		);
	}

	public function save_quote( int $project_id, array $data ) {
		$id = absint( $data['id'] ?? 0 );
		unset( $data['id'] );
		$now = current_time( 'mysql', true );
		$data['project_id'] = absint( $project_id );
		$data['updated_by'] = get_current_user_id();
		$data['updated_at'] = $now;
		if ( $id > 0 ) {
			$updated = DBHelper::update( 'quotes', $data, array( 'id' => $id, 'project_id' => absint( $project_id ) ) );
			return $updated ? $this->find_quote( $id ) : null;
		}
		$data['created_by'] = get_current_user_id();
		$data['created_at'] = $now;
		$inserted = DBHelper::insert( 'quotes', $data );
		return false === $inserted ? null : $this->find_quote( (int) $inserted );
	}

	public function delete_quote( Quote $quote ): bool {
		return DBHelper::delete( 'quotes', array( 'id' => $quote->get_id(), 'project_id' => $quote->get_project_id() ) );
	}

	public function find_invoice( int $id ): ?Invoice {
		$row = DBHelper::get_by_id( 'invoices', absint( $id ) );
		return is_array( $row ) ? new Invoice( $row ) : null;
	}

	public function invoices_for_project( int $project_id ): array {
		return array_map(
			static fn( array $row ): Invoice => new Invoice( $row ),
			DBHelper::get_all( 'invoices', array( 'project_id' => absint( $project_id ) ), '*', 'issue_date DESC,created_at DESC' )
		);
	}

	public function save_invoice( int $project_id, array $data ) {
		$id = absint( $data['id'] ?? 0 );
		unset( $data['id'] );
		$now = current_time( 'mysql', true );
		$data['project_id'] = absint( $project_id );
		$data['updated_by'] = get_current_user_id();
		$data['updated_at'] = $now;
		if ( $id > 0 ) {
			$updated = DBHelper::update( 'invoices', $data, array( 'id' => $id, 'project_id' => absint( $project_id ) ) );
			return $updated ? $this->find_invoice( $id ) : null;
		}
		$data['created_by'] = get_current_user_id();
		$data['created_at'] = $now;
		$inserted = DBHelper::insert( 'invoices', $data );
		return false === $inserted ? null : $this->find_invoice( (int) $inserted );
	}

	public function delete_invoice( Invoice $invoice ): bool {
		DBHelper::delete( 'invoice_items', array( 'invoice_id' => $invoice->get_id() ) );
		DBHelper::delete( 'payments', array( 'invoice_id' => $invoice->get_id() ) );
		return DBHelper::delete( 'invoices', array( 'id' => $invoice->get_id(), 'project_id' => $invoice->get_project_id() ) );
	}

	public function invoice_items( int $invoice_id ): array {
		return DBHelper::get_all( 'invoice_items', array( 'invoice_id' => absint( $invoice_id ) ), '*', 'sort_order ASC,id ASC' );
	}

	public function replace_invoice_items( int $invoice_id, array $items ): bool {
		DBHelper::delete( 'invoice_items', array( 'invoice_id' => absint( $invoice_id ) ) );
		$success = true;
		foreach ( array_values( $items ) as $index => $item ) {
			$inserted = DBHelper::insert(
				'invoice_items',
				array_merge(
					$item,
					array(
						'invoice_id' => absint( $invoice_id ),
						'sort_order' => absint( $item['sort_order'] ?? $index ),
						'created_at' => current_time( 'mysql', true ),
						'updated_at' => current_time( 'mysql', true ),
					)
				)
			);
			if ( false === $inserted ) {
				$success = false;
			}
		}
		return $success;
	}

	public function payments_for_invoice( int $invoice_id ): array {
		return DBHelper::get_all( 'payments', array( 'invoice_id' => absint( $invoice_id ) ), '*', 'payment_date DESC,created_at DESC' );
	}

	public function record_payment( array $data ) {
		$data['created_by'] = get_current_user_id();
		$data['created_at'] = current_time( 'mysql', true );
		$data['updated_at'] = current_time( 'mysql', true );
		$id = DBHelper::insert( 'payments', $data );
		return false === $id ? null : DBHelper::get_by_id( 'payments', (int) $id );
	}
}
