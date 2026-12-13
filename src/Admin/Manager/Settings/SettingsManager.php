<?php
/**
 * Settings manager for ProjectPress.
 *
 * @package ProjectPress
 * @subpackage Admin\Settings
 * @since 1.0.0
 */
//prettier-ignore
namespace ProjectPress\Admin\Manager\Settings;

use ProjectPress\Admin\Manager\Manager;
use ProjectPress\Admin\Manager\Settings\SettingsPlugins;
use ProjectPress\Assets\Assets;
use ProjectPress\Includes\Functions\Admin\FunctionsPlugins;
use ProjectPress\Includes\Functions\Admin\FunctionsSettings;
use ProjectPress\Includes\Functions\Helpers\AlertHelper;
use ProjectPress\Includes\Functions\Helpers\SanitizationHelper;
use ProjectPress\Includes\Settings\Settings;
use WP_REST_Request;
use WP_REST_Response;
use WP_REST_Server;

if (!defined("ABSPATH")) {
    exit();
}

/**
 * Coordinate the ProjectPress settings tabs, handlers, routes, and assets.
 *
 * @since 1.0.0
 */
final class SettingsManager extends Manager {
    /**
     * General settings renderer.
     *
     * @var SettingsGeneral
     * @since 1.0.0
     */
    private SettingsGeneral $general_page;

    /**
     * Project defaults settings renderer.
     *
     * @var SettingsProjects
     * @since 1.0.0
     */
    private SettingsProjects $projects_page;
    /**
     * Work settings renderer.
     *
     * @var SettingsWork
     * @since 1.0.0
     */
    private SettingsWork $work_page;
    /**
     * Finance settings renderer.
     *
     * @var SettingsFinance
     * @since 1.0.0
     */
    private SettingsFinance $finance_page;
    /**
     * Content settings renderer.
     *
     * @var SettingsContent
     * @since 1.0.0
     */
    private SettingsContent $content_page;
    /**
     * Reporting settings renderer.
     *
     * @var SettingsReporting
     * @since 1.0.0
     */
    private SettingsReporting $reporting_page;
    /**
     * API settings renderer.
     *
     * @var SettingsApi
     * @since 1.0.0
     */
    private SettingsApi $api_page;
    /**
     * Data settings renderer.
     *
     * @var SettingsData
     * @since 1.0.0
     */
    private SettingsData $data_page;

    /**
     * Layout settings renderer.
     *
     * @var SettingsLayout
     * @since 1.0.0
     */
    private SettingsLayout $layout_page;

    /**
     * Access settings renderer.
     *
     * @var SettingsAccess
     * @since 1.0.0
     */
    private SettingsAccess $access_page;

    /**
     * Notification settings renderer.
     *
     * @var SettingsNotifications
     * @since 1.0.0
     */
    private SettingsNotifications $notifications_page;

    /**
     * Activity settings renderer.
     *
     * @var SettingsActivity
     * @since 1.0.0
     */
    private SettingsActivity $activity_page;

    /**
     * Tools settings renderer.
     *
     * @var SettingsTools
     * @since 1.0.0
     */
    private SettingsTools $tools_page;

    /**
     * Plugin settings renderer.
     *
     * @var SettingsPlugins
     * @since 1.0.0
     */
    private SettingsPlugins $plugins_page;

    /**
     * Settings persistence functions.
     *
     * @var FunctionsSettings
     * @since 1.0.0
     */
    private FunctionsSettings $settings_functions;

    /**
     * Plugin management functions.
     *
     * @var FunctionsPlugins
     * @since 1.0.0
     */
    private FunctionsPlugins $plugin_functions;

    /**
     * Initialise settings renderers and register settings actions.
     *
     * @since 1.0.0
     */
    public function __construct() {
        $this->page = "settings";

        $this->general_page = new SettingsGeneral();
        $this->projects_page = new SettingsProjects();
        $this->work_page = new SettingsWork();
        $this->finance_page = new SettingsFinance();
        $this->content_page = new SettingsContent();
        $this->reporting_page = new SettingsReporting();
        $this->api_page = new SettingsApi();
        $this->data_page = new SettingsData();
        $this->layout_page = new SettingsLayout();
        $this->access_page = new SettingsAccess();
        $this->notifications_page = new SettingsNotifications();
        $this->activity_page = new SettingsActivity();
        $this->tools_page = new SettingsTools();
        $this->plugins_page = new SettingsPlugins();
        $this->plugin_functions = new FunctionsPlugins();
        $this->settings_functions = new FunctionsSettings();

        $this->register_actions();
    }

