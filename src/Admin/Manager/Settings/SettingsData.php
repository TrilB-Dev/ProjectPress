<?php
/**
 * Global retention policy availability.
 *
 * @package ProjectPress
 * @subpackage Admin\Settings
 */
namespace ProjectPress\Admin\Manager\Settings;
use ProjectPress\Includes\Functions\Helpers\FormFieldHelper;
if (!defined("ABSPATH")) {
    exit();
}

final class SettingsData {
    public function render(array $values): void {
        $can_edit = current_user_can("manage_options");
        $policies = [
            __("Automatic Cleanup", "projectpress") => __(
                "No automatic retention cleanup is implemented. Data is preserved.",
                "projectpress",
            ),
            __("Retention Periods", "projectpress") => __(
                "No retention periods are applied. Eligibility and periods must be explicitly defined before cleanup is enabled.",
                "projectpress",
            ),
            __("Uninstall Deletion", "projectpress") => __(
                "No uninstall deletion switch is offered until a verified policy consumer exists.",
                "projectpress",
            ),
        ];
        ?>
		<div class="card border-0 shadow-sm">
			<div class="card-header bg-transparent border-bottom py-3">
				<h2 class="h5 mb-1"><?php esc_html_e("Data & Retention", "projectpress"); ?></h2>
				<p class="text-secondary mb-0"><?php esc_html_e(
        "Review current data lifecycle safeguards. This page does not perform deletion.",
        "projectpress",
    ); ?></p>
			</div>
			<table class="form-table table align-middle mb-0" role="presentation">
				<tbody>
					<?php foreach ($policies as $label => $description): ?>
						<tr>
							<th scope="row"><?php echo esc_html($label); ?></th>
							<td><span class="text-secondary"><?php echo esc_html($description); ?></span></td>
						</tr>
					<?php endforeach; ?>
				</tbody>
			</table>
		</div>
		<?php
    }
}
