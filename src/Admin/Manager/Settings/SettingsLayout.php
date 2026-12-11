<?php
/**
 * ProjectPress layout settings.
 *
 * @package ProjectPress
 * @subpackage Admin\Settings
 * @since 1.0.0
 */
namespace ProjectPress\Admin\Manager\Settings;

use ProjectPress\Includes\Functions\Helpers\FormFieldHelper;
use ProjectPress\Includes\Plugins\FontAwesome\Includes\Functions\Helpers\FAHelper;

if (!defined("ABSPATH")) {
    exit();
}

final class SettingsLayout {
    public function render(array $values, string $section = "general"): void {
        $can_edit = current_user_can("manage_options") || current_user_can("projectpress_settings_layout_edit"); ?>
		<?php if ($can_edit): ?>
			<form method="post" action="<?php echo esc_url(admin_url("admin-post.php")); ?>" class="projectpress-settings-form">
				<?php echo FormFieldHelper::input("action", "projectpress_save_layout_settings", ["type" => "hidden"]); ?>
				<?php echo FormFieldHelper::input("projectpress_tab", "layout", ["type" => "hidden"]); ?>
				<?php wp_nonce_field("projectpress_save_layout_settings"); ?>
		<?php endif; ?>
		<div class="card border-0 shadow-sm">
			<div class="card-header bg-transparent border-bottom py-3">
				<div class="d-flex align-items-center gap-3">
					<span class="d-inline-flex align-items-center justify-content-center rounded-3 bg-primary-subtle text-primary p-3">
						<?php echo FAHelper::icon("desktop", ["aria-hidden" => "true"]); ?>
					</span>
					<div>
						<h2 class="h5 mb-1"><?php esc_html_e("Layout & Presentation", "projectpress"); ?></h2>
						<p class="text-secondary mb-0"><?php esc_html_e("Set installation-wide presentation defaults.", "projectpress"); ?></p>
					</div>
				</div>
			</div>
			<div class="card-body p-0">
			<table class="form-table table align-middle mb-0" role="presentation">
				<tbody>
					<tr>
						<th scope="row">
                            <?php echo FormFieldHelper::label(
                                "projectpress-layout-workspace_compact_header",
                                __("Use compact project headers", "projectpress"),
                                ["description" => __("Reduce vertical space used by project workspace headers.", "projectpress")],
                            ); ?>
                        </th>
						<td>
                            <?php echo FormFieldHelper::switch(
                                "projectpress_layout[workspace_compact_header]",
                                "1",
                                __("Enabled", "projectpress"),
                                [
                                    "id" => "projectpress-layout-workspace_compact_header",
                                    "checked" => !empty($values["workspace_compact_header"]),
                                    "disabled" => !$can_edit,
                                ],
                            ); ?>
                        </td>
					</tr>
					<tr>
						<th scope="row">
                            <?php echo FormFieldHelper::label(
                                "projectpress-layout-workspace_show_activity",
                                __("Show project activity in workspaces", "projectpress"),
                                ["description" => __("Display project activity within individual workspaces.", "projectpress")],
                            ); ?>
                        </th>
						<td>
                            <?php echo FormFieldHelper::switch(
                                "projectpress_layout[workspace_show_activity]",
                                "1",
                                __("Enabled", "projectpress"),
                                [
                                    "id" => "projectpress-layout-workspace_show_activity",
                                    "checked" => !empty($values["workspace_show_activity"]),
                                    "disabled" => !$can_edit,
                                ],
                            ); ?>
                        </td>
					</tr>
					<tr>
						<th scope="row">
                            <?php echo FormFieldHelper::label(
                                "projectpress-layout-dashboard_show_summary",
                                __("Show the project summary on the dashboard", "projectpress"),
                                ["description" => __("Include the project summary in dashboard presentation.", "projectpress")],
                            ); ?>
                        </th>
						<td>
                            <?php echo FormFieldHelper::switch(
                                "projectpress_layout[dashboard_show_summary]",
                                "1",
                                __("Enabled", "projectpress"),
                                [
                                    "id" => "projectpress-layout-dashboard_show_summary",
                                    "checked" => !empty($values["dashboard_show_summary"]),
                                    "disabled" => !$can_edit,
                                ],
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
                    FAHelper::icon("floppy-disk") . __("Save Layout Settings", "projectpress"),
                    [
                        "type" => "submit", 
                        "class" => "btn-primary", 
                        "raw" => true
                    ],
                ); ?>
			</div>
			</form>
		<?php endif; ?>
		<?php
    }
}
