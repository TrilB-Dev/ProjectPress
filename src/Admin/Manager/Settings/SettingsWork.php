<?php
/**
 * Global work creation defaults.
 *
 * @package ProjectPress
 * @subpackage Admin\Settings
 */
//prettier-ignore
namespace ProjectPress\Admin\Manager\Settings;

use ProjectPress\Includes\Functions\Admin\FunctionsSettings;
use ProjectPress\Includes\Functions\Helpers\FormFieldHelper;
use ProjectPress\Includes\Plugins\FontAwesome\Includes\Functions\Helpers\FAHelper;

if (!defined("ABSPATH")) {
    exit();
}

final class SettingsWork {
    /**
     * Render the settings form for global work defaults.
     *
     * @param array $values The current values for the settings.
     * @return void
     * @since 1.0.0
     */
    public function render(array $values): void {
        $can_edit = current_user_can("manage_options") || current_user_can("projectpress_settings_work_edit");
        $options = FunctionsSettings::allowed_values("work");
        ?>
		<?php if ($can_edit): ?>
			<form method="post" action="<?php echo esc_url(admin_url("admin-post.php")); ?>" class="projectpress-settings-form">
				<?php echo FormFieldHelper::input(
                    "action", 
                    "projectpress_save_work_settings", 
                    [
                        "type" => "hidden"
                    ]
                ); ?>
				<?php echo FormFieldHelper::input(
                    "projectpress_tab", 
                    "work", 
                    [
                        "type" => "hidden"
                    ]
                ); ?>
				<?php wp_nonce_field("projectpress_save_work_settings"); ?>
		<?php endif; ?>
		<div class="card border-0 shadow-sm">
			<div class="card-header bg-transparent border-bottom py-3">
				<div class="d-flex align-items-center gap-3">
					<span class="d-inline-flex align-items-center justify-content-center rounded-3 bg-primary-subtle text-primary p-3">
						<?php echo FAHelper::icon("list-check", ["aria-hidden" => "true"]); ?>
					</span>
					<div>
						<h2 class="h5 mb-1">
                            <?php esc_html_e("Global Work Defaults", "projectpress"); ?>
                        </h2>
						<p class="text-secondary mb-0">
                            <?php esc_html_e( "Set initial values for newly created project work and delivery records.", "projectpress" ); ?>
                        </p>
					</div>
				</div>
			</div>
			<div class="card-body p-0">
			<table class="form-table table align-middle mb-0" role="presentation">
				<tbody>
					<tr>
						<th scope="row">
							<?php echo FormFieldHelper::label(
                                "projectpress-work-default_task_status", 
                                __("Default Task Status", "projectpress"), 
                                [
                                    "description" => __("The initial status assigned to newly created tasks.", "projectpress"),
                                    "tooltip" => __("Used only when a task is created without an explicit status.", "projectpress"),
                                ]
                            ); ?>
						</th>
						<td>
							<?php echo FormFieldHelper::bootstrap_select(
                                "projectpress_work[default_task_status]", 
                                [
                                    "id" => "projectpress-work-default_task_status",
                                    "data" => $options["default_task_status"],
                                    "selected" => (string) ($values["default_task_status"] ?? ""),
                                    "live_search" => true,
                                    "dropup_auto" => true,
                                    "container" => "body",
                                    "size" => 8,
                                    "width" => "100%",
                                    "disabled" => !$can_edit,
                                ]
                            ); ?>
						</td>
					</tr>
					<tr>
						<th scope="row">
							<?php echo FormFieldHelper::label(
                                "projectpress-work-default_task_priority",
                                __("Default Task Priority", "projectpress"),
                                [
                                    "description" => __("The initial priority assigned to newly created tasks.", "projectpress"),
                                    "tooltip" => __("Used only when a task is created without an explicit priority.", "projectpress"),
                                ],
                            ); ?>
						</th>
						<td>
							<?php echo FormFieldHelper::bootstrap_select(
                                "projectpress_work[default_task_priority]", 
                                [
                                    "id" => "projectpress-work-default_task_priority",
                                    "data" => $options["default_task_priority"],
                                    "selected" => (string) ($values["default_task_priority"] ?? ""),
                                    "live_search" => true,
                                    "dropup_auto" => true,
                                    "container" => "body",
                                    "size" => 8,
                                    "width" => "100%",
                                    "disabled" => !$can_edit,
                                ]
                            ); ?>
						</td>
					</tr>
					<tr>
						<th scope="row">
							<?php echo FormFieldHelper::label(
                                "projectpress-work-default_milestone_status",
                                __("Default Milestone Status", "projectpress"),
                                [
                                    "description" => __("The initial status assigned to newly created milestones.", "projectpress"),
                                    "tooltip" => __("Used only when a milestone is created without an explicit status.", "projectpress"),
                                ],
                            ); ?>
						</th>
						<td>
							<?php echo FormFieldHelper::bootstrap_select(
                                "projectpress_work[default_milestone_status]", 
                                [
                                    "id" => "projectpress-work-default_milestone_status",
                                    "data" => $options["default_milestone_status"],
                                    "selected" => (string) ($values["default_milestone_status"] ?? ""),
                                    "live_search" => true,
                                    "dropup_auto" => true,
                                    "container" => "body",
                                    "size" => 8,
                                    "width" => "100%",
                                    "disabled" => !$can_edit,
                                ]
                            ); ?>
						</td>
					</tr>
					<tr>
						<th scope="row">
							<?php echo FormFieldHelper::label(
                                "projectpress-work-default_requirement_status",
                                __("Default Requirement Status", "projectpress"),
                                [
                                    "description" => __("The initial status assigned to newly created requirements.", "projectpress"),
                                    "tooltip" => __("Used only when a requirement is created without an explicit status.", "projectpress"),
                                ],
                            ); ?>
						</th>
						<td>
							<?php echo FormFieldHelper::bootstrap_select("projectpress_work[default_requirement_status]", [
                                "id" => "projectpress-work-default_requirement_status",
                                "data" => $options["default_requirement_status"],
                                "selected" => (string) ($values["default_requirement_status"] ?? ""),
                                "live_search" => true,
                                "dropup_auto" => true,
                                "container" => "body",
                                "size" => 8,
                                "width" => "100%",
                                "disabled" => !$can_edit,
                            ]); ?>
						</td>
					</tr>
					<tr>
						<th scope="row">
							<?php echo FormFieldHelper::label(
                                "projectpress-work-default_feature_status",
                                __("Default Feature Status", "projectpress"),
                                [
                                    "description" => __("The initial status assigned to newly created features.", "projectpress"),
                                    "tooltip" => __("Used only when a feature is created without an explicit status.", "projectpress"),
                                ],
                            ); ?>
						</th>
						<td>
							<?php echo FormFieldHelper::bootstrap_select(
                                "projectpress_work[default_feature_status]", 
                                [
                                    "id" => "projectpress-work-default_feature_status",
                                    "data" => $options["default_feature_status"],
                                    "selected" => (string) ($values["default_feature_status"] ?? ""),
                                    "live_search" => true,
                                    "dropup_auto" => true,
                                    "container" => "body",
                                    "size" => 8,
                                    "width" => "100%",
                                    "disabled" => !$can_edit,
                                ]
                            ); ?>
						</td>
					</tr>
					<tr>
						<th scope="row">
							<?php echo FormFieldHelper::label(
                                "projectpress-work-default_story_status",
                                __("Default User Story Status", "projectpress"),
                                [
                                    "description" => __("The initial status assigned to newly created user stories.", "projectpress"),
                                    "tooltip" => __("Used only when a user story is created without an explicit status.", "projectpress"),
                                ],
                            ); ?>
						</th>
						<td>
							<?php echo FormFieldHelper::bootstrap_select(
                                "projectpress_work[default_story_status]", 
                                [
                                    "id" => "projectpress-work-default_story_status",
                                    "data" => $options["default_story_status"],
                                    "selected" => (string) ($values["default_story_status"] ?? ""),
                                    "live_search" => true,
                                    "dropup_auto" => true,
                                    "container" => "body",
                                    "size" => 8,
                                    "width" => "100%",
                                    "disabled" => !$can_edit,
                                ]
                            ); ?>
						</td>
					</tr>
				</tbody>
			</table>
			</div>
		</div>
		<?php if ($can_edit): ?>
			<div class="d-flex justify-content-end mt-4 pt-3 border-top">
				<?php echo FormFieldHelper::button(
                    FAHelper::icon("floppy-disk") . __("Save Work Settings", "projectpress"),
                    [
                        "type" => "submit",
                        "class" => "btn-primary",
                        "raw" => true,
                    ],
                ); ?>
			</div>
			</form>
		<?php endif; ?>
		<?php
    }
}
