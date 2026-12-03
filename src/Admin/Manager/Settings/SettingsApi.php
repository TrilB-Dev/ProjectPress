<?php
/**
 * Global core resource API policy.
 *
 * @package ProjectPress
 * @subpackage Admin\Settings
 */
namespace ProjectPress\Admin\Manager\Settings;
use ProjectPress\Includes\Functions\Helpers\FormFieldHelper;
if (!defined("ABSPATH")) {
    exit();
}

final class SettingsApi {
    public function render(array $values): void {
        $can_edit = current_user_can("manage_options") || current_user_can("projectpress_settings_api_edit");
        $fields = [
            "resources_enabled" => __("Allow ProjectPress project-resource REST requests", "projectpress"),
            "writes_enabled" => __("Allow supported project-resource REST mutations", "projectpress"),
        ];
        ?>
		<?php if ($can_edit): ?>
			<form method="post" action="<?php echo esc_url(admin_url("admin-post.php")); ?>" class="projectpress-settings-form">
				<input type="hidden" name="action" value="projectpress_save_api_settings" />
				<?php wp_nonce_field("projectpress_save_api_settings"); ?>
		<?php endif; ?>
		<div class="card border-0 shadow-sm">
			<div class="card-header bg-transparent border-bottom py-3">
				<h2 class="h5 mb-1"><?php esc_html_e("Core Project Resource API", "projectpress"); ?></h2>
				<p class="text-secondary mb-0"><?php esc_html_e(
        "Authentication and project permissions remain required for API operations.",
        "projectpress",
    ); ?></p>
			</div>
			<table class="form-table table align-middle mb-0" role="presentation">
				<tbody>
					<?php foreach ($fields as $key => $label): ?>
						<tr>
							<th scope="row"><?php echo esc_html($label); ?></th>
							<td>
								<?php echo FormFieldHelper::switch("projectpress_api[" . $key . "]", "1", __("Enabled", "projectpress"), [
            "id" => "projectpress-api-" . $key,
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
        '<i class="fa-solid fa-floppy-disk me-2" aria-hidden="true"></i>' . __("Save API Settings", "projectpress"),
        ["type" => "submit", "class" => "btn-primary", "raw" => true],
    ); ?>
			</div>
			</form>
		<?php endif; ?>
		<?php
    }
}
