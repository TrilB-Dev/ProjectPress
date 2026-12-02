<?php
/**
 * Project defaults settings page.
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
 * Render ProjectPress project-default settings fields.
 *
 * @since 1.0.0
 */
final class SettingsProjects {
	/**
	 * Render the project and work default settings form.
	 *
	 * @param array<string, mixed> $values Current settings.
	 * @return void
	 * @since 1.0.0
	 */
	public function render( array $values ): void {
		$can_edit = current_user_can( 'manage_options' )
			|| current_user_can( 'projectpress_settings_projects_edit' );

		$groups = array(
			__( 'Project Defaults', 'projectpress' ) => array(
				'default_status'     => __( 'Default Project Status', 'projectpress' ),
				'default_priority'   => __( 'Default Project Priority', 'projectpress' ),
				'default_visibility' => __( 'Default Project Visibility', 'projectpress' ),
			),
			__( 'Work Defaults', 'projectpress' ) => array(
				'default_task_status'        => __( 'Default Task Status', 'projectpress' ),
				'default_task_priority'      => __( 'Default Task Priority', 'projectpress' ),
				'default_milestone_status'   => __( 'Default Milestone Status', 'projectpress' ),
				'default_requirement_status' => __( 'Default Requirement Status', 'projectpress' ),
				'default_feature_status'     => __( 'Default Feature Status', 'projectpress' ),
				'default_story_status'       => __( 'Default User Story Status', 'projectpress' ),
			),
		);
		?>
		<?php if ( $can_edit ) : ?>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="projectpress-settings-form">
				<input type="hidden" name="action" value="projectpress_save_projects_settings" />
				<?php wp_nonce_field( 'projectpress_save_projects_settings' ); ?>
		<?php endif; ?>

		<div class="row g-4">
			<?php foreach ( $groups as $title => $fields ) : ?>
				<div class="col-12 col-xl-6">
					<div class="card border-0 shadow-sm h-100">
						<div class="card-header bg-transparent border-bottom py-3">
							<h2 class="h5 mb-1"><?php echo esc_html( $title ); ?></h2>
						</div>
						<div class="card-body p-4">
							<?php foreach ( $fields as $key => $label ) : ?>
								<div class="mb-4">
									<?php echo FormFieldHelper::label(
										'projectpress-' . $key,
										$label,
										array(
											'description' => __( 'Used as the initial value when a new record is created.', 'projectpress' ),
										)
									); ?>
									<?php echo FormFieldHelper::text_input(
										'projectpress_projects[' . $key . ']',
										(string) ( $values[ $key ] ?? '' ),
										array(
											'id'       => 'projectpress-' . $key,
											'class'    => 'w-100',
											'disabled' => ! $can_edit,
										)
									); ?>
								</div>
							<?php endforeach; ?>
						</div>
					</div>
				</div>
			<?php endforeach; ?>
		</div>

		<?php if ( $can_edit ) : ?>
			<div class="d-flex justify-content-end mt-4 pt-3 border-top">
				<?php echo FormFieldHelper::button(
					'<i class="fa-solid fa-floppy-disk me-2" aria-hidden="true"></i>' . __( 'Save Project Defaults', 'projectpress' ),
					array(
						'type'  => 'submit',
						'class' => 'btn-primary',
						'raw'   => true,
					)
				); ?>
			</div>
			</form>
		<?php endif; ?>
		<?php
	}
}
