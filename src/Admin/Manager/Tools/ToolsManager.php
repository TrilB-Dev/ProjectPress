<?php
/**
 * ToolsManager class for ProjectPress plugin.
 *
 * @package ProjectPress
 * @subpackage Admin/Manager/Tools
 * @since 1.0.0
 */
namespace ProjectPress\Admin\Manager\Tools;

use ProjectPress\Admin\Manager\Manager;
use ProjectPress\Admin\Manager\Tools\Debug;
use ProjectPress\Admin\Manager\Tools\Reset;
use ProjectPress\Admin\Manager\Tools\Import;
use ProjectPress\Admin\Manager\Tools\Export;
use ProjectPress\Admin\Manager\Tools\General;
use ProjectPress\Admin\Manager\Tools\Data;
use ProjectPress\Assets\Assets;
use ProjectPress\Includes\Functions\Helpers\RequestHelper;
use ProjectPress\Includes\Functions\Helpers\SanitizationHelper;
use ProjectPress\Includes\Functions\Helpers\PermissionHelper;

class ToolsManager extends Manager {
    /**
     * The Page variable.
     *
     * @since 1.0.0
     * @access protected
     * @var string $page The page variable.
     */
    protected string $page;

    /**
     * `Constructor` method for the `ToolsManager` class.
     *
     * @since 1.0.0
     * @return void
     */
    public function __construct(bool $initialize_tools = true) {
        $this->page = "tools";
    }
    /**
     * Renders the tools page.
     *
     * @since 1.0.0
     * @return void
     */
    public function render(): void {
        $tool = $this->resolve_requested_tool();
        $capabilities = [
            "debug" => "projectpress_tools_debug",
            "reset" => "projectpress_tools_reset",
            "import" => "projectpress_tools_import",
            "export" => "projectpress_tools_export",
            "general" => "projectpress_tools_general",
            "data" => "projectpress_tools_general",
        ];
        if (!PermissionHelper::can($capabilities[$tool])) {
            wp_die(esc_html__("You are not authorized to access this ProjectPress tool.", "projectpress"));
        }
        $this->header();
        echo '<div class="projectpress-tools-panel">';
        $screen = $this->resolve_tool_screen($tool);
        if (null !== $screen) {
            $screen->render_page_content();
        }
        echo "</div>";
        $this->footer();
    }

    /**
     * Resolve the active requested tool from either the legacy `tool` query or the
     * menu-provided `tab` value.
     *
     * @return string
     * @since 1.0.0
     */
    public function resolve_requested_tool(): string {
        $tool = RequestHelper::get_key("tool", "");
        if ("" === $tool) {
            $tool = RequestHelper::get_key("tab", "debug");
        }

        $valid_tools = ["debug", "reset", "import", "export", "general", "data"];
        return in_array($tool, $valid_tools, true) ? $tool : "debug";
    }

    /**
     * Resolve a tool screen lazily to avoid recursive child manager construction.
     *
     * @param string $tool Tool slug.
     * @return object|null
     * @since 1.0.0
     */
    private function resolve_tool_screen(string $tool): ?object {
        switch ($tool) {
            case "debug":
                return new Debug();
            case "import":
                return new Import();
            case "general":
                return new General();
            case "reset":
                return new Reset();
            case "export":
                return new Export();
            case "data":
                return new Data();
        }
    }
    /**
     * Registers the assets for the tools page.
     *
     * @since 1.0.0
     * @param Assets $assets The Assets instance.
     * @return void
     */
    public function register_assets(Assets $assets): void {
        $this->register_group_assets($assets, ["tools"], "tools");
    }
    /**
     * Returns the title for the given tool.
     *
     * @since 1.0.0
     * @param string $tool The tool name.
     * @return string The title for the tool.
     */
    private function title(string $tool): string {
        return [
            "debug" => __("Debug", "projectpress"),
            "reset" => __("Reset", "projectpress"),
            "import" => __("Import", "projectpress"),
            "export" => __("Export", "projectpress"),
            "general" => __("General", "projectpress"),
            "data" => __("Data & Retention", "projectpress"),
        ][$tool];
    }
}
