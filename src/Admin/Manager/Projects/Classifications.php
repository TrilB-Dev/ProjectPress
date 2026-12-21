<?php
/**
 * Project classification administration.
 *
 * @package ProjectPress
 * @subpackage Admin/Manager/Projects
 * @since 1.0.0
 */

namespace ProjectPress\Admin\Manager\Projects;

use ProjectPress\Includes\Functions\Helpers\DataTablesHelper;
use ProjectPress\Includes\Functions\Helpers\FormFieldHelper;
use ProjectPress\Includes\Functions\Helpers\RequestHelper;
use ProjectPress\Includes\Project\Core\ProjectClassificationRepository;
use WP_Error;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Classifications {
	protected string $taxonomy;
	protected string $title;
	private ProjectClassificationRepository $repository;

	public function __construct( string $taxonomy, string $title ) {
		$this->taxonomy = $taxonomy;
		$this->title = $title;
		$this->repository = new ProjectClassificationRepository();
	}

	public function render(): void {
		$terms = $this->repository->terms( $this->taxonomy );
		$rows = array();
		foreach ( $terms as $term ) {
			$colour = sanitize_hex_color( (string) get_term_meta( $term->term_id, '_pp_colour', true ) );
			$icon = sanitize_key( (string) get_term_meta( $term->term_id, '_pp_icon', true ) );
			$enabled = (string) get_term_meta( $term->term_id, '_pp_enabled', true );
			$rows[] = array(
				'checkbox' => FormFieldHelper::checkbox(
					'classification_ids[]',
					(string) $term->term_id,
					'',
					array( 'id' => 'classification-select-' . $term->term_id, 'class' => 'projectpress-row-checkbox' )
				),
				'name' => '<strong>' . esc_html( $term->name ) . '</strong>',
				'slug' => '<code>' . esc_html( $term->slug ) . '</code>',
				'colour' => $colour
					? '<span class="d-inline-block rounded-circle border" style="width:1.25rem;height:1.25rem;background:' . esc_attr( $colour ) . '"></span>'
					: '',
				'icon' => $icon,
				'enabled' => '' === $enabled || in_array( $enabled, array( true, 1, '1' ), true )
					? esc_html__( 'Enabled', 'projectpress' )
					: esc_html__( 'Disabled', 'projectpress' ),
				'actions' => $this->classification_actions( $term ),
			);
		}
		?>
		<div class="card border-0 shadow-sm">
			<div class="card-body p-4">
				<div class="d-flex align-items-center justify-content-between gap-3 mb-3">
					<div>
						<h2 class="h4 mb-1"><?php echo esc_html( $this->title ); ?></h2>
					</div>
					<?php echo FormFieldHelper::button(
						__( 'Add', 'projectpress' ),
						array(
							'type' => 'button',
							'class' => 'btn btn-primary',
							'data-bs-toggle' => 'modal',
							'data-bs-target' => '#projectpress-classification-create-modal',
						)
					); ?>
				</div>
				<div class="table-responsive">
					<?php echo DataTablesHelper::table(
						'projectpress-' . sanitize_html_class( $this->taxonomy ) . '-table',
						array(
							array( 'field' => 'checkbox', 'title' => '', 'searchable' => false, 'orderable' => false, 'defaultContent' => '' ),
							array( 'field' => 'name', 'title' => __( 'Name', 'projectpress' ), 'escape' => false, 'defaultContent' => '' ),
							array( 'field' => 'slug', 'title' => __( 'Slug', 'projectpress' ), 'escape' => false, 'defaultContent' => '' ),
							array( 'field' => 'colour', 'title' => __( 'Colour', 'projectpress' ), 'escape' => false, 'defaultContent' => '' ),
							array( 'field' => 'icon', 'title' => __( 'Icon', 'projectpress' ), 'defaultContent' => '' ),
							array( 'field' => 'enabled', 'title' => __( 'Status', 'projectpress' ), 'defaultContent' => '' ),
							array( 'field' => 'actions', 'title' => __( 'Actions', 'projectpress' ), 'searchable' => false, 'orderable' => false, 'escape' => false, 'defaultContent' => '' ),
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

		<?php
		$this->render_classification_modal();
		foreach ( $terms as $term ) {
			$this->render_classification_modal( $term );
		}
		$this->render_delete_modal();
	}

	private function classification_actions( \WP_Term $term ): string {
		$edit_id = 'projectpress-classification-edit-' . $term->term_id;
		return
			'<div class="btn-group" role="group">' .
			FormFieldHelper::button(
				__( 'Edit', 'projectpress' ),
				array(
					'type' => 'button',
					'class' => 'btn btn-outline-primary btn-sm',
					'data-bs-toggle' => 'modal',
					'data-bs-target' => '#' . $edit_id,
				)
			) .
			FormFieldHelper::button(
				__( 'Delete', 'projectpress' ),
				array(
					'type' => 'button',
					'class' => 'btn btn-outline-danger btn-sm',
					'data-bs-toggle' => 'modal',
					'data-bs-target' => '#projectpress-classification-delete-modal',
					'data-classification-id' => (string) $term->term_id,
					'data-classification-name' => $term->name,
				)
			) .
			'</div>';
	}

	private function render_classification_modal( ?\WP_Term $term = null ): void {
		$term_id = $term ? $term->term_id : 0;
		$modal_id = $term
			? 'projectpress-classification-edit-' . $term_id
			: 'projectpress-classification-create-modal';
		$title_id = $modal_id . '-title';
		$name = $term ? $term->name : '';
		$slug = $term ? $term->slug : '';
		$description = $term ? $term->description : '';
		$colour = $term ? sanitize_hex_color( (string) get_term_meta( $term_id, '_pp_colour', true ) ) : '#000000';
		$icon = $term ? sanitize_key( (string) get_term_meta( $term_id, '_pp_icon', true ) ) : '';
		$enabled = $term
			? in_array( (string) get_term_meta( $term_id, '_pp_enabled', true ), array( '', true, 1, '1' ), true )
			: true;
		?>
		<div class="modal fade" id="<?php echo esc_attr( $modal_id ); ?>" tabindex="-1" aria-labelledby="<?php echo esc_attr( $title_id ); ?>" aria-hidden="true">
			<div class="modal-dialog modal-dialog-centered">
				<div class="modal-content">
					<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
						<div class="modal-header">
							<h5 class="modal-title" id="<?php echo esc_attr( $title_id ); ?>">
								<?php echo $term ? esc_html__( 'Edit', 'projectpress' ) : esc_html__( 'Add', 'projectpress' ); ?>
								<?php echo ' ' . esc_html( $this->title ); ?>
							</h5>
							<button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="<?php esc_attr_e( 'Close', 'projectpress' ); ?>"></button>
						</div>
						<div class="modal-body">
							<?php echo FormFieldHelper::input( 'action', 'projectpress_classification_save', array( 'type' => 'hidden' ) ); ?>
							<?php echo FormFieldHelper::input( 'taxonomy', $this->taxonomy, array( 'type' => 'hidden' ) ); ?>
							<?php echo FormFieldHelper::input( 'term_id', (string) $term_id, array( 'type' => 'hidden' ) ); ?>
							<?php wp_nonce_field( 'projectpress_classification_save' ); ?>
							<table class="form-table table align-middle mb-0" role="presentation">
								<tbody>
									<tr>
										<th scope="row"><?php echo FormFieldHelper::label( $modal_id . '-name', __( 'Name', 'projectpress' ), array( 'description' => __( 'The display name for this classification.', 'projectpress' ) ) ); ?></th>
										<td><?php echo FormFieldHelper::text_input( 'name', $name, array( 'id' => $modal_id . '-name', 'required' => true, 'class' => 'w-100' ) ); ?></td>
									</tr>
									<tr>
										<th scope="row"><?php echo FormFieldHelper::label( $modal_id . '-slug', __( 'Slug', 'projectpress' ), array( 'description' => __( 'The URL-safe identifier.', 'projectpress' ) ) ); ?></th>
										<td><?php echo FormFieldHelper::text_input( 'slug', $slug, array( 'id' => $modal_id . '-slug', 'class' => 'w-100' ) ); ?></td>
									</tr>
									<tr>
										<th scope="row"><?php echo FormFieldHelper::label( $modal_id . '-description', __( 'Description', 'projectpress' ), array( 'description' => __( 'Optional explanatory text.', 'projectpress' ) ) ); ?></th>
										<td><?php echo FormFieldHelper::textarea( 'description', $description, array( 'id' => $modal_id . '-description', 'rows' => 4, 'class' => 'w-100' ) ); ?></td>
									</tr>
									<tr>
										<th scope="row"><?php echo FormFieldHelper::label( $modal_id . '-colour', __( 'Colour', 'projectpress' ) ); ?></th>
										<td><?php echo FormFieldHelper::input( 'colour', $colour ?: '#000000', array( 'id' => $modal_id . '-colour', 'type' => 'color', 'class' => 'w-100' ) ); ?></td>
									</tr>
									<tr>
										<th scope="row"><?php echo FormFieldHelper::label( $modal_id . '-icon', __( 'Icon', 'projectpress' ), array( 'description' => __( 'Optional Font Awesome icon key.', 'projectpress' ) ) ); ?></th>
										<td><?php echo FormFieldHelper::text_input( 'icon', $icon, array( 'id' => $modal_id . '-icon', 'class' => 'w-100' ) ); ?></td>
									</tr>
									<tr>
										<th scope="row"><?php echo FormFieldHelper::label( $modal_id . '-enabled', __( 'Enabled', 'projectpress' ) ); ?></th>
										<td><?php echo FormFieldHelper::switch( 'enabled', '1', __( 'Available for use', 'projectpress' ), array( 'id' => $modal_id . '-enabled', 'checked' => $enabled ) ); ?></td>
									</tr>
								</tbody>
							</table>
						</div>
						<div class="modal-footer">
							<?php echo FormFieldHelper::button( __( 'Cancel', 'projectpress' ), array( 'type' => 'button', 'class' => 'btn btn-outline-secondary', 'data-bs-dismiss' => 'modal' ) ); ?>
							<?php echo FormFieldHelper::button( $term ? __( 'Update', 'projectpress' ) : __( 'Create', 'projectpress' ), array( 'type' => 'submit', 'class' => 'btn btn-primary' ) ); ?>
						</div>
					</form>
				</div>
			</div>
		</div>
		<?php
	}

	private function render_delete_modal(): void {
		?>
		<div class="modal fade" id="projectpress-classification-delete-modal" tabindex="-1" aria-hidden="true">
			<div class="modal-dialog modal-dialog-centered">
				<div class="modal-content">
					<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
						<div class="modal-header">
							<h5 class="modal-title"><?php esc_html_e( 'Delete Classification', 'projectpress' ); ?></h5>
							<button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="<?php esc_attr_e( 'Close', 'projectpress' ); ?>"></button>
						</div>
						<div class="modal-body">
							<p data-classification-delete-message><?php esc_html_e( 'Are you sure you want to delete this item?', 'projectpress' ); ?></p>
							<?php echo FormFieldHelper::input( 'action', 'projectpress_classification_delete', array( 'type' => 'hidden' ) ); ?>
							<?php echo FormFieldHelper::input( 'taxonomy', $this->taxonomy, array( 'type' => 'hidden' ) ); ?>
							<?php echo FormFieldHelper::input( 'term_id', '0', array( 'type' => 'hidden', 'attributes' => array( 'data-classification-term-id' => '' ) ) ); ?>
							<?php wp_nonce_field( 'projectpress_classification_delete' ); ?>
						</div>
						<div class="modal-footer">
							<?php echo FormFieldHelper::button( __( 'Cancel', 'projectpress' ), array( 'type' => 'button', 'class' => 'btn btn-outline-secondary', 'data-bs-dismiss' => 'modal' ) ); ?>
							<?php echo FormFieldHelper::button( __( 'Delete', 'projectpress' ), array( 'type' => 'submit', 'class' => 'btn btn-danger' ) ); ?>
						</div>
					</form>
				</div>
			</div>
		</div>
		<?php
	}

	public function handle_save(): void {
		check_admin_referer( 'projectpress_classification_save' );
		if ( ! current_user_can( 'manage_options' ) && ! current_user_can( 'projectpress_projects_taxonomies' ) ) {
			wp_die( esc_html__( 'You are not authorised to manage project classifications.', 'projectpress' ) );
		}
		$taxonomy = RequestHelper::key( $_POST, 'taxonomy', '' );
		$term_id = RequestHelper::integer( $_POST, 'term_id', 0 );
		$name = RequestHelper::text( $_POST, 'name', '' );
		$data = array(
			'slug' => RequestHelper::slug( $_POST, 'slug', sanitize_title( $name ) ),
			'description' => RequestHelper::text( $_POST, 'description', '' ),
			'colour' => RequestHelper::text( $_POST, 'colour', '' ),
			'icon' => RequestHelper::key( $_POST, 'icon', '' ),
			'sort_order' => RequestHelper::integer( $_POST, 'sort_order', 0 ),
			'enabled' => RequestHelper::boolean( $_POST, 'enabled', false ),
			'available' => is_array( $_POST['available'] ?? null )
				? array_map(
					static fn( $value ): bool => in_array( $value, array( true, 1, '1' ), true ),
					wp_unslash( $_POST['available'] )
				)
				: array(),
		);
		$result = $term_id > 0
			? $this->repository->update_term( $taxonomy, $term_id, $name, $data )
			: $this->repository->create_term( $taxonomy, $name, $data );
		$this->redirect_classification( $taxonomy, $result );
	}

	public function handle_delete(): void {
		check_admin_referer( 'projectpress_classification_delete' );
		if ( ! current_user_can( 'manage_options' ) && ! current_user_can( 'projectpress_projects_taxonomies' ) ) {
			wp_die( esc_html__( 'You are not authorised to manage project classifications.', 'projectpress' ) );
		}
		$taxonomy = RequestHelper::key( $_POST, 'taxonomy', '' );
		$term_id = RequestHelper::integer( $_POST, 'term_id', 0 );
		$result = $this->repository->delete_term( $taxonomy, $term_id );
		$this->redirect_classification( $taxonomy, $result );
	}

	private function redirect_classification( string $taxonomy, $result ): void {
		$tabs = array(
			'pp_project_type' => 'types',
			'pp_project_category' => 'categories',
			'pp_project_tag' => 'tags',
			'pp_project_label' => 'labels',
		);
		$url = admin_url( 'admin.php?page=projectpress&group=project-manager&tab=labels&taxonomy=' . rawurlencode( $taxonomy ) );
		$url = is_wp_error( $result ) || false === $result
			? add_query_arg( 'project_error', rawurlencode( is_wp_error( $result ) ? $result->get_error_message() : __( 'The classification could not be saved or deleted.', 'projectpress' ) ), $url )
			: add_query_arg( 'project_saved', '1', $url );
		wp_safe_redirect( $url );
		exit;
	}
}
