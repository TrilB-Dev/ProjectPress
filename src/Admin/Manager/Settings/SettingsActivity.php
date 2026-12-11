<?php
/**
 * ProjectPress activity settings.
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

final class SettingsActivity {
    public function render(array $values): void {
        $can_edit = current_user_can("manage_options") || current_user_can("projectpress_settings_activity_edit"); ?>
		<?php if ($can_edit): ?>
			<form method="post" action="<?php echo esc_url(admin_url("admin-post.php")); ?>" class="projectpress-settings-form">
				<?php echo FormFieldHelper::input("action", "projectpress_save_activity_settings", ["type" => "hidden"]); ?>
				<?php echo FormFieldHelper::input("projectpress_tab", "activity", ["type" => "hidden"]); ?>
				<?php wp_nonce_field("projectpress_save_activity_settings"); ?>
		<?php endif; ?>
		<div class="card border-0 shadow-sm">
			<div class="card-header bg-transparent border-bottom py-3">
				<div class="d-flex align-items-center gap-3">
					<span class="d-inline-flex align-items-center justify-content-center rounded-3 bg-primary-subtle text-primary p-3">
						<?php echo FAHelper::icon("clock-rotate-left", ["aria-hidden" => "true"]); ?>
					</span>
					<div>
						<h2 class="h5 mb-1"><?php esc_html_e("Project Activity", "projectpress"); ?></h2>
						<p class="text-secondary mb-0"><?php esc_html_e("Control canonical project activity recording.", "projectpress"); ?></p>
					</div>
				</div>
			</div>
			<div class="card-body p-0">
			<table class="form-table table align-middle mb-0" role="presentation">
				<tbody>
					<tr>
						<th scope="row"><?php echo FormFieldHelper::label(
          "projectpress-activity-enabled",
          __("Record activity", "projectpress"),
          ["description" => __("Activity records support timelines, auditing and reporting.", "projectpress")],
      ); ?></th>
						<td>
							<?php echo FormFieldHelper::switch(
           "projectpress_activity[enabled]",
           "1",
           __("Record project activity", "projectpress"),
           [
               "id" => "projectpress-activity-enabled",
               "checked" => !empty($values["enabled"]),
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
        FAHelper::icon("floppy-disk", ["class" => "me-2", "aria-hidden" => "true"]) .
            __("Save Activity Settings", "projectpress"),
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
