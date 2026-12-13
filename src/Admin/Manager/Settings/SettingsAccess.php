<?php
/**
 * ProjectPress access settings.
 *
 * @package ProjectPress
 * @subpackage Admin\Settings
 * @since 1.0.0
 */
namespace ProjectPress\Admin\Manager\Settings;

use ProjectPress\Includes\Core\Roles;
use ProjectPress\Includes\Functions\Helpers\FormFieldHelper;
use ProjectPress\Includes\Plugins\FontAwesome\Includes\Functions\Helpers\FAHelper;

if (!defined("ABSPATH")) {
    exit();
}

final class SettingsAccess {
    public function render(array $values): void {
        $can_edit = current_user_can("manage_options");
        $registry = wp_roles();
        $role_options = array_filter(
            array_map(
                static fn(array $role_data): string => (string) ($role_data["name"] ?? ""),
                array_diff_key($registry->roles, ["administrator" => true]),
            ),
        );
        $capabilities = Roles::settings_capabilities();
        $role_data = array_map(
            static fn(string $label, string $slug): array => [
                "value" => $slug,
                "label" => $label,
            ],
            array_values($role_options),
            array_keys($role_options),
        );
        $render_grant_row = static function (string $capability, array $definition) use (
            $can_edit,
            $role_options,
            $role_data,
        ): void {
            $selected = array_keys(
                array_filter(
                    $role_options,
                    static function (string $role_label, string $role_slug) use ($capability): bool {
                        $role = get_role($role_slug);
                        return (bool) ($role && $role->has_cap($capability));
                    },
                    ARRAY_FILTER_USE_BOTH,
                ),
            ); ?>
            <tr>
                <th scope="row">
                    <?php echo FormFieldHelper::label(
                        "projectpress-access-" . sanitize_key($capability),
                        $definition["label"],
                        ["description" => $definition["description"]],
                    ); ?>
                </th>
                <td>
                    <?php echo FormFieldHelper::bootstrap_multiselect("projectpress_access[" . $capability . "]", [
                        "id" => "projectpress-access-" . sanitize_key($capability),
                        "data" => $role_data,
                        "selected" => $selected,
                        "live_search" => true,
                        "dropup_auto" => true,
                        "container" => "body",
                        "size" => 8,
                        "width" => "100%",
                        "disabled" => !$can_edit,
                    ]); ?>
                </td>
            </tr>
            <?php
        };
        ?>
		<?php if ($can_edit): ?>
			<form method="post" action="<?php echo esc_url(admin_url("admin-post.php")); ?>" class="projectpress-settings-form">
				<?php echo FormFieldHelper::input("action", "projectpress_save_access_settings", ["type" => "hidden"]); ?>
				<?php echo FormFieldHelper::input("projectpress_tab", "access", ["type" => "hidden"]); ?>
				<?php wp_nonce_field("projectpress_save_access_settings"); ?>
		<?php endif; ?>
		<div class="card border-0 shadow-sm">
			<div class="card-header bg-transparent border-bottom py-3">
				<div class="d-flex align-items-center gap-3">
					<span class="d-inline-flex align-items-center justify-content-center rounded-3 bg-primary-subtle text-primary p-3">
						<?php echo FAHelper::icon("user-shield", ["aria-hidden" => "true"]); ?>
					</span>
					<div>
						<h2 class="h5 mb-1"><?php esc_html_e("Settings Access Grants", "projectpress"); ?></h2>
						<p class="text-secondary mb-0"><?php esc_html_e(
          "Grant section-specific settings capabilities to trusted WordPress roles.",
          "projectpress",
      ); ?></p>
					</div>
				</div>
			</div>
			<div class="card-body p-0">
			<table class="form-table table align-middle mb-0" role="presentation">
				<tbody>
				<?php $render_grant_row("projectpress_admin_view", $capabilities["projectpress_admin_view"]); ?>
				<?php $render_grant_row("projectpress_dashboard_view", $capabilities["projectpress_dashboard_view"]); ?>
				<?php $render_grant_row("projectpress_projects_view", $capabilities["projectpress_projects_view"]); ?>
				<?php $render_grant_row("projectpress_projects_create", $capabilities["projectpress_projects_create"]); ?>
				<?php $render_grant_row("projectpress_projects_edit", $capabilities["projectpress_projects_edit"]); ?>
				<?php $render_grant_row("projectpress_projects_edit_others", $capabilities["projectpress_projects_edit_others"]); ?>
				<?php $render_grant_row("projectpress_projects_delete", $capabilities["projectpress_projects_delete"]); ?>
				<?php $render_grant_row("projectpress_projects_taxonomies", $capabilities["projectpress_projects_taxonomies"]); ?>
				<?php $render_grant_row("projectpress_teams_view", $capabilities["projectpress_teams_view"]); ?>
				<?php $render_grant_row("projectpress_teams_manage", $capabilities["projectpress_teams_manage"]); ?>
				<?php $render_grant_row("projectpress_fields_view", $capabilities["projectpress_fields_view"]); ?>
				<?php $render_grant_row("projectpress_fields_manage", $capabilities["projectpress_fields_manage"]); ?>
				<?php $render_grant_row("projectpress_settings_general_view", $capabilities["projectpress_settings_general_view"]); ?>
				<?php $render_grant_row("projectpress_settings_general_edit", $capabilities["projectpress_settings_general_edit"]); ?>
				<?php $render_grant_row("projectpress_settings_projects_view", $capabilities["projectpress_settings_projects_view"]); ?>
				<?php $render_grant_row("projectpress_settings_projects_edit", $capabilities["projectpress_settings_projects_edit"]); ?>
				<?php $render_grant_row("projectpress_settings_work_view", $capabilities["projectpress_settings_work_view"]); ?>
				<?php $render_grant_row("projectpress_settings_work_edit", $capabilities["projectpress_settings_work_edit"]); ?>
				<?php $render_grant_row("projectpress_settings_finance_view", $capabilities["projectpress_settings_finance_view"]); ?>
				<?php $render_grant_row("projectpress_settings_finance_edit", $capabilities["projectpress_settings_finance_edit"]); ?>
				<?php $render_grant_row("projectpress_settings_layout_view", $capabilities["projectpress_settings_layout_view"]); ?>
				<?php $render_grant_row("projectpress_settings_layout_edit", $capabilities["projectpress_settings_layout_edit"]); ?>
				<?php $render_grant_row("projectpress_settings_access_view", $capabilities["projectpress_settings_access_view"]); ?>
				<?php $render_grant_row("projectpress_settings_access_edit", $capabilities["projectpress_settings_access_edit"]); ?>
				<?php $render_grant_row(
        "projectpress_settings_notifications_view",
        $capabilities["projectpress_settings_notifications_view"],
    ); ?>
				<?php $render_grant_row(
        "projectpress_settings_notifications_edit",
        $capabilities["projectpress_settings_notifications_edit"],
    ); ?>
				<?php $render_grant_row("projectpress_settings_activity_view", $capabilities["projectpress_settings_activity_view"]); ?>
				<?php $render_grant_row("projectpress_settings_activity_edit", $capabilities["projectpress_settings_activity_edit"]); ?>
				<?php $render_grant_row("projectpress_settings_tools_view", $capabilities["projectpress_settings_tools_view"]); ?>
				<?php $render_grant_row("projectpress_settings_tools_edit", $capabilities["projectpress_settings_tools_edit"]); ?>
				<?php $render_grant_row("projectpress_settings_content_view", $capabilities["projectpress_settings_content_view"]); ?>
				<?php $render_grant_row("projectpress_settings_content_edit", $capabilities["projectpress_settings_content_edit"]); ?>
				<?php $render_grant_row(
        "projectpress_settings_reporting_view",
        $capabilities["projectpress_settings_reporting_view"],
    ); ?>
				<?php $render_grant_row(
        "projectpress_settings_reporting_edit",
        $capabilities["projectpress_settings_reporting_edit"],
    ); ?>
				<?php $render_grant_row("projectpress_settings_api_view", $capabilities["projectpress_settings_api_view"]); ?>
				<?php $render_grant_row("projectpress_settings_api_edit", $capabilities["projectpress_settings_api_edit"]); ?>
				<?php $render_grant_row("projectpress_settings_data_view", $capabilities["projectpress_settings_data_view"]); ?>
				<?php $render_grant_row("projectpress_settings_data_edit", $capabilities["projectpress_settings_data_edit"]); ?>
				</tbody>
			</table>
			</div>
		</div>
		<?php if ($can_edit): ?>
			<div class="d-flex justify-content-end mt-4 pt-3 border-top">
				<?php echo FormFieldHelper::button(
        FAHelper::icon("floppy-disk", ["class" => "me-2", "aria-hidden" => "true"]) .
            __("Save Access Grants", "projectpress"),
        ["type" => "submit", "class" => "btn-primary", "raw" => true],
    ); ?>
			</div>
			</form>
		<?php endif; ?>
		<?php
    }
}
