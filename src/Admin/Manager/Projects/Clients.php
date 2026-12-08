<?php
/**
 * Clients manager.
 *
 * @package ProjectPress
 * @subpackage Admin/Manager/Projects
 * @since 1.0.0
 */

namespace ProjectPress\Admin\Manager\Projects;

use ProjectPress\Includes\Functions\Helpers\DataTablesHelper;
use ProjectPress\Includes\Functions\Helpers\FormFieldHelper;
use ProjectPress\Includes\Functions\Helpers\RequestHelper;
use ProjectPress\Includes\Plugins\FontAwesome\Includes\Functions\Helpers\FAHelper;
use ProjectPress\Includes\Project\Client\Client;
use ProjectPress\Includes\Project\Client\ClientRepository;
use ProjectPress\Includes\Project\Client\ClientService;
use ProjectPress\Includes\Project\Financial\FinancialRepository;
use WP_Error;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class Clients {
	/**
	 * Clients constructor.
	 *
	 * @param ClientService|null $service
	 *
	 * @since 1.0.0
	 */
	private ClientService $service;
	/**
	 * Client repository.
	 *
	 * @since 1.0.0
	 */
	private ClientRepository $repository;
	/**
	 * Financial repository.
	 *
	 * @since 1.0.0
	 */
	private FinancialRepository $financials;
	/**
	 * Constructor.
	 *
	 * @since 1.0.0
	 */
	public function __construct(
		?ClientService $service = null,
		?ClientRepository $repository = null,
		?FinancialRepository $financials = null
	) {
		/**
		 * Initialize the service
		 * 
		 * @since 1.0.0
		 */
		$this->service = $service ?? new ClientService();
		/**
		 * Initialize the repository
		 * 
		 * @since 1.0.0
		 */
		$this->repository = $repository ?? new ClientRepository();
		/**
		 * Initialize the financial repository
		 * 
		 * @since 1.0.0
		 */
		$this->financials = $financials ?? new FinancialRepository();
	}
	/**
	 * Render the page content.
	 *
	 * @since 1.0.0
	 */
	public function render_page_content(): void {
		$clients = $this->repository->all();
		$rows = array();

		foreach ( $clients as $client ) {
			$rows[] = $this->format_client_datatable_row( array(), $client );
		}
		?>
		<div class="projectpress-project-clients">
			<div class="card border-0 shadow-sm mb-4">
				<div class="card-body p-4">
					<div class="d-flex align-items-center justify-content-between gap-3 mb-3">
						<div>
							<h4 class="mb-1"><?php esc_html_e( 'Clients', 'projectpress' ); ?></h4>
							<p class="text-secondary mb-0"><?php esc_html_e( 'Manage clients, project relationships, quotes, and invoices.', 'projectpress' ); ?></p>
						</div>
						<?php echo FormFieldHelper::button(
							FAHelper::faicon( 'plus' ) . ' ' . __( 'Add New Client', 'projectpress' ),
							array(
								'type' => 'button',
								'class' => 'btn btn-outline-primary',
								'raw' => true,
								'data-bs-toggle' => 'modal',
								'data-bs-target' => '#projectpress-client-create-modal',
							)
						); ?>
					</div>
					<div class="table-responsive">
						<?php echo DataTablesHelper::table(
							'projectpress-clients-table',
							array(
								array(
									'field' => 'checkbox',
									'title' => '',
									'searchable' => false,
									'orderable' => false,
									'className' => 'text-center',
									'defaultContent' => '',
								),
								array(
									'field' => 'name',
									'title' => __( 'Name', 'projectpress' ),
									'defaultContent' => '',
								),
								array(
									'field' => 'organisation',
									'title' => __( 'Organisation', 'projectpress' ),
									'defaultContent' => '',
								),
								array(
									'field' => 'email',
									'title' => __( 'Email', 'projectpress' ),
									'defaultContent' => '',
								),
								array(
									'field' => 'type',
									'title' => __( 'Type', 'projectpress' ),
									'defaultContent' => '',
								),
								array(
									'field' => 'projects',
									'title' => __( 'Projects', 'projectpress' ),
									'defaultContent' => '',
								),
								array(
									'field' => 'actions',
									'title' => __( 'Actions', 'projectpress' ),
									'className' => 'text-end',
									'searchable' => false,
									'orderable' => false,
									'defaultContent' => '',
									'escape' => false,
								),
							),
							$rows,
							array(
								'class' => 'table align-middle mb-0',
								'pageLength' => 25,
								'checkboxSelection' => true,
								'responsive' => true,
							)
						); ?>
					</div>
				</div>
			</div>
		</div>

		<?php
		//$this->render_client_modal();
		$this->render_actions_modal();
		//foreach ( $clients as $client ) {
		//	$this->render_client_profile_modal( $client );
		//}
	}
	/**
	 * Format a client datatable row.
	 *
	 * @param array $row
	 * @param Client $client
	 * @param array $request
	 * @param array $config
	 * @return array
	 * @since 1.0.0
	 */
	public function format_client_datatable_row( array $row, Client $client, array $request = array(), array $config = array() ): array {
		$client_id = $client->get_id();
		$project_count = count( $this->repository->projects_for_client( $client_id ) );
		$modal_id = 'projectpress-client-profile-modal-' . $client_id;

		$row['checkbox'] = FormFieldHelper::checkbox(
			'client_ids[]',
			(string) $client_id,
			'',
			array(
				'id' => 'client-select-' . $client_id,
				'class' => 'projectpress-row-checkbox',
			)
		);
		$row['name'] = '<button type="button" class="btn btn-link p-0 fw-semibold text-decoration-none" data-bs-toggle="modal" data-bs-target="#' . esc_attr( $modal_id ) . '">' . esc_html( $client->get_name() ) . '</button>';
		$row['organisation'] = $client->get_organisation();
		$row['email'] = $client->get_email();
		$row['type'] = ucwords( str_replace( '_', ' ', $client->get_type() ) );
		$row['projects'] = (string) $project_count;
		$row['actions'] =
			'<div class="btn-group" role="group" aria-label="' . esc_attr__( 'Client Actions', 'projectpress' ) . '">' .
			FormFieldHelper::button(
				FAHelper::faicon( 'eye' ),
				array(
					'type' => 'button',
					'class' => 'btn btn-outline-secondary btn-sm',
					'data-bs-toggle' => 'modal',
					'data-bs-target' => '#' . $modal_id,
				)
			) .
			FormFieldHelper::button(
				FAHelper::faicon( 'pen-to-square' ),
				array(
					'type' => 'button',
					'class' => 'btn btn-outline-primary btn-sm',
					'data-bs-toggle' => 'modal',
					'data-bs-target' => '#projectpress-client-edit-modal-' . $client_id,
				)
			) .
			FormFieldHelper::button(
				FAHelper::faicon( 'trash' ),
				array(
					'type' => 'button',
					'class' => 'btn btn-outline-danger btn-sm',
					'data-bs-toggle' => 'modal',
					'data-bs-target' => '#projectpress-actions-modal',
					'data-projectpress-action' => 'delete-client',
					'data-client-id' => (string) $client_id,
					'data-client-title' => $client->get_name(),
					'data-client-nonce' => wp_create_nonce( 'projectpress_delete_client' ),
				)
			) .
			'</div>';
		return $row;
	}
	/**
	 * Handle saving a client.
	 *
	 * @since 1.0.0
	 */
	public function handle_save(): void {
		check_admin_referer( 'projectpress_save_client' );

		if ( ! current_user_can( 'manage_options' ) && ! current_user_can( 'projectpress_clients_manage' ) ) {
			wp_die( esc_html__( 'You do not have permission to manage clients.', 'projectpress' ) );
		}

		$client_id = RequestHelper::integer( $_POST, 'client_id', 0 );
		$input = array(
			'fname' => RequestHelper::text( $_POST, 'fname', '' ),
			'lname' => RequestHelper::text( $_POST, 'lname', '' ),
			'type' => RequestHelper::key( $_POST, 'type', 'individual' ),
			'orgname' => RequestHelper::text( $_POST, 'orgname', '' ),
			'email' => RequestHelper::text( $_POST, 'email', '' ),
			'phone' => RequestHelper::text( $_POST, 'phone', '' ),
			'phone_country_code' => RequestHelper::text( $_POST, 'phone_country_code', '' ),
			'website' => RequestHelper::text( $_POST, 'website', '' ),
			'tax_number' => RequestHelper::text( $_POST, 'tax_number', '' ),
			'account_number' => RequestHelper::text( $_POST, 'account_number', '' ),
			'currency' => RequestHelper::key( $_POST, 'currency', 'GBP' ),
			'address1' => RequestHelper::text( $_POST, 'address1', '' ),
			'address2' => RequestHelper::text( $_POST, 'address2', '' ),
			'town' => RequestHelper::text( $_POST, 'town', '' ),
			'city' => RequestHelper::text( $_POST, 'city', '' ),
			'county' => RequestHelper::text( $_POST, 'county', '' ),
			'postcode' => RequestHelper::text( $_POST, 'postcode', '' ),
			'country' => RequestHelper::text( $_POST, 'country', '' ),
			'status' => RequestHelper::key( $_POST, 'status', 'active' ),
			'notes' => RequestHelper::text( $_POST, 'notes', '' ),
		);

		$result = $client_id > 0
			? $this->service->update( $client_id, $input )
			: $this->service->create( $input );

		$url = admin_url( 'admin.php?page=projectpress&group=project-manager&tab=clients' );
		if ( is_wp_error( $result ) ) {
			$url = add_query_arg( 'projectpress_error', rawurlencode( $result->get_error_message() ), $url );
		} else {
			$url = add_query_arg( 'projectpress_saved', '1', $url );
		}
		wp_safe_redirect( $url );
		exit;
	}
	/**
	 * Handle deleting a client.
	 *
	 * @since 1.0.0
	 */
	public function handle_delete(): void {
		check_admin_referer( 'projectpress_delete_client', '_wpnonce' );

		if ( ! current_user_can( 'manage_options' ) && ! current_user_can( 'projectpress_clients_manage' ) ) {
			wp_die( esc_html__( 'You do not have permission to manage clients.', 'projectpress' ) );
		}

		$client_id = RequestHelper::integer( $_POST, 'client_id', 0 );
		$delete_attached = RequestHelper::boolean( $_POST, 'confirm_delete_client_data', false );
		$result = $this->repository->delete( $client_id );

		if ( $delete_attached ) {
			$result = $this->repository->delete_attached_data( $client_id ) && $result;
		}

		$url = admin_url( 'admin.php?page=projectpress&group=project-manager&tab=clients' );
		$url = $result
			? add_query_arg( 'projectpress_deleted', '1', $url )
			: add_query_arg( 'projectpress_error', rawurlencode( __( 'The client could not be deleted.', 'projectpress' ) ), $url );
		wp_safe_redirect( $url );
		exit;
	}
	/**
	 * Render the actions modal.
	 * 
	 * @return void
	 * @since 1.0.0
	 */
	private function render_actions_modal(): void {
		?>
		<div class="modal fade" id="projectpress-actions-modal" tabindex="-1" aria-hidden="true">
			<div class="modal-dialog modal-dialog-centered">
				<div class="modal-content">
					<div class="modal-header">
						<h5 class="modal-title" data-actions-modal-title><?php esc_html_e( 'Confirm Action', 'projectpress' ); ?></h5>
						<button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="<?php esc_attr_e( 'Close', 'projectpress' ); ?>"></button>
					</div>
					<form id="projectpress-actions-form" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
						<?php wp_nonce_field( 'projectpress_delete_client', '_wpnonce' ); ?>
						<?php echo FormFieldHelper::input( 'action', 'projectpress_delete_client', array( 'type' => 'hidden' ) ); ?>
						<?php echo FormFieldHelper::input( 'client_id', '0', array( 'type' => 'hidden' ) ); ?>
						<div class="modal-body">
							<p data-actions-modal-body><?php esc_html_e( 'Are you sure you want to continue?', 'projectpress' ); ?></p>
							<?php echo FormFieldHelper::switch(
								'confirm_delete_client_data',
								'1',
								__( 'Delete attached data', 'projectpress' ),
								array(
									'id' => 'confirm-delete-client-data',
									'checked' => true,
								)
							); ?>
						</div>
						<div class="modal-footer">
							<?php echo FormFieldHelper::button( __( 'Cancel', 'projectpress' ), array( 'type' => 'button', 'class' => 'btn btn-outline-secondary', 'data-bs-dismiss' => 'modal' ) ); ?>
							<?php echo FormFieldHelper::button( __( 'Delete', 'projectpress' ), array( 'type' => 'submit', 'class' => 'btn btn-danger', 'data-actions-modal-submit' => '' ) ); ?>
						</div>
					</form>
				</div>
			</div>
		</div>
		<?php
	}
}