<?php
/**
 * Global report presentation defaults.
 *
 * @package ProjectPress
 * @subpackage Admin\Settings
 */
namespace ProjectPress\Admin\Manager\Settings;
use ProjectPress\Includes\Functions\Helpers\FormFieldHelper;
use ProjectPress\Includes\Plugins\FontAwesome\Includes\Functions\Helpers\FAHelper;
if (!defined("ABSPATH")) {
    exit();
}

final class SettingsReporting {
    /**
     * Render the reporting settings form.
     *
     * @param array $values Current settings values.
     * @return void
     * @since 1.0.0
     */
    public function render(array $values): void {
        $can_edit = current_user_can("manage_options") || current_user_can("projectpress_settings_reporting_edit"); ?>
		<?php if ($can_edit): ?>
			<form method="post" action="<?php echo esc_url(admin_url("admin-post.php")); ?>" class="projectpress-settings-form">
				<?php echo FormFieldHelper::input("action", "projectpress_save_reporting_settings", ["type" => "hidden"]); ?>
				<?php echo FormFieldHelper::input("projectpress_tab", "reporting", ["type" => "hidden"]); ?>
				<?php wp_nonce_field("projectpress_save_reporting_settings"); ?>
		<?php endif; ?>
		<div class="card border-0 shadow-sm">
			<div class="card-header bg-transparent border-bottom py-3">
				<div class="d-flex align-items-center gap-3">
					<span class="d-inline-flex align-items-center justify-content-center rounded-3 bg-primary-subtle text-primary p-3">
						<?php echo FAHelper::icon("chart-column"); ?>
					</span>
					<div>
						<h2 class="h5 mb-1">
							<?php esc_html_e("Global Reporting Defaults", "projectpress"); ?>
						</h2>
						<p class="text-secondary mb-0">
							<?php esc_html_e("Control report presentation only. Canonical project data remains authoritative.", "projectpress"); ?>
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
           "projectpress-reporting-show_totals",
           __("Show canonical record totals", "projectpress"),
           [
               "description" => __("Include totals calculated from canonical ProjectPress records.", "projectpress"),
           ],
       ); ?>
						</th>
						<td>
							<?php echo FormFieldHelper::switch("projectpress_reporting[show_totals]", "1", __("Enabled", "projectpress"), [
           "id" => "projectpress-reporting-show_totals",
           "checked" => !empty($values["show_totals"]),
           "disabled" => !$can_edit,
       ]); ?>
						</td>
					</tr>
					<tr>
						<th scope="row">
							<?php echo FormFieldHelper::label(
           "projectpress-reporting-show_status_breakdown",
           __("Show status breakdowns", "projectpress"),
           [
               "description" => __("Include project status breakdown data in reports.", "projectpress"),
           ],
       ); ?>
						</th>
						<td>
							<?php echo FormFieldHelper::switch(
           "projectpress_reporting[show_status_breakdown]",
           "1",
           __("Enabled", "projectpress"),
           [
               "id" => "projectpress-reporting-show_status_breakdown",
               "checked" => !empty($values["show_status_breakdown"]),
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
				<?php echo FormFieldHelper::button(FAHelper::icon("floppy-disk") . __("Save Reporting Settings", "projectpress"), [
        "type" => "submit",
        "class" => "btn-primary",
        "raw" => true,
    ]); ?>
			</div>
			</form>
		<?php endif; ?>
		<?php
    }
}
