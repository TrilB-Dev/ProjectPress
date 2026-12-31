<?php
/**
 * Global authored-content defaults and attachment boundaries.
 *
 * @package ProjectPress
 * @subpackage Admin\Settings
 */
//prettier-ignore
namespace ProjectPress\Admin\Manager\Settings;
use ProjectPress\Includes\Functions\Helpers\FormFieldHelper;
use ProjectPress\Includes\Functions\Helpers\SanitizationHelper;
use ProjectPress\Includes\Plugins\FontAwesome\Includes\Functions\Helpers\FAHelper;
if (!defined("ABSPATH")) {
    exit();
}

final class SettingsClient {
    public function render(array $values): void {
        $can_edit = current_user_can("manage_options") || current_user_can("projectpress_settings_general_edit");
        $client_account_numbers_enabled = in_array(
            $values["client_account_numbers_enabled"] ?? true,
            [true, 1, "1"],
            true,
        );
        $client_account_number_format = SanitizationHelper::text(
            (string) ($values["client_account_number_format"] ?? "{prefix}-{number}"),
        );
        $client_account_number_prefix = SanitizationHelper::text(
            (string) ($values["client_account_number_prefix"] ?? "CLI"),
        );
        $client_account_number_start = max(1, absint($values["client_account_number_start"] ?? 1));
        $client_account_number_length = min(12, max(1, absint($values["client_account_number_length"] ?? 5)));
        $client_account_number_next = max(
            1,
            absint($values["client_account_number_next"] ?? $client_account_number_start),
        );
        $client_account_number_manual = in_array(
            $values["client_account_number_manual"] ?? false,
            [true, 1, "1"],
            true,
        );
        ?>	
		<?php if ($can_edit): ?>
			<form method="post" action="<?php echo esc_url(admin_url("admin-post.php")); ?>" class="projectpress-settings-form">
				<?php echo FormFieldHelper::input(
                    "action", 
                    "projectpress_save_general_settings", 
                    [
                        "type" => "hidden"
                    ]
                ); ?>
				<?php echo FormFieldHelper::input(
                    "projectpress_tab", 
                    "client", 
                    [
                        "type" => "hidden"
                    ]
                ); ?>
				<?php wp_nonce_field("projectpress_save_general_settings"); ?>
		<?php endif; ?>
		<div class="card border-0 shadow-sm">
			<div class="card-header bg-transparent border-bottom py-3">
				<div class="d-flex align-items-center gap-3">
					<span class="d-inline-flex align-items-center justify-content-center rounded-3 bg-primary-subtle text-primary p-3">
						<?php echo FAHelper::icon("folder-open", ["aria-hidden" => "true"]); ?>
					</span>
					<div>
						<h2 class="h5 mb-1">
                            <?php esc_html_e("Client Settings", "projectpress"); ?>
                        </h2>
						<p class="text-secondary mb-0">
                            <?php esc_html_e( "Configure client account settings for ProjectPress.", "projectpress" ); ?>
                        </p>
					</div>
				</div>
			</div>
			<div class="card-body p-0">
			<table class="form-table table align-middle mb-0" role="presentation">
				<tbody>
					<tr>
						<th colspan="2">
							<h4><?php esc_html_e("Client Account Numbers", "projectpress"); ?></h4>
							<p class="text-secondary mb-0">
								<?php esc_html_e( "Configure how account numbers are generated and assigned to clients.","projectpress"); ?>
							</p>
						</th>
					</tr>
					<tr data-client-account-setting>
						<th scope="row">
							<?php echo FormFieldHelper::label(
								"projectpress-client-account-enabled",
								__("Enable Client Account Numbers", "projectpress"),
								[
									"description" => __(
										"Automatically assign a unique account number when a new client is created.",
										"projectpress",
									),
									"tooltip" => __(
										"When enabled, ProjectPress generates a client account number using the configured format and numbering rules.",
										"projectpress",
									),
								],
							); ?>
						</th>
						<td>
							<input type="hidden" name="projectpress_general[client_account_numbers_enabled]" value="0" />
							<?php echo FormFieldHelper::switch(
								"projectpress_general[client_account_numbers_enabled]",
								"1",
								__("Enabled", "projectpress"),
								[
									"id" => "projectpress-client-account-enabled",
									"checked" => $client_account_numbers_enabled,
									"disabled" => !$can_edit,
								],
							); ?>
						</td>
					</tr>
					<tr data-client-account-generated>
						<th scope="row">
							<?php echo FormFieldHelper::label(
								"projectpress-client-account-format", 
								__("Account Number Format", "projectpress"), 
								[
									"description" => __(
										"Available placeholders: {prefix}, {number}, {year}, {year_short}, {month}, {day}.",
										"projectpress",
									),
									"tooltip" => __("The format must contain {number}. Unsupported placeholders are invalid.", "projectpress"),
								]
							); ?>
						</th>
						<td>
							<?php echo FormFieldHelper::text_input(
								"projectpress_general[client_account_number_format]",
								$client_account_number_format,
								[
									"id" => "projectpress-client-account-format",
									"placeholder" => "{prefix}-{number}",
									"class" => "w-100",
									"disabled" => !$can_edit || !$client_account_numbers_enabled,
								],
							); ?>
						</td>
					</tr>
					<tr data-client-account-generated>
						<th scope="row">
							<?php echo FormFieldHelper::label("projectpress-client-account-prefix", __("Account Number Prefix", "projectpress"), 
							[
								"description" => __("Text used for the {prefix} placeholder.", "projectpress"),
								"tooltip" => __("Prefix changes apply only to new client account numbers.", "projectpress"),
								]
							); ?>
						</th>
						<td>
							<?php echo FormFieldHelper::text_input(
								"projectpress_general[client_account_number_prefix]",
								$client_account_number_prefix,
								[
									"id" => "projectpress-client-account-prefix",
									"placeholder" => "CLI",
									"class" => "w-100",
									"disabled" => !$can_edit || !$client_account_numbers_enabled,
								],
							); ?>
							<small class="text-secondary d-block mt-1" data-client-account-prefix-status></small>
						</td>
					</tr>
					<tr data-client-account-generated>
						<th scope="row">
							<?php echo FormFieldHelper::label(
								"projectpress-client-account-start", 
								__("Starting Number", "projectpress"), 
								[
									"description" => __("Set the first sequential number used when numbering begins.", "projectpress"),
									"tooltip" => __(
										"Once client numbers have started, changing this value does not renumber existing clients.",
										"projectpress",
									),
								]
							); ?>
						</th>
						<td>
							<?php echo FormFieldHelper::input(
								"projectpress_general[client_account_number_start]",
								(string) $client_account_number_start,
								[
									"id" => "projectpress-client-account-start",
									"type" => "number",
									"min" => 1,
									"class" => "w-100",
									"disabled" => !$can_edit || !$client_account_numbers_enabled,
								],
							); ?>
						</td>
					</tr>
					<tr data-client-account-generated>
						<th scope="row">
							<?php echo FormFieldHelper::label(
								"projectpress-client-account-length", 
								__("Number Length", "projectpress"), 
								[
									"description" => __("Minimum number of digits used for the sequential number.", "projectpress"),
									"tooltip" => __(
										"Leading zeroes are added automatically. The number can exceed this length naturally.",
										"projectpress",
									),
								]
							); ?>
						</th>
						<td>
							<?php echo FormFieldHelper::input(
								"projectpress_general[client_account_number_length]",
								(string) $client_account_number_length,
								[
									"id" => "projectpress-client-account-length",
									"type" => "number",
									"min" => 1,
									"max" => 12,
									"class" => "w-100",
									"disabled" => !$can_edit || !$client_account_numbers_enabled,
								],
							); ?>
						</td>
					</tr>
					<tr data-client-account-generated>
						<th scope="row">
							<?php echo FormFieldHelper::label(
								"projectpress-client-account-next", 
								__("Next Account Number", "projectpress"), 
								[
									"description" => __("Shows the next sequential number that will be used.", "projectpress"),
								]
							); ?>
						</th>
						<td>
							<div class="d-flex align-items-center gap-2">
								<?php echo FormFieldHelper::input(
									"projectpress_general[client_account_number_next]",
									(string) $client_account_number_next,
									[
										"id" => "projectpress-client-account-next",
										"type" => "number",
										"min" => 1,
										"class" => "w-auto",
										"disabled" => true,
									],
								); ?>
								<button type="button" class="btn btn-outline-primary" data-bs-toggle="modal" data-bs-target="#projectpress-client-account-sequence-modal">
									<?php esc_html_e("Change Sequence", "projectpress"); ?>
								</button>
							</div>
						</td>
					</tr>
					<tr data-client-account-setting>
						<th scope="row">
							<?php echo FormFieldHelper::label(
								"projectpress-client-account-manual",
								__("Allow Manual Account Numbers", "projectpress"),
								[
									"description" => __(
										"Allow administrators to manually specify or change a client account number.",
										"projectpress",
									),
									"tooltip" => __(
										"Manual values must remain unique. They do not advance the automatic sequence.",
										"projectpress",
									),
								],
							); ?>
						</th>
						<td>
							<input type="hidden" name="projectpress_general[client_account_number_manual]" value="0" />
							<?php echo FormFieldHelper::switch(
									"projectpress_general[client_account_number_manual]",
									"1",
									__("Allow Manual Account Numbers", "projectpress"),
									[
										"id" => "projectpress-client-account-manual",
										"checked" => $client_account_number_manual,
										"disabled" => !$can_edit,
									],
								); ?>
						</td>
					</tr>
					<tr data-client-account-generated>
						<th scope="row">
							<?php echo FormFieldHelper::label(
								"projectpress-client-account-preview",
								__("Account Number Preview", "projectpress"),
							); ?>
						</th>
						<td>
							<div class="alert alert-info mb-0" role="status">
								<span class="d-block fw-semibold"><?php esc_html_e("Next client account number", "projectpress"); ?></span>
								<code class="fs-5" data-client-account-preview><?php echo esc_html(""); ?></code>
							</div>
						</td>
					</tr>
				</tbody>
			</table>
			</div>
		</div>
		<?php if ($can_edit): ?>
			<div class="d-flex justify-content-end mt-4 pt-3 border-top">
				<?php echo FormFieldHelper::button(
                    FAHelper::icon("floppy-disk") . __("Save Client Settings", "projectpress"), 
                    [
                        "type" => "submit",
                        "class" => "btn-primary",
                        "raw" => true,
                    ]
                ); ?>
			</div>
			</form>
		<?php endif; ?>
		<div class="modal fade" id="projectpress-client-account-sequence-modal" tabindex="-1" aria-hidden="true">
			<div class="modal-dialog modal-dialog-centered">
				<div class="modal-content">
					<form method="post" action="<?php echo esc_url(admin_url("admin-post.php")); ?>">
						<div class="modal-header">
							<h5 class="modal-title"><?php esc_html_e("Change Client Account Sequence", "projectpress"); ?></h5>
							<button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="<?php esc_attr_e("Close", "projectpress"); ?>"></button>
						</div>
						<div class="modal-body">
							<?php echo FormFieldHelper::input("action", "projectpress_client_account_sequence_save", ["type" => "hidden"]); ?>
							<?php echo FormFieldHelper::input("projectpress_tab", "client", ["type" => "hidden"]); ?>
							<?php wp_nonce_field("projectpress_client_account_sequence_save"); ?>
							<?php echo FormFieldHelper::label(
								"projectpress-client-account-sequence-next",
								__("Next Sequence Number", "projectpress"),
								[
									"description" => __("Changing the sequence could affect future account numbers and cannot create duplicates.", "projectpress"),
									"tooltip" => __("The value must be positive and the generated account number must not already exist.", "projectpress"),
								],
							); ?>
							<?php echo FormFieldHelper::input(
								"client_account_number_next",
								(string) $client_account_number_next,
								[
									"id" => "projectpress-client-account-sequence-next",
									"type" => "number",
									"min" => 1,
									"class" => "w-100",
									"disabled" => !$can_edit,
								],
							); ?>
						</div>
						<div class="modal-footer">
							<?php echo FormFieldHelper::button(
								__("Cancel", "projectpress"),
								["type" => "button", "class" => "btn-outline-secondary", "data-bs-dismiss" => "modal"],
							); ?>
							<?php echo FormFieldHelper::button(
								__("Change Sequence", "projectpress"),
								["type" => "submit", "class" => "btn-primary", "disabled" => !$can_edit],
							); ?>
						</div>
					</form>
				</div>
			</div>
		</div>
		<?php
    }
}