    /**
     * Register settings admin and REST actions.
     *
     * @since 1.0.0
     * @return void
     */
    private function register_actions(): void {
        add_action("rest_api_init", [$this, "register_rest_routes"]);

        foreach (
            [
                "general",
                "projects",
                "work",
                "finance",
                "finance",
                "layout",
                "access",
                "notifications",
                "activity",
                "tools",
                "content",
                "reporting",
                "api",
            ]
            as $group
        ) {
            add_action("admin_post_projectpress_save_" . $group . "_settings", [
                $this->settings_functions,
                $group . "_save",
            ]);
        }

        add_action("admin_post_projectpress_save_settings", [$this->settings_functions, "save_settings"]);
        add_action("admin_post_projectpress_client_account_sequence_save", [
            $this->settings_functions,
            "client_account_sequence_save",
        ]);
    }

    /**
     * Register ProjectPress settings REST routes.
     *
     * @since 1.0.0
     * @return void
     */
    public function register_rest_routes(): void {
        register_rest_route("projectpress/v1", "/settings/tab/(?P<tab>[a-z0-9_\-]+)", [
            "methods" => WP_REST_Server::READABLE,
            "callback" => [$this, "rest_get_tab"],
            "permission_callback" => [$this, "rest_can_view_tab"],
            "args" => [
                "tab" => [
                    "required" => true,
                    "sanitize_callback" => "sanitize_key",
                ],
            ],
        ]);

        register_rest_route("projectpress/v1", "/plugins/toggle", [
            "methods" => WP_REST_Server::CREATABLE,
            "callback" => [$this->plugin_functions, "rest_toggle_plugin"],
            "permission_callback" => static fn(): bool => current_user_can("manage_options") ||
                current_user_can("projectpress_settings_plugins_int_edit") ||
                current_user_can("projectpress_settings_plugins_ext_edit"),
        ]);

        register_rest_route("projectpress/v1", "/plugins/settings", [
            "methods" => WP_REST_Server::CREATABLE,
            "callback" => [$this->plugin_functions, "rest_save_plugin_settings"],
            "permission_callback" => static fn(): bool => current_user_can("manage_options") ||
                current_user_can("projectpress_settings_plugins_int_edit") ||
                current_user_can("projectpress_settings_plugins_ext_edit"),
        ]);
    }

    /**
     * Check REST permission for a settings tab.
     *
     * @param WP_REST_Request $request REST request.
     * @return bool Whether the tab can be viewed.
     * @since 1.0.0
     */
    public function rest_can_view_tab(WP_REST_Request $request): bool {
        return $this->can_view_tab($this->normalize_tab((string) $request->get_param("tab")));
    }

    /**
     * Render a settings tab for REST output.
     *
     * @param WP_REST_Request $request REST request.
     * @return WP_REST_Response REST response.
     * @since 1.0.0
     */
    public function rest_get_tab(WP_REST_Request $request): WP_REST_Response {
        $tab = $this->normalize_tab((string) $request->get_param("tab"));

        ob_start();
        $this->render_tab_content($tab);

        return rest_ensure_response([
            "tab" => $tab,
            "html" => (string) ob_get_clean(),
        ]);
    }

    /**
     * Register the settings page asset bundles.
     *
     * @param Assets $assets Asset registry.
     * @return void
     */
    public function register_assets(Assets $assets): void {
        $this->register_group_assets($assets, ["settings"], "settings");
        $this->register_tab_assets($assets, ["plugins", "third-party"], "plugins");
    }

    /**
     * Render the settings manager page.
     *
     * @return void
     * @since 1.0.0
     */
    public function render(): void {
        $tab = $this->normalize_tab(SanitizationHelper::key(wp_unslash($_GET["tab"] ?? "general"), "general"));

        $this->header();

        if (!empty($_GET["settings_saved"])) {
            echo AlertHelper::get_admin_notice(
                isset($_GET["settings_message"])
                    ? rawurldecode(wp_unslash($_GET["settings_message"]))
                    : __("ProjectPress settings saved successfully.", "projectpress"),
                "success",
            );
        } elseif (!empty($_GET["settings_failed"])) {
            echo AlertHelper::get_admin_notice(
                isset($_GET["settings_message"])
                    ? rawurldecode(wp_unslash($_GET["settings_message"]))
                    : __("Failed to save ProjectPress settings.", "projectpress"),
                "error",
            );
        }

        echo '<div class="projectpress-settings-panel" id="projectpress-settings-panel" data-current-tab="' . esc_attr($tab) . '">';
        $this->render_tab_content($tab);
        echo "</div>";

        $this->footer();
    }

