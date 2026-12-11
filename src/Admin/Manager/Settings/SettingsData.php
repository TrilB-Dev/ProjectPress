<?php
/**
 * Global retention policy availability.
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

final class SettingsData {
    /**
     * Renders the data and retention settings page.
     *
     * @param array $values The current settings values.
     * @return void
     * @since 1.0.0
     */
    public function render(array $values): void {
        $can_edit = current_user_can("manage_options"); ?>
		<div class="card border-0 shadow-sm">
			<div class="card-header bg-transparent border-bottom py-3">
				<div class="d-flex align-items-center gap-3">
					<span class="d-inline-flex align-items-center justify-content-center rounded-3 bg-primary-subtle text-primary p-3">
						<?php echo FAHelper::icon("database"); ?>
					</span>
					<div>
						<h2 class="h5 mb-1">
                            <?php esc_html_e("Data & Retention", "projectpress"); ?>
                        </h2>
						<p class="text-secondary mb-0">
                            <?php esc_html_e(
                                "Review current data lifecycle safeguards. This page does not perform deletion.",
                                "projectpress",
                            ); ?>
                        </p>
					</div>
				</div>
			</div>
			<div class="card-body p-0">
			<table class="form-table table align-middle mb-0" role="presentation">
				<tbody>
					<tr>
						<th scope="row">
                            <?php esc_html_e("Automatic Cleanup", "projectpress"); ?>
                        </th>
						<td>
                            <span class="text-secondary">
                                <?php esc_html_e(
                                    "No automatic retention cleanup is implemented. Data is preserved.",
                                    "projectpress",
                                ); ?>
                            </span>
                        </td>
					</tr>
					<tr>
						<th scope="row">
                            <?php esc_html_e("Retention Periods", "projectpress"); ?>
                        </th>
						<td>
                            <span class="text-secondary">
                                <?php esc_html_e(
                                    "No retention periods are applied. Eligibility and periods must be explicitly defined before cleanup is enabled.",
                                    "projectpress",
                                ); ?>
                            </span>
                        </td>
					</tr>
					<tr>
						<th scope="row">
                            <?php esc_html_e("Uninstall Deletion", "projectpress"); ?></th>
						<td>
                            <span class="text-secondary">
                                <?php esc_html_e(
                                    "No uninstall deletion switch is offered until a verified policy consumer exists.",
                                    "projectpress",
                                ); ?>
                            </span>
                        </td>
					</tr>
				</tbody>
			</table>
			</div>
		</div>
		<?php
    }
}
