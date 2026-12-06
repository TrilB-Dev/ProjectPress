<?php
/**
 * Project defaults settings page.
 *
 * @package ProjectPress
 * @subpackage Admin\Settings
 * @since 1.0.0
 */
//prettier-ignore
namespace ProjectPress\Admin\Manager\Settings;

use ProjectPress\Includes\Functions\Helpers\FormFieldHelper;
use ProjectPress\Includes\Project\Core\ProjectClassificationRepository;

if (!defined("ABSPATH")) {
    exit();
}

final class SettingsProjects {
    public function render(array $values): void {
        $can_edit = current_user_can("manage_options") || current_user_can("projectpress_settings_projects_edit");
        $fields = [
            "default_status" => [
                "label" => __("Default Project Status", "projectpress"),
                "options" => ProjectClassificationRepository::value_choices("pp_project_status"),
                "description" => __("The initial status assigned to a newly created project.", "projectpress"),
            ],
            "default_priority" => [
                "label" => __("Default Project Priority", "projectpress"),
                "options" => ProjectClassificationRepository::value_choices("pp_project_priority"),
                "description" => __("The initial priority assigned to a newly created project.", "projectpress"),
            ],
            "default_visibility" => [
                "label" => __("Default Project Visibility", "projectpress"),
                "options" => ProjectClassificationRepository::value_choices("pp_project_visibility"),
                "description" => __("The initial visibility assigned to a newly created project.", "projectpress"),
            ],
        ];
        ?>
		<?php if ($can_edit): ?>
			<form method="post" action="<?php echo esc_url(admin_url("admin-post.php")); ?>" class="projectpress-settings-form">
				<input type="hidden" name="action" value="projectpress_save_projects_settings" />
				<?php wp_nonce_field("projectpress_save_projects_settings"); ?>
		<?php endif; ?>
		<div class="card border-0 shadow-sm">
			<div class="card-header bg-transparent border-bottom py-3">
				<h2 class="h5 mb-1"><?php esc_html_e("Project Creation Defaults", "projectpress"); ?></h2>
				<p class="text-secondary mb-0"><?php esc_html_e( "Used only when a new project omits a value. Existing projects remain unchanged.", "projectpress",); ?></p>
			</div>
			<table class="form-table table align-middle mb-0" role="presentation">
				<tbody>
					<?php foreach ($fields as $key => $field): ?>
						<?php $value = (string) ($values[$key] ?? ""); ?>
						<tr>
							<th scope="row">
								<?php echo FormFieldHelper::label("projectpress-" . $key, $field["label"], ["description" => $field["description"]]); ?>
							</th>
							<td>
								<?php echo FormFieldHelper::select("projectpress_projects[" . $key . "]", $field["options"], $value, [
									"id" => "projectpress-" . $key,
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
					'<i class="fa-solid fa-floppy-disk me-2" aria-hidden="true"></i>' . __("Save Project Defaults", "projectpress"),
					["type" => "submit", "class" => "btn-primary", "raw" => true],
				); ?>
			</div>
			</form>
		<?php endif; ?>
		<?php
    }
}
