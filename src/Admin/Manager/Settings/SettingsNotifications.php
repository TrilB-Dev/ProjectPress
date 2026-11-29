<?php
/**
 * ProjectPress notification settings.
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

final class SettingsNotifications {
	public function render( array $values ): void {
		$can_edit = current_user_can( 'manage_options' ) || current_user_can( 'projectpress_settings_general_edit' );
		$fields = array(
			'enabled' => array( 'label' => __( 'ProjectPress Notifications', 'projectpress' ), 'description' => __( 'Enable ProjectPress notifications globally.', 'projectpress' ), 'icon' => 'fa-bell' ),
			'assignment_notifications' => array( 'label' => __( 'Assignments', 'projectpress' ), 'description' => __( 'Notify users about new ProjectPress assignments.', 'projectpress' ), 'icon' => 'fa-user-check' ),
			'due_date_notifications' => array( 'label' => __( 'Due Dates', 'projectpress' ), 'description' => __( 'Allow notifications relating to due dates and deadlines.', 'projectpress' ), 'icon' => 'fa-calendar-day' ),
			'milestone_notifications' => array( 'label' => __( 'Milestones', 'projectpress' ), 'description' => __( 'Allow notifications relating to project milestones.', 'projectpress' ), 'icon' => 'fa-flag-checkered' ),
		);
		?>
		<?php if ( $can_edit ) : ?>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="projectpress-settings-form">
			<input type="hidden" name="action" value="projectpress_save_notifications_settings" />
			<?php wp_nonce_field( 'projectpress_save_notifications_settings' ); ?>
		<?php endif; ?>
		<div class="card border-0 shadow-sm">
			<div class="card-header bg-transparent border-bottom py-3"><div class="d-flex align-items-center gap-3"><span class="d-inline-flex p-3 rounded-3 bg-info-subtle text-info"><i class="fa-solid fa-bell" aria-hidden="true"></i></span><div><h2 class="h5 mb-1"><?php esc_html_e( 'Notifications', 'projectpress' ); ?></h2><p class="text-secondary mb-0"><?php esc_html_e( 'Choose which ProjectPress events can generate notifications.', 'projectpress' ); ?></p></div></div></div>
			<div class="list-group list-group-flush">
			<?php foreach ( $fields as $key => $field ) : ?>
				<div class="list-group-item p-4"><div class="d-flex align-items-center justify-content-between gap-4"><div class="d-flex gap-3"><span class="d-inline-flex align-items-center justify-content-center rounded-3 bg-light text-secondary flex-shrink-0" style="width:2.75rem;height:2.75rem"><i class="fa-solid <?php echo esc_attr( $field['icon'] ); ?>" aria-hidden="true"></i></span><div><h3 class="h6 mb-1"><?php echo esc_html( $field['label'] ); ?></h3><p class="text-secondary mb-0"><?php echo esc_html( $field['description'] ); ?></p></div></div><div class="flex-shrink-0"><?php echo FormFieldHelper::switch( 'projectpress_notifications[' . $key . ']', '1', __( 'Enabled', 'projectpress' ), array( 'id' => 'projectpress-notifications-' . $key, 'checked' => ! empty( $values[ $key ] ), 'disabled' => ! $can_edit ) ); ?></div></div></div>
			<?php endforeach; ?>
			</div>
		</div>
		<?php if ( $can_edit ) : ?><div class="d-flex justify-content-end mt-4 pt-3 border-top"><?php echo FormFieldHelper::button( '<i class="fa-solid fa-floppy-disk me-2" aria-hidden="true"></i>' . __( 'Save Notification Settings', 'projectpress' ), array( 'type' => 'submit', 'class' => 'btn-primary', 'raw' => true ) ); ?></div></form><?php endif; ?>
		<?php
	}
}
