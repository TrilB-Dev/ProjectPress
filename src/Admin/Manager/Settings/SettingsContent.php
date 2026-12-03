<?php
/**
 * Global authored-content defaults and attachment boundaries.
 *
 * @package ProjectPress
 * @subpackage Admin\Settings
 */
namespace ProjectPress\Admin\Manager\Settings;
use ProjectPress\Includes\Core\Defaults;
use ProjectPress\Includes\Functions\Helpers\FormFieldHelper;
if (!defined("ABSPATH")) {
    exit();
}

final class SettingsContent {
    public function render(array $values): void {
        $can_edit = current_user_can("manage_options") || current_user_can("projectpress_settings_content_edit");
        $fields = [
            "discussion_publication_state" => __("Default Discussion Publication State", "projectpress"),
            "note_publication_state" => __("Default Note Publication State", "projectpress"),
            "document_publication_state" => __("Default Document Publication State", "projectpress"),
        ];
        ?>
		<?php if ($can_edit): ?>
			<form method="post" action="<?php echo esc_url(admin_url("admin-post.php")); ?>" class="projectpress-settings-form">
				<input type="hidden" name="action" value="projectpress_save_content_settings" />
				<?php wp_nonce_field("projectpress_save_content_settings"); ?>
		<?php endif; ?>
		<div class="card border-0 shadow-sm">
			<div class="card-header bg-transparent border-bottom py-3">
				<h2 class="h5 mb-1"><?php esc_html_e("Files & Content", "projectpress"); ?></h2>
				<p class="text-secondary mb-0"><?php esc_html_e(
        "Set publication defaults for post-based ProjectPress content.",
        "projectpress",
    ); ?></p>
			</div>
			<table class="form-table table align-middle mb-0" role="presentation">
				<tbody>
					<?php foreach ($fields as $key => $label): ?>
						<tr>
							<th scope="row"><?php echo esc_html($label); ?></th>
							<td>
								<?php echo FormFieldHelper::select(
            "projectpress_content[" . $key . "]",
            Defaults::content_publication_states(),
            (string) ($values[$key] ?? ""),
            ["id" => "projectpress-content-" . $key, "class" => "w-100", "disabled" => !$can_edit],
        ); ?>
							</td>
						</tr>
					<?php endforeach; ?>
					<tr>
						<th scope="row"><?php esc_html_e("Attachment Policy", "projectpress"); ?></th>
						<td><p class="text-secondary mb-0"><?php esc_html_e(
          "WordPress upload limits and media ownership apply. Project attachment scope is enforced separately.",
          "projectpress",
      ); ?></p></td>
					</tr>
				</tbody>
			</table>
		</div>
		<?php if ($can_edit): ?>
			<div class="d-flex justify-content-end mt-4 pt-3 border-top">
				<?php echo FormFieldHelper::button(
        '<i class="fa-solid fa-floppy-disk me-2" aria-hidden="true"></i>' . __("Save Content Settings", "projectpress"),
        ["type" => "submit", "class" => "btn-primary", "raw" => true],
    ); ?>
			</div>
			</form>
		<?php endif; ?>
		<?php
    }
}
