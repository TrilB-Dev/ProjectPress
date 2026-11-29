<?php
/**
 * ProjectPress activity settings.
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

final class SettingsActivity {
	public function render( array $values ): void {
		$can_edit = current_user_can( 'manage_options' ) || current_user_can( 'projectpress_settings_general_edit' );
		?>
		<?php if ( $can_edit ) : ?>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="projectpress-settings-form">
			<input type="hidden" name="action" value="projectpress_save_activity_settings" />
			<?php wp_nonce_field( 'projectpress_save_activity_settings' ); ?>
		<?php endif; ?>
		<div class="row g-4">
			<div class="col-12 col-xl-8"><div class="card border-0 shadow-sm h-100"><div class="card-header bg-transparent border-bottom py-3"><div class="d-flex align-items-center gap-3"><span class="d-inline-flex p-3 rounded-3 bg-primary-subtle text-primary"><i class="fa-solid fa-clock-rotate-left" aria-hidden="true"></i></span><div><h2 class="h5 mb-1"><?php esc_html_e( 'Project Activity', 'projectpress' ); ?></h2><p class="text-secondary mb-0"><?php esc_html_e( 'Control whether ProjectPress records meaningful project activity.', 'projectpress' ); ?></p></div></div></div><div class="card-body p-4"><?php echo FormFieldHelper::switch( 'projectpress_activity[enabled]', '1', __( 'Record project activity', 'projectpress' ), array( 'id' => 'projectpress-activity-enabled', 'checked' => ! empty( $values['enabled'] ), 'disabled' => ! $can_edit ) ); ?><p class="form-text mt-3 mb-0"><?php esc_html_e( 'Activity records support project timelines, auditing and reporting features. Integration plugins can contribute their own meaningful activity events.', 'projectpress' ); ?></p></div></div></div>
			<div class="col-12 col-xl-4"><div class="card border-0 shadow-sm h-100"><div class="card-body p-4"><h2 class="h6 text-uppercase text-secondary mb-3"><?php esc_html_e( 'Activity scope', 'projectpress' ); ?></h2><p class="mb-0"><?php esc_html_e( 'This setting controls the global activity system. Project-specific and integration-specific activity policies can apply additional filtering.', 'projectpress' ); ?></p></div></div></div>
		</div>
		<?php if ( $can_edit ) : ?><div class="d-flex justify-content-end mt-4 pt-3 border-top"><?php echo FormFieldHelper::button( '<i class="fa-solid fa-floppy-disk me-2" aria-hidden="true"></i>' . __( 'Save Activity Settings', 'projectpress' ), array( 'type' => 'submit', 'class' => 'btn-primary', 'raw' => true ) ); ?></div></form><?php endif; ?>
		<?php
	}
}
