<?php
/**
 * Global project field administration.
 *
 * @package ProjectPress
 * @subpackage Admin\Manager\Projects
 * @since 1.0.0
 */
//prettier-ignore
namespace ProjectPress\Admin\Manager\Projects;

use ProjectPress\Includes\Functions\Helpers\RequestHelper;
use ProjectPress\Includes\Functions\Helpers\FormFieldHelper;
use ProjectPress\Includes\Project\Core\ProjectFieldRepository;
use ProjectPress\Includes\Project\Core\ProjectFieldService;
use ProjectPress\Includes\Project\Core\ProjectPermissions;
use ProjectPress\Includes\Project\Core\ProjectRepository;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class Fields {
	/**
	 * Field repository.
	 *
	 * @var ProjectFieldRepository
	 */
	private ProjectFieldRepository $repository;

	/**
	 * Field service.
	 *
	 * @var ProjectFieldService
	 */
	private ProjectFieldService $service;

	/**
	 * Constructor.
	 */
	public function __construct() {
		$this->repository = new ProjectFieldRepository();
		$this->service    = new ProjectFieldService(
			$this->repository,
			new ProjectRepository(),
			new ProjectPermissions()
		);
	}

	/**
	 * Render the global fields interface.
	 *
	 * @return void
	 */
	public function render(): void {
		$fields = $this->repository->all();
		$types  = ProjectFieldService::types();
		?>
		<div class="row g-4">
			<div class="col-lg-5">
				<div class="card card-body">
					<h2 class="h4"><?php esc_html_e( 'Create Global Field', 'projectpress' ); ?></h2>

					<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
						<?php echo FormFieldHelper::input( 'action', 'projectpress_field_save', array( 'type' => 'hidden' ) ); ?>
						<?php wp_nonce_field( 'projectpress_field_save' ); ?>

						<?php echo FormFieldHelper::label( 'field-name', __( 'Name', 'projectpress' ) ); ?>
						<?php echo FormFieldHelper::text_input( 'name', '', array( 'id' => 'field-name', 'required' => true ) ); ?>

						<?php echo FormFieldHelper::label( 'field-key', __( 'Key', 'projectpress' ), array( 'class' => 'mt-3' ) ); ?>
						<?php echo FormFieldHelper::text_input( 'key', '', array( 'id' => 'field-key' ) ); ?>

						<?php echo FormFieldHelper::label( 'field-description', __( 'Description', 'projectpress' ), array( 'class' => 'mt-3' ) ); ?>
						<?php echo FormFieldHelper::textarea( 'description', '', array( 'id' => 'field-description', 'rows' => 4 ) ); ?>

						<?php echo FormFieldHelper::label( 'field-type', __( 'Type', 'projectpress' ), array( 'class' => 'mt-3' ) ); ?>
						<?php
						$type_options = array();
						foreach ( $types as $type ) {
							$type_options[ $type ] = ucwords( str_replace( '_', ' ', $type ) );
						}
						echo FormFieldHelper::select( 'type', $type_options, '', array( 'id' => 'field-type' ) );
						?>

						<div class="row mt-3">
							<div class="col">
								<?php echo FormFieldHelper::checkbox( 'required', '1', __( 'Required', 'projectpress' ), array( 'id' => 'field-required' ) ); ?>
							</div>
							<div class="col">
								<?php echo FormFieldHelper::checkbox( 'enabled', '1', __( 'Enabled', 'projectpress' ), array( 'id' => 'field-enabled', 'checked' => true ) ); ?>
							</div>
						</div>

						<?php echo FormFieldHelper::button(
							__( 'Create Field', 'projectpress' ),
							array( 'type' => 'submit', 'class' => 'btn-primary mt-3' )
						); ?>
					</form>
				</div>
			</div>

			<div class="col-lg-7">
				<div class="card card-body">
					<h2 class="h4"><?php esc_html_e( 'Global Fields', 'projectpress' ); ?></h2>

					<?php foreach ( $fields as $field ) : ?>
						<div class="border-bottom py-2 d-flex justify-content-between">
							<span>
								<strong><?php echo esc_html( $field['field_name'] ); ?></strong>
								<small class="d-block text-secondary"><?php echo esc_html( $field['field_key'] ); ?></small>
							</span>
							<span>
								<code><?php echo esc_html( $field['field_type'] ); ?></code>
								<?php if ( ! empty( $field['is_required'] ) ) : ?>
									<span class="badge text-bg-warning ms-2"><?php esc_html_e( 'Required', 'projectpress' ); ?></span>
								<?php endif; ?>
							</span>
						</div>
					<?php endforeach; ?>

					<?php if ( empty( $fields ) ) : ?>
						<p><?php esc_html_e( 'No global fields found.', 'projectpress' ); ?></p>
					<?php endif; ?>
				</div>
			</div>
		</div>
		<?php
	}

	/**
	 * Handle global field creation.
	 *
	 * @return void
	 */
	public function handle_save(): void {
		check_admin_referer( 'projectpress_field_save' );

		$result = $this->service->create(
			array(
				'name'        => RequestHelper::text( $_POST, 'name', '' ),
				'key'         => RequestHelper::key( $_POST, 'key', '' ),
				'description' => RequestHelper::text( $_POST, 'description', '' ),
				'type'        => RequestHelper::key( $_POST, 'type', 'text' ),
				'required'    => RequestHelper::boolean( $_POST, 'required', false ),
				'enabled'     => RequestHelper::boolean( $_POST, 'enabled', false ),
			)
		);

		$url = admin_url( 'admin.php?page=projectpress&group=project-manager&tab=fields' );
		$url = is_wp_error( $result )
			? add_query_arg( 'field_error', rawurlencode( $result->get_error_message() ), $url )
			: add_query_arg( 'field_saved', '1', $url );

		wp_safe_redirect( $url );
		exit;
	}
}
