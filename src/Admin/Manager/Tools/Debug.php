<?php
/**
 * ProjectPress debug and diagnostics tool.
 *
 * @package ProjectPress
 * @subpackage Admin/Manager/Tools
 * @since 1.0.0
 */
//prettier-ignore
namespace ProjectPress\Admin\Manager\Tools;

use ProjectPress\Assets\Assets;
use ProjectPress\Includes\Functions\Helpers\FormFieldHelper;
use ProjectPress\Includes\Functions\Helpers\LoaderHelper;
use ProjectPress\Includes\Functions\Helpers\PermissionHelper;
use ProjectPress\Includes\Plugins\FontAwesome\Includes\Functions\Helpers\FAHelper;
use ProjectPress\Includes\Settings\Settings;

if (!defined("ABSPATH")) {
    exit();
}

final class Debug extends ToolsManager {
    /**
     * Constructor.
     * Initialize the debug tools manager.
     *
     * @param LoaderHelper|null $loader The loader helper instance.
     * @return void
     * @since 1.0.0
     */
    public function __construct(?LoaderHelper $loader = null) {
        parent::__construct(false);
        ($loader ?? new LoaderHelper())->register_component(
            $this,
            [
                [
                    "type" => "action",
                    "hook" => "admin_post_projectpress_save_tools_settings",
                    "callback" => "handle_save",
                ],
            ],
        )->run();
    }
    /**
     * Render the page content.
     *
     * @return void
     * @since 1.0.0
     */
    public function render_page_content(): void {
        $values = Settings::get_group("tools", []);
        $can_edit = current_user_can("manage_options") || PermissionHelper::can("projectpress_tools_debug");
        ?>
        <div class="row g-4">
            <div class="col-12">
                <div class="card border-0 shadow-sm">
                    <div class="card-header bg-transparent border-bottom py-3">
                        <h2 class="h5 mb-1"><?php esc_html_e("ProjectPress Diagnostics", "projectpress"); ?></h2>
                        <p class="text-secondary mb-0"><?php esc_html_e("Review the local environment and configure diagnostic logging.", "projectpress"); ?></p>
                    </div>
                    <div class="card-body">
                        <dl class="row mb-0">
                            <dt class="col-sm-4"><?php esc_html_e("ProjectPress", "projectpress"); ?></dt>
                            <dd class="col-sm-8"><?php echo esc_html(defined("PROJECTPRESS_VERSION") ? PROJECTPRESS_VERSION : ""); ?></dd>
                            <dt class="col-sm-4"><?php esc_html_e("WordPress", "projectpress"); ?></dt>
                            <dd class="col-sm-8"><?php echo esc_html(get_bloginfo("version")); ?></dd>
                            <dt class="col-sm-4"><?php esc_html_e("PHP", "projectpress"); ?></dt>
                            <dd class="col-sm-8"><?php echo esc_html(PHP_VERSION); ?></dd>
                            <dt class="col-sm-4"><?php esc_html_e("Environment", "projectpress"); ?></dt>
                            <dd class="col-sm-8"><?php echo esc_html(function_exists("wp_get_environment_type") ? wp_get_environment_type() : "unknown"); ?></dd>
                        </dl>
                    </div>
                </div>
            </div>
            <div class="col-12">
                <?php if ($can_edit): ?>
                    <form method="post" action="<?php echo esc_url(admin_url("admin-post.php")); ?>" class="projectpress-settings-form">
                        <?php echo FormFieldHelper::input("action", "projectpress_save_tools_settings", ["type" => "hidden"]); ?>
                        <?php wp_nonce_field("projectpress_save_tools_settings"); ?>
                <?php endif; ?>
                <div class="card border-0 shadow-sm">
                    <div class="card-header bg-transparent border-bottom py-3">
                        <h2 class="h5 mb-1"><?php esc_html_e("Diagnostic Logging", "projectpress"); ?></h2>
                    </div>
                    <div class="card-body p-0">
                        <table class="form-table table align-middle mb-0" role="presentation">
                            <tbody>
                                <tr>
                                    <th scope="row"><?php echo FormFieldHelper::label("projectpress-tools-debug_logging", __("Server-side debug logging", "projectpress")); ?></th>
                                    <td><?php echo FormFieldHelper::switch("projectpress_tools[debug_logging]", "1", __("Enabled", "projectpress"), ["id" => "projectpress-tools-debug_logging", "checked" => !empty($values["debug_logging"]), "disabled" => !$can_edit]); ?></td>
                                </tr>
                                <tr>
                                    <th scope="row"><?php echo FormFieldHelper::label("projectpress-tools-console_logging", __("Browser console logging", "projectpress")); ?></th>
                                    <td><?php echo FormFieldHelper::switch("projectpress_tools[console_logging]", "1", __("Enabled", "projectpress"), ["id" => "projectpress-tools-console_logging", "checked" => !empty($values["console_logging"]), "disabled" => !$can_edit]); ?></td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
                <?php if ($can_edit): ?>
                    <div class="d-flex justify-content-end mt-4 pt-3 border-top">
                        <?php echo FormFieldHelper::button(FAHelper::icon("floppy-disk") . __("Save Diagnostic Settings", "projectpress"), ["type" => "submit", "class" => "btn-primary", "raw" => true]); ?>
                    </div>
                    </form>
                <?php endif; ?>
            </div>
        </div>
        <?php
    }
    /**
     * Handle the save action for the debug tools settings.
     *
     * @return void
     * @since 1.0.0
     */
    public function handle_save(): void {
        if (!current_user_can("manage_options") && !PermissionHelper::can("projectpress_tools_debug")) {
            wp_die(esc_html__("You are not allowed to change diagnostic settings.", "projectpress"));
        }
        check_admin_referer("projectpress_save_tools_settings");

        $input = wp_unslash($_POST["projectpress_tools"] ?? []);
        Settings::set_group("tools", [
            "debug_logging" => is_array($input) && in_array($input["debug_logging"] ?? false, [true, 1, "1"], true),
            "console_logging" => is_array($input) && in_array($input["console_logging"] ?? false, [true, 1, "1"], true),
        ]);

        wp_safe_redirect(admin_url("admin.php?page=projectpress&group=tools&tab=debug&settings_saved=1"));
        exit;
    }
    /**
     * Register the assets for the page.
     *
     * @param Assets $assets The assets manager instance.
     * @return void
     * @since 1.0.0
     */
    public function register_assets(Assets $assets): void {
        $this->register_page_assets($assets, ["projectpress"], "tools");
    }
}
