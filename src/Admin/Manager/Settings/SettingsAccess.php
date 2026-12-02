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
	exit();
}

/**
 * Render ProjectPress access-default settings.
 *
 * @since 1.0.0
 */
final class SettingsAccess {
	/**
	 * Render the access settings form.
	 *
	 * @param array<string, mixed> $values Current settings.
	 * @return void
	 * @since 1.0.0
	 */
	public function render( array $values ): void {
		$can_edit = current_user_can( 'manage_options' )
			|| current_user_can( 'projectpress_settings_access_edit' );

		$options = array(
			array(
				'value' => 'manage_options',
				'label' => __( 'Administrators', 'projectpress' ),
			),
			array(
				'value' => 'edit_posts',
				'label' => __( 'Editors', 'projectpress' ),
			),
			array(
				'value' => 'publish_posts',
				'label' => __( 'Authors', 'projectpress' ),
			),
		);

		$fields = array(
			'create_projects' => array(
				'label'       => __( 'Create Projects', 'projectpress' ),
				'description' => __( 'Choose which WordPress roles can create new ProjectPress projects.', 'projectpress' ),
				'icon'        => 'fa-folder-plus',
			),
			'manage_project_content' => array(
				'label'       => __( 'Manage Project Content', 'projectpress' ),
				'description' => __( 'Choose which roles can create and edit project tasks, milestones, requirements, features, stories and other project records.', 'projectpress' ),
				'icon'        => 'fa-list-check',
			),
			'view_reports' => array(
				'label'       => __( 'View Reports', 'projectpress' ),
				'description' => __( 'Choose which roles can view ProjectPress reporting and analytics.', 'projectpress' ),
				'icon'        => 'fa-chart-line',
			),
			'manage_plugins' => array(
				'label'       => __( 'Manage ProjectPress Plugins', 'projectpress' ),
				'description' => __( 'Choose which roles can enable, disable and configure ProjectPress plugins.', 'projectpress' ),
				'icon'        => 'fa-puzzle-piece',
			),
		);
		?>
		<?php if ( $can_edit ) : ?>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="projectpress-settings-form">
				<input type="hidden" name="action" value="projectpress_save_access_settings" />
				<?php wp_nonce_field( 'projectpress_save_access_settings' ); ?>
		<?php endif; ?>

		<div class="card border-0 shadow-sm">
			<div class="card-header bg-transparent border-bottom py-3">
				<h2 class="h5 mb-1"><?php esc_html_e( 'Access Defaults', 'projectpress' ); ?></h2>
				<p class="text-secondary mb-0">
					<?php esc_html_e( 'Set the WordPress roles that receive access to major ProjectPress functions by default.', 'projectpress' ); ?>
				</p>
			</div>
			<div class="list-group list-group-flush">
				<?php foreach ( $fields as $key => $field ) : ?>
					<?php $selected = $values[ $key ] ?? array( 'manage_options' ); ?>
					<div class="list-group-item p-4">
						<div class="row g-3 align-items-center">
							<div class="col-12 col-lg-7">
								<h3 class="h6 mb-1"><?php echo esc_html( $field['label'] ); ?></h3>
								<p class="text-secondary mb-0"><?php echo esc_html( $field['description'] ); ?></p>
							</div>
							<div class="col-12 col-lg-5">
								<?php echo FormFieldHelper::bootstrap_multiselect(
									'projectpress_access[' . $key . ']',
									array(
										'id'       => 'projectpress-access-' . $key,
										'data'     => $options,
										'selected' => array_values(
											array_filter(
												array_map(
													'sanitize_key',
													(array) $selected
												)
											)
										),
										'width'    => '100%',
										'disabled' => ! $can_edit,
									)
								); ?>
							</div>
						</div>
					</div>
				<?php endforeach; ?>
			</div>
		</div>

		<?php if ( $can_edit ) : ?>
			<div class="d-flex justify-content-end mt-4 pt-3 border-top">
				<?php echo FormFieldHelper::button(
					__( 'Save Access Settings', 'projectpress' ),
					array(
						'type'  => 'submit',
						'class' => 'btn-primary',
					)
				); ?>
			</div>
			</form>
		<?php endif; ?>
		<?php
	}
}
