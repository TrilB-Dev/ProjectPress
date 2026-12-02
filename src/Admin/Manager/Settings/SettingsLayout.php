<?php
/**
 * ProjectPress layout settings.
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

final class SettingsLayout {
	/**
	 * Render layout and presentation settings.
	 *
	 * @param array<string, mixed> $values  Current settings.
	 * @param string               $section Layout section identifier.
	 * @return void
	 * @since 1.0.0
	 */
	public function render( array $values, string $section = 'general' ): void {
		$can_edit = current_user_can( 'manage_options' ) || current_user_can( 'projectpress_settings_layout_edit' );
		?>
		<?php if ( $can_edit ) : ?>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="projectpress-settings-form">
			<input type="hidden" name="action" value="projectpress_save_layout_settings" />
			<input type="hidden" name="projectpress_layout[layout_section]" value="general" />
			<?php wp_nonce_field( 'projectpress_save_layout_settings' ); ?>
		<?php endif; ?>
		<div class="row g-4">
			<div class="col-12 col-xl-7">
				<div class="card border-0 shadow-sm h-100">
					<div class="card-header bg-transparent border-bottom py-3">
						<div class="d-flex align-items-center gap-3">
							<span class="d-inline-flex p-3 rounded-3 bg-primary-subtle text-primary">
								<i class="fa-solid fa-table-columns" aria-hidden="true"></i>
							</span>
							<div>
								<h2 class="h5 mb-1"><?php esc_html_e( 'Project Workspace', 'projectpress' ); ?></h2>
								<p class="text-secondary mb-0">
									<?php esc_html_e( 'Control the default presentation of project workspaces.', 'projectpress' ); ?>
								</p>
							</div>
						</div>
					</div>
					<div class="card-body p-4">
						<div class="mb-4">
							<?php echo FormFieldHelper::label( 'projectpress-workspace-compact-header', __( 'Compact Workspace Header', 'projectpress' ), array( 'description' => __( 'Use a smaller project header to leave more room for working content.', 'projectpress' ) ) ); ?>
							<?php echo FormFieldHelper::switch( 'projectpress_layout[workspace_compact_header]', '1', __( 'Use compact project headers', 'projectpress' ), array( 'id' => 'projectpress-workspace-compact-header', 'checked' => ! empty( $values['workspace_compact_header'] ), 'disabled' => ! $can_edit ) ); ?>
						</div>
						<div>
							<?php echo FormFieldHelper::label( 'projectpress-workspace-show-activity', __( 'Workspace Activity', 'projectpress' ), array( 'description' => __( 'Show recent project activity in the workspace when supported by the project view.', 'projectpress' ) ) ); ?>
							<?php echo FormFieldHelper::switch( 'projectpress_layout[workspace_show_activity]', '1', __( 'Show project activity', 'projectpress' ), array( 'id' => 'projectpress-workspace-show-activity', 'checked' => ! empty( $values['workspace_show_activity'] ), 'disabled' => ! $can_edit ) ); ?>
						</div>
					</div>
				</div>
			</div>
			<div class="col-12 col-xl-5">
				<div class="card border-0 shadow-sm h-100">
					<div class="card-header bg-transparent border-bottom py-3">
						<div class="d-flex align-items-center gap-3">
							<span class="d-inline-flex p-3 rounded-3 bg-success-subtle text-success">
								<i class="fa-solid fa-gauge-high" aria-hidden="true"></i>
							</span>
							<div>
								<h2 class="h5 mb-1"><?php esc_html_e( 'Dashboard', 'projectpress' ); ?></h2>
								<p class="text-secondary mb-0">
									<?php esc_html_e( 'Choose the default dashboard presentation.', 'projectpress' ); ?>
								</p>
							</div>
						</div>
					</div>
					<div class="card-body p-4">
						<?php echo FormFieldHelper::label( 'projectpress-dashboard-show-summary', __( 'Project Summary', 'projectpress' ), array( 'description' => __( 'Show the project summary area on the ProjectPress dashboard.', 'projectpress' ) ) ); ?>
						<?php echo FormFieldHelper::switch( 'projectpress_layout[dashboard_show_summary]', '1', __( 'Show project summary', 'projectpress' ), array( 'id' => 'projectpress-dashboard-show-summary', 'checked' => ! empty( $values['dashboard_show_summary'] ), 'disabled' => ! $can_edit ) ); ?>
					</div>
				</div>
			</div>
		</div>
		<?php if ( $can_edit ) : ?>
		<div class="d-flex justify-content-end mt-4 pt-3 border-top"><?php echo FormFieldHelper::button( '<i class="fa-solid fa-floppy-disk me-2" aria-hidden="true"></i>' . __( 'Save Layout Settings', 'projectpress' ), array( 'type' => 'submit', 'class' => 'btn-primary', 'raw' => true ) ); ?></div>
		</form>
		<?php endif; ?>
		<?php
	}
}
