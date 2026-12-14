<?php
/**
 * ProjectPress data reset tool.
 *
 * @package ProjectPress
 * @subpackage Admin/Manager/Tools
 * @since 1.0.0
 */
//prettier-ignore

namespace ProjectPress\Admin\Manager\Tools;

use ProjectPress\Assets\Assets;
use ProjectPress\Includes\Core\Defaults;
use ProjectPress\Includes\Core\WP\Database;
use ProjectPress\Includes\Core\Schema;
use ProjectPress\Includes\Functions\Helpers\AjaxHelper;
use ProjectPress\Includes\Functions\Helpers\AlertHelper;
use ProjectPress\Includes\Functions\Helpers\DBHelper;
use ProjectPress\Includes\Functions\Helpers\FormFieldHelper;
use ProjectPress\Includes\Functions\Helpers\LoaderHelper;
use ProjectPress\Includes\Functions\Helpers\PermissionHelper;
use ProjectPress\Includes\Functions\Helpers\RequestHelper;
use ProjectPress\Includes\Pages\Taxonomies;
use ProjectPress\Includes\Settings\Settings;

if (!defined("ABSPATH")) {
    exit();
}

final class Reset extends ToolsManager {
    /**
     * Constructor.
     *
     * @param LoaderHelper|null $loader The loader helper instance.
     * @return void
     * @since 1.0.0
     */
    public function __construct(?LoaderHelper $loader = null) {
        parent::__construct(false);
        ($loader ?? new LoaderHelper())->register_component(
            $this,
            [["type" => "action", "hook" => "admin_post_projectpress_reset", "callback" => "handle_reset"]],
        )->run();
    }
    /**
     * Register page assets.
     *
     * @param Assets $assets Assets manager instance.
     * @return void
     * @since 1.0.0
     */
    public function register_assets(Assets $assets): void {
        $this->register_page_assets($assets, ["projectpress"], "tools");
    }
    /**
     * Render the reset page content.
     *
     * @return void
     * @since 1.0.0
     */
    public function render_page_content(): void {
        if ("1" === RequestHelper::get_text("reset_complete")) {
            AlertHelper::render_admin_notice(__("The selected ProjectPress data was reset successfully.", "projectpress"), "success");
        }
        if ("1" === RequestHelper::get_text("reset_failed")) {
            AlertHelper::render_admin_notice(__("The selected ProjectPress data could not be reset.", "projectpress"), "error");
        }
        ?>
        <div class="card shadow-sm">
            <div class="card-body">
                <h2 class="h5"><?php esc_html_e("Reset ProjectPress data", "projectpress"); ?></h2>
                <p class="text-secondary"><?php esc_html_e("Reset ProjectPress settings, operational data, classifications or project content.", "projectpress"); ?></p>
                <form method="post" action="<?php echo esc_url(admin_url("admin-post.php")); ?>">
                    <?php echo FormFieldHelper::input("action", "projectpress_reset", ["type" => "hidden"]); ?>
                    <?php wp_nonce_field("projectpress_reset", "projectpress_reset_nonce"); ?>
                    <?php echo FormFieldHelper::label("projectpress-reset-scope", __("Reset scope", "projectpress")); ?>
                    <?php echo FormFieldHelper::bootstrap_select(
                        "scope",
                        [
                            "data" => [
                                "settings" => __("ProjectPress settings", "projectpress"),
                                "projects" => __("Projects and project operational data", "projectpress"),
                                "content" => __("Project content posts", "projectpress"),
                                "classifications" => __("Classification terms", "projectpress"),
                                "all" => __("All ProjectPress data", "projectpress"),
                            ],
                            "selected" => "settings",
                            "id" => "projectpress-reset-scope",
                        ],
                    ); ?>
                    <div class="mt-4">
                        <?php echo FormFieldHelper::checkbox("confirm", "1", __("I understand that this reset cannot be undone.", "projectpress"), ["id" => "projectpress-reset-confirm", "required" => true]); ?>
                    </div>
                    <div class="mt-4">
                        <?php echo FormFieldHelper::button(__("Reset selected data", "projectpress"), ["type" => "submit", "class" => "btn-danger"]); ?>
                    </div>
                </form>
            </div>
        </div>
        <?php
    }
    /**
     * Handle the reset request.
     *
     * @return void
     * @since 1.0.0
     */
    public function handle_reset(): void {
        if (!AjaxHelper::is_method("POST") || !PermissionHelper::can("projectpress_tools_reset") || !AjaxHelper::has_valid_nonce("projectpress_reset", "projectpress_reset_nonce")) {
            wp_die(esc_html__("The reset request could not be authorized.", "projectpress"), "", ["response" => 403]);
        }
        if (!RequestHelper::boolean($_POST, "confirm")) {
            $this->redirect(false);
        }

        $scope = RequestHelper::key($_POST, "scope", "settings");
        $success = in_array($scope, ["settings", "projects", "content", "classifications", "all"], true)
            ? $this->reset_scope($scope)
            : false;
        $this->redirect($success);
    }
    /**
     * Reset the specified scope.
     *
     * @param string $scope The scope to reset.
     * @return bool
     * @since 1.0.0
     */
    private function reset_scope(string $scope): bool {
        $success = true;
        if (in_array($scope, ["settings", "all"], true)) {
            foreach (Defaults::default_settings() as $group => $values) {
                $success = Settings::set_group($group, $values) && $success;
            }
        }
        if (in_array($scope, ["projects", "all"], true)) {
            Schema::register_tables();
            foreach (array_merge(Database::get_core_tables(), Database::get_plugin_tables()) as $table => $schema) {
                $table = sanitize_key((string) $table);
                if (in_array($table, ["settings", "analytics", "logs"], true) || "" === $table) {
                    continue;
                }
                if (DBHelper::table_exists($table)) {
                    $success = DBHelper::truncate_table($table) && $success;
                }
            }
        }
        if (in_array($scope, ["content", "all"], true)) {
            foreach (["pp_note", "pp_document", "pp_update", "pp_discussion"] as $post_type) {
                $post_ids = get_posts(["post_type" => $post_type, "post_status" => "any", "posts_per_page" => -1, "fields" => "ids"]);
                foreach ($post_ids as $post_id) {
                    wp_delete_post((int) $post_id, true);
                }
            }
        }
        if (in_array($scope, ["classifications", "all"], true)) {
            Taxonomies::register();
            Defaults::delete_default_terms();
            Defaults::default_terms();
        }
        return $success;
    }
    /**
     * Redirect to the reset page with the result.
     *
     * @param bool $success Whether the reset was successful.
     * @return void
     * @since 1.0.0
     */
    private function redirect(bool $success): void {
        wp_safe_redirect(admin_url("admin.php?page=projectpress&group=tools&tab=reset&" . ($success ? "reset_complete=1" : "reset_failed=1")));
        exit;
    }
}
