<?php
/**
 * ProjectPress notification settings.
 *
 * @package ProjectPress
 * @subpackage Admin\Settings
 * @since 1.0.0
 */

namespace ProjectPress\Admin\Manager\Settings;

use ProjectPress\Includes\Functions\Helpers\FormFieldHelper;

if (!defined("ABSPATH")) {
    exit();
}

final class SettingsNotifications {
    public function render(array $values): void {
        $can_edit = current_user_can("manage_options") || current_user_can("projectpress_settings_notifications_edit");
        $fields = [
            "enabled" => __("Enable ProjectPress notifications globally.", "projectpress"),
            "assignment_notifications" => __("Notify users about new assignments.", "projectpress"),
            "due_date_notifications" => __("Allow due-date and deadline notifications.", "projectpress"),
            "milestone_notifications" => __("Allow milestone notifications.", "projectpress"),
        ];
        ?>
		<?php if ($can_edit): ?>
			<form method="post" action="<?php echo esc_url(admin_url("admin-post.php")); ?>" class="projectpress-settings-form">
				<input type="hidden" name="action" value="projectpress_save_notifications_settings" />
				<?php wp_nonce_field("projectpress_save_notifications_settings"); ?>
		<?php endif; ?>
		<div class="card border-0 shadow-sm">
			<div class="card-header bg-transparent border-bottom py-3">
				<h2 class="h5 mb-1"><?php esc_html_e("Notifications", "projectpress"); ?></h2>
				<p class="text-secondary mb-0"><?php esc_html_e(
        "Choose which ProjectPress events can generate notifications.",
        "projectpress",
    ); ?></p>
			</div>
			<table class="form-table table align-middle mb-0" role="presentation">
				<tbody>
					<?php foreach ($fields as $key => $description): ?>
						<tr>
							<th scope="row"><?php echo esc_html($description); ?></th>
							<td>
								<?php echo FormFieldHelper::switch("projectpress_notifications[" . $key . "]", "1", __("Enabled", "projectpress"), [
            "id" => "projectpress-notifications-" . $key,
            "checked" => !empty($values[$key]),
            "disabled" => !$can_edit,
        ]); ?>
							</td>
						</tr>
					<?php endforeach; ?>
				</tbody>
			</table>
		</div>
		<?php if ($can_edit): ?>
			<div class="d-flex justify-content-end mt-4 pt-3 border-top">
				<?php echo FormFieldHelper::button(
        '<i class="fa-solid fa-floppy-disk me-2" aria-hidden="true"></i>' .
            __("Save Notification Settings", "projectpress"),
        ["type" => "submit", "class" => "btn-primary", "raw" => true],
    ); ?>
			</div>
			</form>
		<?php endif; ?>
		<?php
    }
}
