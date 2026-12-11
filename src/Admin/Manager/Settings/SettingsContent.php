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
use ProjectPress\Includes\Project\Collaboration\ContentRepository;
use ProjectPress\Includes\Plugins\FontAwesome\Includes\Functions\Helpers\FAHelper;
if (!defined("ABSPATH")) {
    exit();
}

final class SettingsContent {
    public function render(array $values): void {
        $can_edit = current_user_can("manage_options") || current_user_can("projectpress_settings_content_edit"); ?>
		<?php if ($can_edit): ?>
			<form method="post" action="<?php echo esc_url(admin_url("admin-post.php")); ?>" class="projectpress-settings-form">
				<?php echo FormFieldHelper::input(
                    "action", 
                    "projectpress_save_content_settings", 
                    [
                        "type" => "hidden"
                    ]
                ); ?>
				<?php echo FormFieldHelper::input(
                    "projectpress_tab", 
                    "content", 
                    [
                        "type" => "hidden"
                    ]
                ); ?>
				<?php wp_nonce_field("projectpress_save_content_settings"); ?>
		<?php endif; ?>
		<div class="card border-0 shadow-sm">
			<div class="card-header bg-transparent border-bottom py-3">
				<div class="d-flex align-items-center gap-3">
					<span class="d-inline-flex align-items-center justify-content-center rounded-3 bg-primary-subtle text-primary p-3">
						<?php echo FAHelper::icon("folder-open", ["aria-hidden" => "true"]); ?>
					</span>
					<div>
						<h2 class="h5 mb-1">
                            <?php esc_html_e("Files & Content", "projectpress"); ?>
                        </h2>
						<p class="text-secondary mb-0">
                            <?php esc_html_e( "Set publication defaults for post-based ProjectPress content.", "projectpress" ); ?>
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
                                "projectpress-content-discussion_publication_state",
                                __("Default Discussion Publication State", "projectpress"),
                                [
                                    "description" => __( "The initial publication state for newly created discussions.", "projectpress" ),
                                    "tooltip" => __( "Existing discussions remain unchanged.", "projectpress"),
                                ],
                            ); ?>
                        </th>
						<td>
                            <?php echo FormFieldHelper::bootstrap_select(
                                "projectpress_content[discussion_publication_state]",
                                [
                                    "id" => "projectpress-content-discussion_publication_state",
                                    "data" => ContentRepository::publication_states(),
                                    "selected" => (string) ($values["discussion_publication_state"] ?? ""),
                                    "live_search" => true,
                                    "dropup_auto" => true,
                                    "container" => "body",
                                    "size" => 8,
                                    "width" => "100%",
                                    "disabled" => !$can_edit,
                                ],
                            ); ?>
                        </td>
					</tr>
					<tr>
						<th scope="row">
                            <?php echo FormFieldHelper::label(
                                "projectpress-content-note_publication_state",
                                __("Default Note Publication State", "projectpress"),
                                [
                                    "description" => __(
                                        "The initial publication state for newly created notes.",
                                        "projectpress",
                                    ),
                                    "tooltip" => __("Existing notes remain unchanged.", "projectpress"),
                                ],
                            ); ?>
                        </th>
						<td>
                            <?php echo FormFieldHelper::bootstrap_select(
                                "projectpress_content[note_publication_state]",
                                [
                                    "id" => "projectpress-content-note_publication_state",
                                    "data" => ContentRepository::publication_states(),
                                    "selected" => (string) ($values["note_publication_state"] ?? ""),
                                    "live_search" => true,
                                    "dropup_auto" => true,
                                    "container" => "body",
                                    "size" => 8,
                                    "width" => "100%",
                                    "disabled" => !$can_edit,
                                ],
                            ); ?>
                        </td>
					</tr>
					<tr>
						<th scope="row">
                            <?php echo FormFieldHelper::label(
                                "projectpress-content-document_publication_state",
                                __("Default Document Publication State", "projectpress"),
                                [
                                    "description" => __(
                                        "The initial publication state for newly created documents.",
                                        "projectpress",
                                    ),
                                    "tooltip" => __("Existing documents remain unchanged.", "projectpress"),
                                ],
                            ); ?>
                        </th>
						<td>
                            <?php echo FormFieldHelper::bootstrap_select(
                                "projectpress_content[document_publication_state]",
                                [
                                    "id" => "projectpress-content-document_publication_state",
                                    "data" => ContentRepository::publication_states(),
                                    "selected" => (string) ($values["document_publication_state"] ?? ""),
                                    "live_search" => true,
                                    "dropup_auto" => true,
                                    "container" => "body",
                                    "size" => 8,
                                    "width" => "100%",
                                    "disabled" => !$can_edit,
                                ],
                            ); ?>
                        </td>
					</tr>
					<tr>
						<th scope="row">
							<?php echo FormFieldHelper::label(
                                "", 
                                __("Attachment Policy", "projectpress"), 
                                [
                                    "description" => __("WordPress media ownership and upload limits remain in effect.", "projectpress"),
                                ]
                            ); ?>
						</th>
						<td>
							<p class="text-secondary mb-0">
								<?php esc_html_e( "WordPress upload limits and media ownership apply. Project attachment scope is enforced separately.", "projectpress" ); ?>
							</p>
						</td>
					</tr>
				</tbody>
			</table>
			</div>
		</div>
		<?php if ($can_edit): ?>
			<div class="d-flex justify-content-end mt-4 pt-3 border-top">
				<?php echo FormFieldHelper::button(
                    FAHelper::icon("floppy-disk") . __("Save Content Settings", "projectpress"), 
                    [
                        "type" => "submit",
                        "class" => "btn-primary",
                        "raw" => true,
                    ]
                ); ?>
			</div>
			</form>
		<?php endif; ?>
		<?php
    }
}
