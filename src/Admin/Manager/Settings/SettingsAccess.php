<?php
/**
 * ProjectPress access settings.
 *
 * @package ProjectPress
 * @subpackage Admin\Manager\Settings
 * @since 1.0.0
 */

namespace ProjectPress\Admin\Manager\Settings;

use ProjectPress\Includes\Functions\Helpers\FormFieldHelper;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Render ProjectPress access settings.
 *
 * @since 1.0.0
 */
final class SettingsAccess {
	/**
	 * Render the access settings form.
	 *
	 * @param array<string, mixed> $values Current access settings.
	 * @return void
	 * @since 1.0.0
	 */
	public function render( array $values ): void {
		$can_edit = current_user_can( 'manage_options' ) || current_user_can( 'projectpress_settings_access_edit' );
		$options  = array(
			array( 'value' => 'manage_options', 'label' => __( 'Administrators', 'projectpress' ) ),
			array( 'value' => 'edit_posts', 'label' => __( 'Editors', 'projectpress' ) ),
			array( 'value' => 'publish_posts', 'label' => __( 'Authors', 'projectpress' ) ),
		);
		$fields = array(
			'create_projects' => array(
				'label'       => __( 'Create Projects', 'projectpress' ),
				'description' => __( 'Choose which WordPress roles can create new ProjectPress projects.', 'projectpress' ),
				'icon'        => 'fa-folder-plus',
				'legacy'      => 'create_mods',
			),
			'manage_project_content' => array(
				'label'       => __( 'Manage Project Content', 'projectpress' ),
				'description' => __( 'Choose which roles can create and edit project tasks, milestones, requirements, features, stories and other project records.', 'projectpress' ),
				'icon'        => 'fa-list-check',
				'legacy'      => 'write_pages',
			),
			'view_reports' => array(
				'label'       => __( 'View Reports', 'projectpress' ),
				'description' => __( 'Choose which roles can view ProjectPress reporting and analytics.', 'projectpress' ),
				'icon'        => 'fa-chart-line',
				'legacy'      => 'view_analytics',
			),
			'manage_plugins' => array(
				'label'       => __( 'Manage ProjectPress Plugins', 'projectpress' ),
				'description' => __( 'Choose which roles can enable, disable and configure ProjectPress plugins.', 'projectpress' ),
				'icon'        => 'fa-puzzle-piece',
				'legacy'      => 'manage_plugins',
			),
		);
		?>
		<?php if ( $can_edit ) : ?>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="projectpress-settings-form">
			<input type="hidden" name="action" value="projectpress_save_access_settings" />
			<input type="hidden" name="projectpress_tab" value="access" />
			<?php wp_nonce_field( 'projectpress_save_access_settings' ); ?>
		<?php endif; ?>

		<div class="card border-0 shadow-sm">
			<div class="card-header bg-transparent border-bottom py-3">
				<div class="d-flex align-items-center gap-3">
					<span class="d-inline-flex align-items-center justify-content-center rounded-3 bg-warning-subtle text-warning p-3"><i class="fa-solid fa-user-shield" aria-hidden="true"></i></span>
					<div><h2 class="h5 mb-1"><?php esc_html_e( 'Access Defaults', 'projectpress' ); ?></h2><p class="text-secondary mb-0"><?php esc_html_e( 'Set the WordPress roles that receive access to major ProjectPress functions by default.', 'projectpress' ); ?></p></div>
				</div>
			</div>
			<div class="card-body p-0">
				<div class="list-group list-group-flush">
					<?php foreach ( $fields as $key => $field ) : ?>
						<?php $selected = $values[ $key ] ?? $values[ $field['legacy'] ] ?? array( 'manage_options' ); ?>
						<div class="list-group-item p-4">
							<div class="row g-3 align-items-center">
								<div class="col-12 col-lg-7">
									<div class="d-flex gap-3"><span class="d-inline-flex align-items-center justify-content-center rounded-3 bg-light text-secondary flex-shrink-0" style="width: 2.75rem; height: 2.75rem;"><i class="fa-solid <?php echo esc_attr( $field['icon'] ); ?>" aria-hidden="true"></i></span><div><h3 class="h6 mb-1"><?php echo esc_html( $field['label'] ); ?></h3><p class="text-secondary mb-0"><?php echo esc_html( $field['description'] ); ?></p></div></div>
								</div>
								<div class="col-12 col-lg-5">
									<?php echo FormFieldHelper::bootstrap_multiselect( 'projectpress_access[' . $key . ']', array( 'id' => 'projectpress-access-' . $key, 'data' => $options, 'selected' => array_values( array_filter( array_map( 'sanitize_key', (array) $selected ) ) ), 'width' => '100%', 'disabled' => ! $can_edit ) ); ?>
								</div>
							</div>
						</div>
					<?php endforeach; ?>
				</div>
			</div>
			<div class="card-footer bg-transparent border-top p-4"><div class="d-flex gap-3"><i class="fa-solid fa-circle-info text-primary mt-1" aria-hidden="true"></i><p class="text-secondary mb-0"><?php esc_html_e( 'These are global defaults. Project membership, team roles and project-level permissions can further restrict access to individual projects.', 'projectpress' ); ?></p></div></div>
		</div>

		<?php if ( $can_edit ) : ?>
		<div class="projectpress-settings-actions d-flex justify-content-end mt-4 pt-3 border-top"><?php echo FormFieldHelper::button( '<i class="fa-solid fa-floppy-disk me-2" aria-hidden="true"></i>' . __( 'Save Access Settings', 'projectpress' ), array( 'type' => 'submit', 'name' => 'submit', 'class' => 'btn-primary', 'raw' => true ) ); ?></div>
		</form>
		<?php endif; ?>
		<?php
	}
}
