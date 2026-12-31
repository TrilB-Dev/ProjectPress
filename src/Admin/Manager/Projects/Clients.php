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
use ProjectPress\Includes\Settings\Settings;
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
		$this->render_client_form_modal();
		$this->render_actions_modal();
		foreach ( $clients as $client ) {
			$this->render_client_profile_modal( $client );
		}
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
			'currency' => RequestHelper::key(
				$_POST,
				'currency',
				strtoupper((string) (Settings::get_group("finance", [])["default_currency"] ?? "GBP")),
			),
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
	 * Render the client profile modal.
	 *
	 * @param Client $client
	 *
	 * @since 1.0.0
	 */
	private function render_client_profile_modal( Client $client ): void {
		$profile_id = 'projectpress-client-profile-modal-' . $client->get_id();
		$edit_id = 'projectpress-client-edit-modal-' . $client->get_id();
		$project_rows = array();
		foreach ( $this->repository->projects_for_client( $client->get_id() ) as $project_row ) {
			$project_rows[] = array(
				'checkbox' => '',
				'project' => '<a href="' . esc_url( admin_url( 'admin.php?page=projectpress&group=project-manager&tab=overview&project_id=' . absint( $project_row['id'] ) ) ) . '">' . esc_html( $project_row['project_name'] ) . '</a>',
				'key' => (string) ( $project_row['project_key'] ?? '' ),
				'status' => ucwords( str_replace( '_', ' ', (string) ( $project_row['status'] ?? '' ) ) ),
				'start_date' => (string) ( $project_row['start_date'] ?? '' ),
				'target_date' => (string) ( $project_row['target_end_date'] ?? '' ),
				'actions' => '',
			);
		}

		$billing_rows = array();
		$finance_settings = Settings::get_group("finance", array());
		$system_currency = strtoupper((string) ($finance_settings["default_currency"] ?? "GBP"));
		foreach ( $this->repository->billing_for_client( $client->get_id() ) as $billing_row ) {
			$amount = absint( $billing_row['amount'] ?? 0 ) / 100;
			$billing_rows[] = array(
				'checkbox' => '',
				'record_number' => (string) ( $billing_row['record_number'] ?? '' ),
				'record_type' => ucwords( (string) ( $billing_row['record_type'] ?? '' ) ),
				'amount' => number_format_i18n( $amount, 2 ),
				'currency' => strtoupper((string) ($billing_row['currency'] ?? $system_currency)),
				'status' => ucwords( str_replace( '_', ' ', (string) ( $billing_row['status'] ?? '' ) ) ),
				'record_date' => (string) ( $billing_row['record_date'] ?? '' ),
				'actions' => '',
			);
		}
		?>
		<div
			class="modal fade"
			id="<?php echo esc_attr( $profile_id ); ?>"
			tabindex="-1"
			aria-labelledby="<?php echo esc_attr( $profile_id . '-title' ); ?>"
			aria-hidden="true"
		>
			<div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable">
				<div class="modal-content">
					<div class="modal-header">
						<h5 class="modal-title" id="<?php echo esc_attr( $profile_id . '-title' ); ?>">
							<?php echo esc_html__( 'Client:', 'projectpress' ) . ' ' . esc_html( $client->get_name() ); ?>
						</h5>
						<button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="<?php esc_attr_e( 'Close', 'projectpress' ); ?>"></button>
					</div>
					<div class="modal-body">
						<div class="accordion" id="<?php echo esc_attr( $profile_id . '-accordion' ); ?>">
							<div class="accordion-item">
								<h2 class="accordion-header">
									<button class="accordion-button" type="button" data-bs-toggle="collapse" data-bs-target="#<?php echo esc_attr( $profile_id . '-details' ); ?>" aria-expanded="true">
										<?php esc_html_e( 'Details', 'projectpress' ); ?>
									</button>
								</h2>
								<div id="<?php echo esc_attr( $profile_id . '-details' ); ?>" class="accordion-collapse collapse show">
									<div class="accordion-body p-0">
										<table class="table align-middle mb-0">
											<tbody>
												<tr><th scope="row"><?php esc_html_e( 'Name', 'projectpress' ); ?></th><td><?php echo esc_html( $client->get_name() ); ?></td></tr>
												<tr><th scope="row"><?php esc_html_e( 'Organisation', 'projectpress' ); ?></th><td><?php echo esc_html( $client->get_organisation() ); ?></td></tr>
												<tr><th scope="row"><?php esc_html_e( 'Email', 'projectpress' ); ?></th><td><?php echo esc_html( $client->get_email() ); ?></td></tr>
												<tr><th scope="row"><?php esc_html_e( 'Phone', 'projectpress' ); ?></th><td><?php echo esc_html( $client->get_phone() ); ?></td></tr>
												<tr><th scope="row"><?php esc_html_e( 'Website', 'projectpress' ); ?></th><td><?php echo esc_html( $client->get_website() ); ?></td></tr>
												<tr><th scope="row"><?php esc_html_e( 'Account Number', 'projectpress' ); ?></th><td><?php echo esc_html( $client->get_account_number() ); ?></td></tr>
												<tr><th scope="row"><?php esc_html_e( 'Tax Number', 'projectpress' ); ?></th><td><?php echo esc_html( $client->get_tax_number() ); ?></td></tr>
												<tr><th scope="row"><?php esc_html_e( 'Currency', 'projectpress' ); ?></th><td><?php echo esc_html( $client->get_currency() ); ?></td></tr>
												<tr><th scope="row"><?php esc_html_e( 'Address', 'projectpress' ); ?></th><td><?php echo esc_html( $client->get_full_address() ); ?></td></tr>
												<tr><th scope="row"><?php esc_html_e( 'Status', 'projectpress' ); ?></th><td><?php echo esc_html( ucwords( str_replace( '_', ' ', $client->get_status() ) ) ); ?></td></tr>
											</tbody>
										</table>
									</div>
								</div>
							</div>
							<div class="accordion-item">
								<h2 class="accordion-header">
									<button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#<?php echo esc_attr( $profile_id . '-projects' ); ?>" aria-expanded="false">
										<?php esc_html_e( 'Projects', 'projectpress' ); ?>
									</button>
								</h2>
								<div id="<?php echo esc_attr( $profile_id . '-projects' ); ?>" class="accordion-collapse collapse">
									<div class="accordion-body p-0">
										<?php echo DataTablesHelper::table(
											'projectpress-client-' . $client->get_id() . '-projects',
											array(
												array( 'field' => 'checkbox', 'title' => '', 'searchable' => false, 'orderable' => false, 'defaultContent' => '' ),
												array( 'field' => 'project', 'title' => __( 'Project', 'projectpress' ), 'escape' => false, 'defaultContent' => '' ),
												array( 'field' => 'key', 'title' => __( 'Key', 'projectpress' ), 'defaultContent' => '' ),
												array( 'field' => 'status', 'title' => __( 'Status', 'projectpress' ), 'defaultContent' => '' ),
												array( 'field' => 'start_date', 'title' => __( 'Start Date', 'projectpress' ), 'defaultContent' => '' ),
												array( 'field' => 'target_date', 'title' => __( 'Target Date', 'projectpress' ), 'defaultContent' => '' ),
												array( 'field' => 'actions', 'title' => __( 'Actions', 'projectpress' ), 'searchable' => false, 'orderable' => false, 'defaultContent' => '' ),
											),
											$project_rows,
											array(
												'class' => 'table align-middle mb-0',
												'pageLength' => 10,
												'responsive' => true,
												'attributes' => array(
													'data-projectpress-datatable-lazy' => 'true',
												),
											)
										); ?>
									</div>
								</div>
							</div>
							<div class="accordion-item">
								<h2 class="accordion-header">
									<button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#<?php echo esc_attr( $profile_id . '-billing' ); ?>" aria-expanded="false">
										<?php esc_html_e( 'Quotes & Invoices', 'projectpress' ); ?>
									</button>
								</h2>
								<div id="<?php echo esc_attr( $profile_id . '-billing' ); ?>" class="accordion-collapse collapse">
									<div class="accordion-body p-0">
										<?php echo DataTablesHelper::table(
											'projectpress-client-' . $client->get_id() . '-billing',
											array(
												array( 'field' => 'checkbox', 'title' => '', 'searchable' => false, 'orderable' => false, 'defaultContent' => '' ),
												array( 'field' => 'record_number', 'title' => __( 'Number', 'projectpress' ), 'defaultContent' => '' ),
												array( 'field' => 'record_type', 'title' => __( 'Type', 'projectpress' ), 'defaultContent' => '' ),
												array( 'field' => 'amount', 'title' => __( 'Amount', 'projectpress' ), 'defaultContent' => '' ),
												array( 'field' => 'currency', 'title' => __( 'Currency', 'projectpress' ), 'defaultContent' => '' ),
												array( 'field' => 'status', 'title' => __( 'Status', 'projectpress' ), 'defaultContent' => '' ),
												array( 'field' => 'record_date', 'title' => __( 'Date', 'projectpress' ), 'defaultContent' => '' ),
												array( 'field' => 'actions', 'title' => __( 'Actions', 'projectpress' ), 'searchable' => false, 'orderable' => false, 'defaultContent' => '' ),
											),
											$billing_rows,
											array(
												'class' => 'table align-middle mb-0',
												'pageLength' => 10,
												'responsive' => true,
											)
										); ?>
									</div>
								</div>
							</div>
						</div>
					</div>
					<div class="modal-footer">
						<?php echo FormFieldHelper::button(
							FAHelper::faicon( 'pen-to-square' ) . ' ' . __( 'Edit', 'projectpress' ),
							array(
								'type' => 'button',
								'class' => 'btn btn-outline-primary',
								'raw' => true,
								'data-bs-toggle' => 'modal',
								'data-bs-target' => '#' . $edit_id,
							)
						); ?>
					</div>
				</div>
			</div>
		</div>
		<?php
		$this->render_client_form_modal( $client );
	}
	/**
	 * Render the client form modal.
	 *
	 * @param Client|null $client
	 *
	 * @since 1.0.0
	 */
	private function render_client_form_modal( ?Client $client = null ): void {
		$client_id = $client ? $client->get_id() : 0;
		$general_settings = Settings::get_group( Settings::GENERAL, array() );
		$finance_settings = Settings::get_group("finance", array());
		$system_currency = strtoupper((string) ($finance_settings["default_currency"] ?? "GBP"));
		$client_currency = $client ? $client->get_currency() : $system_currency;
		$manual_account_numbers = in_array( $general_settings['client_account_number_manual'] ?? false, array( true, 1, '1' ), true );
		$modal_id = $client
			? 'projectpress-client-edit-modal-' . $client_id
			: 'projectpress-client-create-modal';
		$title_id = $modal_id . '-title';
		?>
		<div
			class="modal fade"
			id="<?php echo esc_attr( $modal_id ); ?>"
			tabindex="-1"
			aria-labelledby="<?php echo esc_attr( $title_id ); ?>"
			aria-hidden="true"
		>
			<div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable">
				<div class="modal-content">
					<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
						<div class="modal-header">
							<h5 class="modal-title" id="<?php echo esc_attr( $title_id ); ?>">
								<?php echo $client
									? esc_html__( 'Edit Client', 'projectpress' )
									: esc_html__( 'Add New Client', 'projectpress' ); ?>
							</h5>
							<button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="<?php esc_attr_e( 'Close', 'projectpress' ); ?>"></button>
						</div>
						<div class="modal-body">
							<?php echo FormFieldHelper::input(
								'action',
								'projectpress_save_client',
								array( 'type' => 'hidden' )
							); ?>
							<?php echo FormFieldHelper::input(
								'client_id',
								(string) $client_id,
								array( 'type' => 'hidden' )
							); ?>
							<?php wp_nonce_field( 'projectpress_save_client' ); ?>
							<div class="accordion" id="projectpress-client-accordion">
								<div class="accordion-item">
									<h2 class="accordion-header" id="projectpress-client-accordion-heading">
										<button class="accordion-button" type="button" data-bs-toggle="collapse" data-bs-target="#projectpress-client-accordion-collapse" aria-expanded="true" aria-controls="projectpress-client-accordion-collapse">
											<?php esc_html_e( 'Client Details', 'projectpress' ); ?>
										</button>
									</h2>
									<div id="projectpress-client-accordion-collapse" class="accordion-collapse collapse show" aria-labelledby="projectpress-client-accordion-heading" data-bs-parent="#projectpress-client-accordion">
										<div class="accordion-body">
											<div class="row g-3">
												<div class="col-md-4 offset-md-2">
													<?php echo FormFieldHelper::label(
														'projectpress-client-status',
														__( 'Status', 'projectpress' ),
													); ?>
													<?php echo FormFieldHelper::bootstrap_select(
														'status',
														array(
															'id' => 'projectpress-client-status',
															'data' => array(
																'active' => __( 'Active', 'projectpress' ),
																'inactive' => __( 'Inactive', 'projectpress' ),
																'prospect' => __( 'Prospect', 'projectpress' ),
																'archived' => __( 'Archived', 'projectpress' ),
															),
															'selected' => $client ? $client->get_status() : 'active',
															'width' => '100%',
														)
													); ?>
													<?php echo FormFieldHelper::form_text(
														__( 'Select the client status.', 'projectpress' )
													); ?>
												</div>
												<div class="col-md-4">
													<?php echo FormFieldHelper::label(
														'projectpress-client-account-number',
														__( 'Account Number', 'projectpress' )
													); ?>
													<?php echo FormFieldHelper::text_input(
														'account_number',
														$client ? $client->get_account_number() : '',
														array( 
															'id' => 'projectpress-client-account-number', 
															'class' => 'w-100',
															'disabled' => ! $manual_account_numbers,
															'placeholder' => $manual_account_numbers ? '' : __( 'Assigned automatically', 'projectpress' )
														)
													); ?>
													<?php echo FormFieldHelper::form_text( 
														__( 'Enter the client’s account number.', 'projectpress' ) 
													); ?>
												</div>
												<div class="col-md-4">
													<?php echo FormFieldHelper::label(
														'projectpress-client-currency',
														__( 'Client Currency', 'projectpress' ),
														[
															'description' => __( 'Currency used for quotes and invoices issued to this client.', 'projectpress' ),
														],
													); ?>
													<?php echo FormFieldHelper::bootstrap_select(
														'currency',
														[
															'id' => 'projectpress-client-currency',
															'data' => ["" => __("Select a currency", "projectpress")],
															'selected' => $client_currency,
															'bscd_type' => 'currency',
															'bscd_currency_format' => 'flag-code-symbol',
															'live_search' => true,
															'bscd_flags' => true,
															'bscd_selected' => $client_currency,
															'dropup_auto' => true,
															'width' => '100%',
															'container' => 'body',
														],
													); ?>
												</div>
											</div>
											<div class="row g-3">
												<div class="col-md-6">
													<?php echo FormFieldHelper::label(
														'projectpress-client-fname',
														__( 'First Name', 'projectpress' ),
														array( 
															'tooltip' => __( 'Used for individual client records.', 'projectpress' ) 
														)
													); ?>
													<?php echo FormFieldHelper::text_input(
														'fname',
														$client ? $client->get_first_name() : '',
														array( 
															'id' => 'projectpress-client-fname', 'class' => 'w-100' 
														)
													); ?>
													<?php echo FormFieldHelper::form_text( 
														__( 'Enter the client’s first name.', 'projectpress' ) 
													); ?>
												</div>
												<div class="col-md-6">
													<?php echo FormFieldHelper::label(
														'projectpress-client-lname',
														__( 'Last Name', 'projectpress' ),
														array( 
															'tooltip' => __( 'Used for individual client records.', 'projectpress' ) 
														)
													); ?>
													<?php echo FormFieldHelper::text_input(
														'lname',
														$client ? $client->get_last_name() : '',
														array( 
															'id' => 'projectpress-client-lname', 
															'class' => 'w-100' 
														)
													); ?>
													<?php echo FormFieldHelper::form_text( 
														__( 'Enter the client’s last name.', 'projectpress' ) 
													); ?>
												</div>
												<div class="col-md-6">
													<?php echo FormFieldHelper::label(
														'projectpress-client-type',
														__( 'Client Type', 'projectpress' ),
														array( 
															'tooltip' => __( 'Controls how the client is classified.', 'projectpress' ) 
														)
													); ?>
													<?php echo FormFieldHelper::bootstrap_select(
														'type',
														array(
															'id' => 'projectpress-client-type',
															'data' => array(
																'individual' => __( 'Individual', 'projectpress' ),
																'organisation' => __( 'Organisation', 'projectpress' ),
																'agency' => __( 'Agency', 'projectpress' ),
																'supplier' => __( 'Supplier', 'projectpress' ),
																'partner' => __( 'Partner', 'projectpress' ),
																'internal' => __( 'Internal', 'projectpress' ),
															),
															'selected' => $client ? $client->get_type() : 'individual',
															'width' => '100%',
														)
													); ?>
													<?php echo FormFieldHelper::form_text( 
														__( 'Choose the client type.', 'projectpress' ) 
													); ?>
												</div>
												<div class="col-md-6">
													<?php echo FormFieldHelper::label(
														'projectpress-client-orgname',
														__( 'Organisation Name', 'projectpress' ),
														array( 
															'tooltip' => __( 'Used for companies, agencies, and organisations.', 'projectpress' ) 
														)
													); ?>
													<?php echo FormFieldHelper::text_input(
														'orgname',
														$client ? $client->get_organization_name() : '',
														array( 
															'id' => 'projectpress-client-orgname', 
															'class' => 'w-100' 
														)
													); ?>
													<?php echo FormFieldHelper::form_text( 
														__( 'Enter the organisation name.', 'projectpress' ) 
													); ?>
												</div>
												<div class="col-md-6">
													<?php echo FormFieldHelper::label(
														'projectpress-client-email',
														__( 'Email', 'projectpress' ),
														array( 
															'tooltip' => __( 'Primary contact email.', 'projectpress' ) 
														)
													); ?>
													<?php echo FormFieldHelper::input(
														'email',
														$client ? $client->get_email() : '',
														array( 
															'id' => 'projectpress-client-email', 
															'type' => 'email', 
															'class' => 'w-100' 
														)
													); ?>
													<?php echo FormFieldHelper::form_text( 
														__( 'Enter a valid email address.', 'projectpress' ) 
													); ?>
												</div>
												<div class="col-md-6">
													<?php echo FormFieldHelper::label(
														'projectpress-client-phone',
														__( 'Phone', 'projectpress' ),
														array( 
															'tooltip' => __( 'Include the local number and country code separately if needed.', 'projectpress' ) 
														)
													); ?>
													<div class="row">
														<div class="col-5">
															<?php echo FormFieldHelper::bootstrap_select(
																'phone_country_code',
																array(
																	'data' => array(
																		'' => __( 'Country code', 'projectpress' ),
																	),
																	'selected' => $client ? (string) $client->get( 'phone_country_code', '' ) : '',
																	'id' => 'projectpress-client-phone-country-code',
																	'bscd_type' => 'country-phone',
																	'live_search' => true,
																	'bscd_flags' => true,
																	'bscd_selected' => $client ? (string) $client->get( 'phone_country_code', '' ) : '',
																	'dropup_auto' => true,
																	'size' => 8,
																	'width' => 'fit',
																	'class' => 'country-phone-code'
																)
															);?>
														</div>
														<div class="col-7">
															<?php echo FormFieldHelper::text_input(
																'phone',
																$client ? $client->get_phone() : '',
																array(
																	'id' => 'projectpress-client-phone',
																	'type' => 'tel',
																	'class' => 'w-100'
																)
															); ?>
														</div>
													</div>
													<?php echo FormFieldHelper::form_text( 
														__( 'Enter a valid phone number.', 'projectpress' ) 
													); ?>
												</div>
												<div class="col-md-6">
													<?php echo FormFieldHelper::label(
														'projectpress-client-website',
														__( 'Website', 'projectpress' ),
													); ?>
													<?php echo FormFieldHelper::input(
														'website',
														$client ? $client->get_website() : '',
														array( 
															'id' => 'projectpress-client-website', 
															'type' => 'url', 
															'class' => 'w-100' 
														)
													); ?>
													<?php echo FormFieldHelper::form_text(
														__( 'Enter the full website URL.', 'projectpress' )
													); ?>
												</div>
												<div class="col-md-6">
													<?php echo FormFieldHelper::label(
														'projectpress-client-tax-number',
														__( 'VAT Number', 'projectpress' ),
													); ?>
													<?php echo FormFieldHelper::text_input(
														'tax_number',
														$client ? $client->get_tax_number() : '',
														array( 
															'id' => 'projectpress-client-tax-number', 
															'class' => 'w-100' 
														)
													); ?>
													<?php echo FormFieldHelper::form_text(
														__( 'Enter the VAT number of the client.', 'projectpress' )
													); ?>
												</div>
											</div>
										</div>
									</div>
								</div>
								<div class="accordion-item">
									<h2 class="accordion-header" id="projectpress-client-address-heading">
										<button class="accordion-button" type="button" data-bs-toggle="collapse" data-bs-target="#projectpress-client-address-collapse" aria-expanded="false" aria-controls="projectpress-client-address-collapse">
											<?php echo __( 'Address', 'projectpress' ); ?>
										</button>
									</h2>
									<div id="projectpress-client-address-collapse" class="accordion-collapse collapse" aria-labelledby="projectpress-client-address-heading" data-bs-parent="#projectpress-client-accordion">
										<div class="accordion-body">
											<div class="row g-1">
												<div class="row g-1">
													<div class="col-md-6">
														<?php echo FormFieldHelper::label(
															'projectpress-client-country',
															__( 'Country', 'projectpress' ),
														); ?>
														<?php echo FormFieldHelper::bootstrap_select(
															'country',
															array(
																'data' => array(
																	'' => __( 'Select country', 'projectpress' ),
																),
																'selected' => $client ? (string) $client->get( 'country', '' ) : '',
																'id' => 'projectpress-client-country',
																'live_search' => true,
																'bscd_type' => 'country',
																'bscd_flags' => true,
																'bscd_selected' => $client ? (string) $client->get( 'country', '' ) : '',
																'dropup_auto' => true,
																'size' => 10,
																'width' => '100%'
															)
														);?>
														<?php echo FormFieldHelper::form_text(
															__( 'Select the country of the client.', 'projectpress' )
														) ?>
													</div>
												</div>
												<div class="col-md-6">
													<?php echo FormFieldHelper::label(
														'projectpress-client-address1',
														__( 'Address 1', 'projectpress' ),
													); ?>
													<?php echo FormFieldHelper::text_input(
														'address1',
														$client ? $client->get_address1() : '',
														array( 
															'id' => 'projectpress-client-address1', 
															'class' => 'w-100' 
														)
													); ?>
													<?php echo FormFieldHelper::form_text(
														__( 'Enter the primary address line.', 'projectpress' )
													) ?>
												</div>
												<div class="col-md-6">
													<?php echo FormFieldHelper::label(
														'projectpress-client-address2',
														__( 'Address 2', 'projectpress' )
													); ?>
													<?php echo FormFieldHelper::text_input(
														'address2',
														$client ? $client->get_address2() : '',
														array( 
															'id' => 'projectpress-client-address2', 
															'class' => 'w-100' 
														)
													); ?>
													<?php echo FormFieldHelper::form_text(
														__( 'Enter the secondary address line.', 'projectpress' )
													) ?>
												</div>
												<div class="col-md-6">
													<?php echo FormFieldHelper::label(
														'projectpress-client-town',
														__( 'Town', 'projectpress' )
													); ?>
													<?php echo FormFieldHelper::text_input(
														'town',
														$client ? $client->get_town() : '',
														array( 'id' => 'projectpress-client-town', 'class' => 'w-100' )
													); ?>
													<?php echo FormFieldHelper::form_text(
														__( 'Enter the town.', 'projectpress' )
													) ?>
												</div>
												<div class="col-md-6">
													<?php echo FormFieldHelper::label(
														'projectpress-client-city',
														__( 'City', 'projectpress' )
													); ?>
													<?php echo FormFieldHelper::text_input(
														'city',
														$client ? $client->get_city() : '',
														array( 
															'id' => 'projectpress-client-city', 
															'class' => 'w-100' 
														)
													); ?>
													<?php echo FormFieldHelper::form_text(
														__( 'Enter the city name.', 'projectpress' )
													) ?>
												</div>
												<div class="col-md-6" data-client-address-county-general>
													<?php echo FormFieldHelper::label(
														'projectpress-client-county',
														__( 'County / State', 'projectpress' ),
													); ?>
													<?php echo FormFieldHelper::text_input(
														'county',
														$client ? $client->get_county() : '',
														array( 
															'id' => 'projectpress-client-county', 
															'class' => 'w-100' 
														)
													); ?>
													<?php echo FormFieldHelper::form_text(
														__( 'Enter the county or state.', 'projectpress' )
													) ?>
												</div>
												<div class="col-md-6 d-none" data-client-address-county-us>
													<?php echo FormFieldHelper::label(
														'projectpress-client-county',
														__( 'County / State', 'projectpress' ),
													); ?>
													<?php echo FormFieldHelper::bootstrap_select(
														'county',
														array(
															'data' => array(
																'' => __( 'Select state', 'projectpress' ),
															),
															'selected' => $client ? (string) $client->get( 'county', '' ) : '',
															'id' => 'projectpress-client-county-us',
															'live_search' => true,
															'bscd_type' => 'us-states',
															'bscd_grouped' => true,
															'bscd_selected' => $client ? (string) $client->get( 'county', '' ) : '',
															'dropup_auto' => true,
														)
													);?>
													<?php echo FormFieldHelper::form_text(
														__( 'Choose the client\'s state.', 'projectpress' )
													) ?>
												</div>
												<div class="col-md-6 d-none" data-client-address-county-uk>
													<?php echo FormFieldHelper::label(
														'projectpress-client-county',
														__( 'County', 'projectpress' )
													); ?>
													<?php echo FormFieldHelper::bootstrap_select(
														'county',
														array(
															'data' => array(
																'' => __( 'Select county', 'projectpress' ),
															),
															'selected' => $client ? (string) $client->get( 'county', '' ) : '',
															'id' => 'projectpress-client-county-uk',
															'live_search' => true,
															'bscd_type' => 'uk-counties',
															'bscd_grouped' => true,
															'bscd_selected' => $client ? (string) $client->get( 'county', '' ) : '',
															'dropup_auto' => true,
														)
													);?>
													<?php echo FormFieldHelper::form_text(
														__( 'Choose the client\'s county.', 'projectpress' )
													) ?>
												</div>
												<div class="col-md-4">
													<?php echo FormFieldHelper::label(
														'projectpress-client-postcode',
														__( 'Post Code', 'projectpress' )
													); ?>
													<?php echo FormFieldHelper::text_input(
														'postcode',
														$client ? $client->get_post_code() : '',
														array( 
															'id' => 'projectpress-client-postcode', 
															'class' => 'w-100' 
														)
													); ?>
													<?php echo FormFieldHelper::form_text(
														__( 'Enter the postal or zip code.', 'projectpress' )
													) ?>
												</div>
											</div>
										</div>
									</div>
								</div>
								<div class="accordion-item">
									<h2 class="accordion-header" id="projectpress-client-notes-heading">
										<button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#projectpress-client-notes-collapse" aria-expanded="false" aria-controls="projectpress-client-notes-heading">
											<?php esc_html_e( 'Notes', 'projectpress' ); ?>
										</button>
									</h2>
									<div id="projectpress-client-notes-collapse" class="accordion-collapse collapse" aria-labelledby="projectpress-client-notes-heading" data-bs-parent="#projectpress-client-accordion">
										<div class="accordion-body">
											<div class="row g-2">
												<div class="col-12">
													<?php echo FormFieldHelper::label(
														'projectpress-client-notes',
														__( 'Client Notes', 'projectpress' ),
													); ?>
													<?php echo FormFieldHelper::textarea(
														'notes',
														$client ? (string) $client->get( 'notes', '' ) : '',
														array( 
															'id' => 'projectpress-client-notes', 
															'rows' => 8, 
															'class' => 'w-100' 
														)
													); ?>
													<?php echo FormFieldHelper::form_text(
														__( 'Anything entered here will be used for internal use only.', 'projectpress' )
													) ?>
												</div>
											</div>
										</div>
									</div>
								</div>
							</div>
						</div>
						<div class="modal-footer">
							<?php echo FormFieldHelper::button( 
								__( 'Cancel', 'projectpress' ), 
								array( 
									'type' => 'button', 
									'class' => 'btn btn-outline-secondary', 
									'data-bs-dismiss' => 'modal' 
								) 
							); ?>
							<?php echo FormFieldHelper::button(
								FAHelper::faicon( 'floppy-disk' ) . ' ' . ( $client ? __( 'Update Client', 'projectpress' ) : __( 'Create Client', 'projectpress' ) ),
								array( 
									'type' => 'submit', 
									'class' => 'btn btn-primary', 
									'raw' => true 
								)
							); ?>
						</div>
					</form>
				</div>
			</div>
		</div>
		<?php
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