<?php
/**
 * Global core resource API policy.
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

final class SettingsApi {
    public function render(array $values): void {
        $can_edit = current_user_can("manage_options") || current_user_can("projectpress_settings_api_edit"); ?>
		<?php if ($can_edit): ?>
			<form method="post" action="<?php echo esc_url(admin_url("admin-post.php")); ?>" class="projectpress-settings-form">
				<?php echo FormFieldHelper::input("action", "projectpress_save_api_settings", ["type" => "hidden"]); ?>
				<?php echo FormFieldHelper::input("projectpress_tab", "api", ["type" => "hidden"]); ?>
				<?php wp_nonce_field("projectpress_save_api_settings"); ?>
		<?php endif; ?>
		<div class="card border-0 shadow-sm">
			<div class="card-header bg-transparent border-bottom py-3">
				<div class="d-flex align-items-center gap-3">
					<span class="d-inline-flex align-items-center justify-content-center rounded-3 bg-primary-subtle text-primary p-3">
						<?php echo FAHelper::icon("code", ["aria-hidden" => "true"]); ?>
					</span>
					<div>
						<h2 class="h5 mb-1"><?php esc_html_e("Core Project Resource API", "projectpress"); ?></h2>
						<p class="text-secondary mb-0"><?php esc_html_e(
          "Authentication and project permissions remain required for API operations.",
          "projectpress",
      ); ?></p>
					</div>
				</div>
			</div>
			<div class="card-body p-0">
			<table class="form-table table align-middle mb-0" role="presentation">
				<tbody>
					<tr>
						<th scope="row"><?php echo FormFieldHelper::label(
          "projectpress-api-resources_enabled",
          __("Allow ProjectPress project-resource REST requests", "projectpress"),
          ["description" => __("Permits read access to registered ProjectPress resources.", "projectpress")],
      ); ?></th>
						<td><?php echo FormFieldHelper::switch("projectpress_api[resources_enabled]", "1", __("Enabled", "projectpress"), [
          "id" => "projectpress-api-resources_enabled",
          "checked" => !empty($values["resources_enabled"]),
          "disabled" => !$can_edit,
      ]); ?></td>
					</tr>
					<tr>
						<th scope="row"><?php echo FormFieldHelper::label(
          "projectpress-api-writes_enabled",
          __("Allow supported project-resource REST mutations", "projectpress"),
          ["description" => __("Permits supported create, update, and delete operations.", "projectpress")],
      ); ?></th>
						<td><?php echo FormFieldHelper::switch("projectpress_api[writes_enabled]", "1", __("Enabled", "projectpress"), [
          "id" => "projectpress-api-writes_enabled",
          "checked" => !empty($values["writes_enabled"]),
          "disabled" => !$can_edit,
      ]); ?></td>
					</tr>
				</tbody>
			</table>
			</div>
		</div>
		<?php if ($can_edit): ?>
			<div class="d-flex justify-content-end mt-4 pt-3 border-top">
				<?php echo FormFieldHelper::button(
        FAHelper::icon("floppy-disk", ["class" => "me-2", "aria-hidden" => "true"]) .
            __("Save API Settings", "projectpress"),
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
