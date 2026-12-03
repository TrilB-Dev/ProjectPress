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

if (!defined("ABSPATH")) {
    exit();
}

final class SettingsAccess {
    public function render(array $values): void {
        $can_edit = current_user_can("manage_options");
        $registry = wp_roles();
        $role_options = [];
        foreach ($registry->roles as $role_slug => $role_data) {
            if ("administrator" === $role_slug) {
                continue;
            }
            $role_options[$role_slug] = $role_data["name"];
        }
        $capabilities = Roles::settings_capabilities();
        ?>
		<?php if ($can_edit): ?>
			<form method="post" action="<?php echo esc_url(admin_url("admin-post.php")); ?>" class="projectpress-settings-form">
				<input type="hidden" name="action" value="projectpress_save_access_settings" />
				<?php wp_nonce_field("projectpress_save_access_settings"); ?>
		<?php endif; ?>
		<div class="card border-0 shadow-sm">
			<div class="card-header bg-transparent border-bottom py-3">
				<h2 class="h5 mb-1"><?php esc_html_e("Settings Access Grants", "projectpress"); ?></h2>
				<p class="text-secondary mb-0"><?php esc_html_e(
        "Grant section-specific settings capabilities to trusted WordPress roles.",
        "projectpress",
    ); ?></p>
			</div>
			<div class="list-group list-group-flush">
				<?php foreach ($capabilities as $capability => $definition): ?>
					<div class="list-group-item p-4">
						<div class="row g-3 align-items-start">
							<div class="col-12 col-lg-5">
								<h3 class="h6 mb-1"><?php echo esc_html($definition["label"]); ?></h3>
								<p class="text-secondary mb-0"><?php echo esc_html($definition["description"]); ?></p>
							</div>
							<div class="col-12 col-lg-7">
								<?php
        $selected = [];
        foreach ($role_options as $role_slug => $role_label) {
            $role = get_role($role_slug);
            if ($role && $role->has_cap($capability)) {
                $selected[] = $role_slug;
            }
        }
        echo FormFieldHelper::bootstrap_multiselect("projectpress_access[" . $capability . "]", [
            "id" => "projectpress-access-" . sanitize_key($capability),
            "data" => array_map(
                static fn(string $label, string $slug): array => [
                    "value" => $slug,
                    "label" => $label,
                ],
                array_values($role_options),
                array_keys($role_options),
            ),
            "selected" => $selected,
            "width" => "100%",
            "disabled" => !$can_edit,
        ]);
        ?>
							</div>
						</div>
					</div>
				<?php endforeach; ?>
			</div>
		</div>
		<?php if ($can_edit): ?>
			<div class="d-flex justify-content-end mt-4 pt-3 border-top">
				<?php echo FormFieldHelper::button(
        '<i class="fa-solid fa-floppy-disk me-2" aria-hidden="true"></i>' . __("Save Access Grants", "projectpress"),
        ["type" => "submit", "class" => "btn-primary", "raw" => true],
    ); ?>
			</div>
			</form>
		<?php endif; ?>
		<?php
    }
}