    /**
     * Render the contents of a settings tab.
     *
     * @param string $tab            Normalized tab identifier.
     * @param string $layout_section Layout section identifier.
     * @return void
     * @since 1.0.0
     */
    public function render_tab_content(string $tab, string $layout_section = "general"): void {
        $tab = $this->normalize_tab($tab);

        if (!$this->can_view_tab($tab)) {
            wp_die(esc_html__("You are not authorised to view these ProjectPress settings.", "projectpress"));
        }

        if (in_array($tab, ["plugins", "third-party"], true)) {
            echo '<div class="projectpress-plugins-panel">';
            $this->plugins_page->render($tab);
            echo "</div>";
            return;
        }
        echo '<p class="text-secondary">' .
            esc_html__(
                "Global ProjectPress behaviour and project defaults. Individual project preferences are configured separately.",
                "projectpress",
            ) .
            "</p>";

        $values = Settings::get_group($tab, []);

        switch ($tab) {
            case "general":
                $this->general_page->render($values);
                break;
            case "projects":
                $this->projects_page->render($values);
                break;
            case "work":
                $this->work_page->render($values);
                break;
            case "finance":
                $this->finance_page->render($values);
                break;
            case "content":
                $this->content_page->render($values);
                break;
            case "reporting":
                $this->reporting_page->render($values);
                break;
            case "api":
                $this->api_page->render($values);
                break;
            case "data":
                $this->data_page->render($values);
                break;
            case "layout":
                $this->layout_page->render($values, $layout_section);
                break;
            case "access":
                $this->access_page->render($values);
                break;
            case "notifications":
                $this->notifications_page->render($values);
                break;
            case "activity":
                $this->activity_page->render($values);
                break;
            case "tools":
                $this->tools_page->render($values);
                break;
            default:
                if ($this->plugins_page->has_settings_page($tab)) {
                    $this->plugins_page->render_settings_page($tab, Settings::get_all());
                }
                break;
        }
    }

    /**
     * Check whether the current user can view a settings tab.
     *
     * @param string $tab Tab identifier.
     * @return bool Whether the tab is viewable.
     * @since 1.0.0
     */
    private function can_view_tab(string $tab): bool {
        if (current_user_can("manage_options")) {
            return true;
        }

        $map = [
            "general" => "projectpress_settings_general_view",
            "projects" => "projectpress_settings_projects_view",
            "work" => "projectpress_settings_work_view",
            "finance" => "projectpress_settings_finance_view",
            "finance" => "projectpress_settings_finance_view",
            "content" => "projectpress_settings_content_view",
            "reporting" => "projectpress_settings_reporting_view",
            "api" => "projectpress_settings_api_view",
            "data" => "projectpress_settings_data_view",
            "layout" => "projectpress_settings_layout_view",
            "access" => "projectpress_settings_access_view",
            "notifications" => "projectpress_settings_notifications_view",
            "activity" => "projectpress_settings_activity_view",
            "tools" => "projectpress_settings_tools_view",
            "plugins" => "projectpress_settings_plugins_view",
            "third-party" => "projectpress_settings_plugins_ext_view",
        ];

        if (isset($map[$tab])) {
            return current_user_can($map[$tab]);
        }

        return $this->plugins_page->has_settings_page($tab) &&
            (current_user_can("projectpress_settings_plugins_int_view") ||
                current_user_can("projectpress_settings_plugins_ext_view"));
    }

    /**
     * Normalize and validate a settings tab identifier.
     *
     * @param string $tab Tab identifier.
     * @return string A registered tab or the general tab fallback.
     * @since 1.0.0
     */
    private function normalize_tab(string $tab): string {
        $allowed = [
            "general",
            "projects",
            "work",
            "finance",
            "content",
            "reporting",
            "api",
            "data",
            "layout",
            "access",
            "notifications",
            "activity",
            "tools",
            "plugins",
            "third-party",
        ];

        return in_array($tab, $allowed, true) || $this->plugins_page->has_settings_page($tab) ? $tab : "general";
    }
}
