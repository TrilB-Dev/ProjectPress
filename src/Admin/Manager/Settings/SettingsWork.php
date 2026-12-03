<?php
/**
 * Global work creation defaults.
 *
 * @package ProjectPress
 * @subpackage Admin\Settings
 */
namespace ProjectPress\Admin\Manager\Settings;
use ProjectPress\Includes\Functions\Admin\FunctionsSettings;
use ProjectPress\Includes\Functions\Helpers\FormFieldHelper;
if (!defined("ABSPATH")) {
    exit();
}

final class SettingsWork {
    public function render(array $values): void {
        $can_edit = current_user_can("manage_options") || current_user_can("projectpress_settings_work_edit");
        $labels = [
            "default_task_status" => __("Default Task Status", "projectpress"),
            "default_task_priority" => __("Default Task Priority", "projectpress"),
            "default_milestone_status" => __("Default Milestone Status", "projectpress"),
            "default_requirement_status" => __("Default Requirement Status", "projectpress"),
            "default_feature_status" => __("Default Feature Status", "projectpress"),
            "default_story_status" => __("Default User Story Status", "projectpress"),
        ];
        $options = FunctionsSettings::allowed_values("work");
        ?>
		<?php if ($can_edit): ?>
			<form method="post" action="<?php echo esc_url(admin_url("admin-post.php")); ?>" class="projectpress-settings-form">
				<input type="hidden" name="action" value="projectpress_save_work_settings" />
				<?php wp_nonce_field("projectpress_save_work_settings"); ?>
		<?php endif; ?>
		<div class="card border-0 shadow-sm">
			<div class="card-header bg-transparent border-bottom py-3">
				<h2 class="h5 mb-1"><?php esc_html_e("Global Work Defaults", "projectpress"); ?></h2>
				<p class="text-secondary mb-0"><?php esc_html_e(
        "Set initial values for newly created project work and delivery records.",
        "projectpress",
    ); ?></p>
			</div>
			<table class="form-table table align-middle mb-0" role="presentation">
				<tbody>
					<?php foreach ($labels as $key => $label): ?>
						<tr>
							<th scope="row"><?php echo esc_html($label); ?></th>
							<td>
								<?php echo FormFieldHelper::select("projectpress_work[" . $key . "]", $options[$key], (string) ($values[$key] ?? ""), [
            "id" => "projectpress-work-" . $key,
            "class" => "w-100",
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
        '<i class="fa-solid fa-floppy-disk me-2" aria-hidden="true"></i>' . __("Save Work Settings", "projectpress"),
        ["type" => "submit", "class" => "btn-primary", "raw" => true],
    ); ?>
			</div>
			</form>
		<?php endif; ?>
		<?php
    }
}
