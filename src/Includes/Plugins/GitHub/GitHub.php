<?php
/**
 * GitHub plugin integration for ProjectPress.
 *
 * @package GitHub
 * @textdomain projectpress
 * @domainpath Languages
 * @author ProjectPress Team
 */

namespace ProjectPress\Includes\Plugins\GitHub;

use ProjectPress\Includes\Plugins\AssetsProviderInterface;
use ProjectPress\Includes\Plugins\I18nProviderInterface;
use ProjectPress\Includes\Plugins\PluginInterface;
use ProjectPress\Includes\Plugins\SettingsProviderInterface;
use ProjectPress\Includes\Plugins\SettingsPageProviderInterface;
use ProjectPress\Includes\Plugins\AdminMenuProviderInterface;
use ProjectPress\Includes\Plugins\AdminSidebarProviderInterface;
use ProjectPress\Includes\Plugins\RestRouteProviderInterface;
use ProjectPress\Includes\Plugins\DatabaseProviderInterface;
use ProjectPress\Includes\Plugins\GitHub\Assets\Assets;
use ProjectPress\Includes\Plugins\GitHub\Includes\Core\I18n;
use ProjectPress\Includes\Plugins\GitHub\Includes\Includes;
use ProjectPress\Includes\Core\WP\Activator;
use ProjectPress\Includes\Core\WP\Database;
use ProjectPress\Includes\Plugins\GitHub\API\GitHubAPI;
use ProjectPress\Includes\Plugins\GitHub\Includes\Settings\Settings;
use ProjectPress\Includes\Plugins\GitHub\Service\ConnectionService;
use ProjectPress\Includes\Settings\Settings as CoreSettings;
use ProjectPress\Includes\Functions\Helpers\DBHelper;
use ProjectPress\Includes\Functions\Helpers\LoggerHelper;
use WP_REST_Request;
use WP_REST_Response;
use WP_REST_Server;

final class GitHub implements
    PluginInterface,
    SettingsProviderInterface,
    SettingsPageProviderInterface,
    AssetsProviderInterface,
    I18nProviderInterface,
    AdminMenuProviderInterface,
    AdminSidebarProviderInterface,
    DatabaseProviderInterface {
    /**
     * Singleton instance of the GitHub plugin.
     *
     * @var self|null
     * @since 1.0.0
     */
    private static ?self $instance = null;

    /**
     * Get the plugin slug.
     *
     * @return string
     * @since 1.0.0
     */
    public function get_slug(): string {
        return "projectpress-github";
    }

    /**
     * Get the plugin name.
     *
     * @return string
     * @since 1.0.0
     */
    public function get_name(): string {
        return "GitHub";
    }

    /**
     * Get the plugin icon.
     *
     * @return array{0: string, 1: string}
     * @since 1.0.0
     */
    public function get_icon(): array {
        return ["fab fa-github", "rgb(36, 40, 43)"];
    }

    /**
     * Get the plugin version.
     *
     * @return string
     * @since 1.0.0
     */
    public function get_version(): string {
        return "1.0.0";
    }

    /**
     * Get the plugin author.
     *
     * @return string
     * @since 1.0.0
     */
    public function get_author(): string {
        return "TrilB.Dev Team";
    }

    /**
     * Get the plugin author URI.
     *
     * @return string
     * @since 1.0.0
     */
    public function get_author_uri(): string {
        return "https://trilb.dev/";
    }

    /**
     * Get the plugin description.
     *
     * @return string
     * @since 1.0.0
     */
    public function get_description(): string {
        return __("Provides GitHub integration for ProjectPress.", "projectpress");
    }

    /**
     * Get the plugin URI.
     *
     * @return string
     * @since 1.0.0
     */
    public function get_uri(): string {
        return "https://trilb.dev/collection/web-extension/wordpress/projectpress";
    }

    /**
     * Get the plugin license.
     *
     * @return string
     * @since 1.0.0
     */
    public function get_license(): string {
        return "GPL-2.0-or-later";
    }

    /**
     * Check if the plugin is active.
     *
     * @return bool
     * @since 1.0.0
     */
    public function is_active(): bool {
        return true;
    }

    /**
     * Private constructor to prevent direct instantiation.
     *
     * @since 1.0.0
     */
    private function __construct() {}
    /**
     * Initialize the GitHub plugin.
     *
     * @return void
     * @since 1.0.0
     */
    public function init(): void {
        Includes::get_instance()->init();
        add_action( 'rest_api_init', [ $this, 'register_rest_routes' ] );
    }
    /**
     * Register the plugin database tables.
     *
     * @return void
     * @since 1.0.0
     */
    public function register_tables(): void {
        Database::register_plugin_table("github_connections", static function (
            string $table_name,
            string $charset,
        ): string {
            return "CREATE TABLE {$table_name} (\n" .
                "id bigint(20) unsigned NOT NULL AUTO_INCREMENT,\n" .
                "project_id bigint(20) unsigned NOT NULL,\n" .
                "owner varchar(191) NOT NULL,\n" .
                "repository varchar(191) NOT NULL,\n" .
                "enabled tinyint(1) NOT NULL DEFAULT 1,\n" .
                "default_branch varchar(191) DEFAULT NULL,\n" .
                "last_sync_at datetime DEFAULT NULL,\n" .
                "sync_status varchar(32) NOT NULL DEFAULT 'pending',\n" .
                "created_by bigint(20) unsigned DEFAULT NULL,\n" .
                "created_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,\n" .
                "updated_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,\n" .
                "PRIMARY KEY (id),\n" .
                "UNIQUE KEY project_repository (project_id,owner,repository),\n" .
                "KEY sync_status (sync_status),\n" .
                "KEY project_id (project_id)\n" .
                ") {$charset};";
        });
        Database::register_plugin_table("github_mappings", static function (
            string $table_name,
            string $charset,
        ): string {
            return "CREATE TABLE {$table_name} (\n" .
                "id bigint(20) unsigned NOT NULL AUTO_INCREMENT,\n" .
                "connection_id bigint(20) unsigned NOT NULL,\n" .
                "project_id bigint(20) unsigned NOT NULL,\n" .
                "local_type varchar(64) NOT NULL,\n" .
                "local_id bigint(20) unsigned NOT NULL,\n" .
                "github_type varchar(64) NOT NULL,\n" .
                "github_id bigint(20) unsigned DEFAULT NULL,\n" .
                "github_number bigint(20) unsigned DEFAULT NULL,\n" .
                "github_node_id varchar(191) DEFAULT NULL,\n" .
                "github_url varchar(512) DEFAULT NULL,\n" .
                "sync_state varchar(32) NOT NULL DEFAULT 'linked',\n" .
                "created_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,\n" .
                "updated_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,\n" .
                "PRIMARY KEY (id),\n" .
                "UNIQUE KEY mapping_identity (connection_id,local_type,local_id,github_type),\n" .
                "UNIQUE KEY github_identity (connection_id,github_type,github_id),\n" .
                "KEY project_local (project_id,local_type,local_id),\n" .
                "KEY sync_state (sync_state)\n" .
                ") {$charset};";
        });
        Database::register_plugin_table("github_sync_state", static function (
            string $table_name,
            string $charset,
        ): string {
            return "CREATE TABLE {$table_name} (\n" .
                "id bigint(20) unsigned NOT NULL AUTO_INCREMENT,\n" .
                "connection_id bigint(20) unsigned NOT NULL,\n" .
                "sync_key varchar(128) NOT NULL,\n" .
                "sync_cursor text DEFAULT NULL,\n" .
                "last_success_at datetime DEFAULT NULL,\n" .
                "last_error text DEFAULT NULL,\n" .
                "updated_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,\n" .
                "PRIMARY KEY (id),\n" .
                "UNIQUE KEY connection_sync (connection_id,sync_key),\n" .
                "KEY connection_id (connection_id)\n" .
                ") {$charset};";
        });
        Database::register_plugin_table("github_events", static function (string $table_name, string $charset): string {
            return "CREATE TABLE {$table_name} (\n" .
                "id bigint(20) unsigned NOT NULL AUTO_INCREMENT,\n" .
                "connection_id bigint(20) unsigned DEFAULT NULL,\n" .
                "delivery_id varchar(191) DEFAULT NULL,\n" .
                "event_type varchar(128) NOT NULL,\n" .
                "payload longtext DEFAULT NULL,\n" .
                "processed tinyint(1) NOT NULL DEFAULT 0,\n" .
                "received_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,\n" .
                "processed_at datetime DEFAULT NULL,\n" .
                "PRIMARY KEY (id),\n" .
                "UNIQUE KEY delivery_id (delivery_id),\n" .
                "KEY connection_event (connection_id,event_type),\n" .
                "KEY processed (processed)\n" .
                ") {$charset};";
        });
    }
    /**
     * Get the admin menu configuration for the GitHub plugin.
     *
     * @return array
     * @since 1.0.0
     */

    public function get_admin_menu(): array {
        $settings = CoreSettings::get_group("github", []) ?? [];
        if (empty($settings["github_integration_enabled"])) {
            return [];
        }
        return [
            [
                "menu_title" => __("GitHub", "projectpress"),
                "page_title" => __("GitHub Integration", "projectpress"),
                "menu_slug" => "projectpress-github",
                "icon" => "dashicons-randomize",
                "parent" => "projectpress",
                "callback" => [$this, "render_admin_page"],
                "capability" => "projectpress_admin_view",
                "position" => 35,
            ],
        ];
    }
    /**
     * Get the admin sidebar configuration for the GitHub plugin.
     *
     * @return array
     * @since 1.0.0
     */
    public function get_admin_sidebar(): array {
        $settings = CoreSettings::get_group("github", []) ?? [];
        if (empty($settings["github_integration_enabled"])) {
            return [];
        }
        $items = [
            [
                "label" => __("GitHub", "projectpress"),
                "slug" => "github",
                "icon" => "fab fa-github",
                "parent" => "",
                "capability" => "projectpress_admin_view",
            ],
        ];
        $items[] = [
            "label" => __("Overview", "projectpress"),
            "slug" => "projectpress-github",
            "query" => ["tab" => "overview"],
            "icon" => "fa-solid fa-gauge",
            "parent" => "github",
            "capability" => "projectpress_admin_view",
        ];
        if (!empty($settings["github_enable_repositories"])) {
            $items[] = [
                "label" => __("Repositories", "projectpress"),
                "slug" => "projectpress-github",
                "query" => ["tab" => "repositories"],
                "icon" => "fa-solid fa-code-branch",
                "parent" => "github",
                "capability" => "projectpress_admin_view",
            ];
        }
        if (!empty($settings["github_enable_issues"])) {
            $items[] = [
                "label" => __("Issues", "projectpress"),
                "slug" => "projectpress-github",
                "query" => ["tab" => "issues"],
                "icon" => "fa-solid fa-circle-exclamation",
                "parent" => "github",
                "capability" => "projectpress_admin_view",
            ];
        }
        if (!empty($settings["github_enable_pull_requests"])) {
            $items[] = [
                "label" => __("Pull Requests", "projectpress"),
                "slug" => "projectpress-github",
                "query" => ["tab" => "pull-requests"],
                "icon" => "fa-solid fa-code-pull-request",
                "parent" => "github",
                "capability" => "projectpress_admin_view",
            ];
        }
        if (!empty($settings["github_enable_milestones"])) {
            $items[] = [
                "label" => __("Milestones", "projectpress"),
                "slug" => "projectpress-github",
                "query" => ["tab" => "milestones"],
                "icon" => "fa-solid fa-mountain",
                "parent" => "github",
                "capability" => "projectpress_admin_view",
            ];
        }
        if (!empty($settings["github_enable_actions"])) {
            $items[] = [
                "label" => __("Actions", "projectpress"),
                "slug" => "projectpress-github",
                "query" => ["tab" => "actions"],
                "icon" => "fa-solid fa-gears",
                "parent" => "github",
                "capability" => "projectpress_admin_view",
            ];
        }
        if (!empty($settings["github_enable_releases"])) {
            $items[] = [
                "label" => __("Releases", "projectpress"),
                "slug" => "projectpress-github",
                "query" => ["tab" => "releases"],
                "icon" => "fa-solid fa-tag",
                "parent" => "github",
                "capability" => "projectpress_admin_view",
            ];
        }
        if (!empty($settings["github_enable_webhooks"])) {
            $items[] = [
                "label" => __("Sync & Webhooks", "projectpress"),
                "slug" => "projectpress-github",
                "query" => ["tab" => "sync"],
                "icon" => "fa-solid fa-arrows-rotate",
                "parent" => "github",
                "capability" => "projectpress_admin_view",
            ];
        }
        return $items;
    }
    /**
     * Render the GitHub admin page.
     *
     * @return void
     * @since 1.0.0
     */
    public function render_admin_page(): void {
        if (!current_user_can("projectpress_admin_view") && !current_user_can("manage_options")) {
            wp_die(esc_html__("You do not have permission to view GitHub integration.", "projectpress"));
        }
        $tab = sanitize_key(wp_unslash($_GET["tab"] ?? "overview"));
        echo '<div class="wrap"><h1>' . esc_html__("GitHub Integration", "projectpress") . "</h1>";
        echo '<div class="card"><div class="card-body p-4">';
        $api = new GitHubAPI();
        if (in_array($tab, ["repositories", "issues", "pull-requests", "milestones", "actions", "releases"], true)) {
            $connection_owner = sanitize_text_field(wp_unslash($_GET["owner"] ?? ""));
            $connection_repository = sanitize_text_field(wp_unslash($_GET["repository"] ?? ""));
            if ("" === $connection_owner || "" === $connection_repository) {
                echo "<h2>" . esc_html__("Repository Selection", "projectpress") . "</h2>";
                echo "<p>" .
                    esc_html__(
                        "Select a connected repository using the owner and repository query parameters, or connect a repository to a ProjectPress project through the REST service.",
                        "projectpress",
                    ) .
                    "</p>";
            }
        }
        if ("repositories" === $tab) {
            $result = $api->repositories();
            if (is_wp_error($result)) {
                echo '<div class="notice notice-error"><p>' . esc_html($result->get_error_message()) . "</p></div>";
            } else {
                echo "<h2>" . esc_html__("Repositories", "projectpress") . "</h2><ul>";
                foreach ($result as $repository) {
                    echo '<li><a href="' .
                        esc_url($repository["html_url"]) .
                        '" target="_blank" rel="noopener noreferrer">' .
                        esc_html($repository["full_name"]) .
                        "</a></li>";
                }
                echo "</ul>";
            }
        } elseif ("issues" === $tab && "" !== $connection_owner && "" !== $connection_repository) {
            $result = $api->issues($connection_owner, $connection_repository);
            if (is_wp_error($result)) {
                echo '<div class="notice notice-error"><p>' . esc_html($result->get_error_message()) . "</p></div>";
            } else {
                echo "<h2>" . esc_html__("Issues", "projectpress") . "</h2><ul>";
                foreach ($result as $item) {
                    echo '<li><a href="' .
                        esc_url($item["html_url"]) .
                        '" target="_blank" rel="noopener noreferrer">#' .
                        absint($item["number"]) .
                        " " .
                        esc_html($item["title"]) .
                        "</a></li>";
                }
                echo "</ul>";
            }
        } elseif ("pull-requests" === $tab && "" !== $connection_owner && "" !== $connection_repository) {
            $result = $api->pull_requests($connection_owner, $connection_repository);
            if (is_wp_error($result)) {
                echo '<div class="notice notice-error"><p>' . esc_html($result->get_error_message()) . "</p></div>";
            } else {
                echo "<h2>" . esc_html__("Pull Requests", "projectpress") . "</h2><ul>";
                foreach ($result as $item) {
                    echo '<li><a href="' .
                        esc_url($item["html_url"]) .
                        '" target="_blank" rel="noopener noreferrer">#' .
                        absint($item["number"]) .
                        " " .
                        esc_html($item["title"]) .
                        "</a></li>";
                }
                echo "</ul>";
            }
        } elseif ("milestones" === $tab && "" !== $connection_owner && "" !== $connection_repository) {
            $result = $api->milestones($connection_owner, $connection_repository);
            if (is_wp_error($result)) {
                echo '<div class="notice notice-error"><p>' . esc_html($result->get_error_message()) . "</p></div>";
            } else {
                echo "<h2>" . esc_html__("Milestones", "projectpress") . "</h2><ul>";
                foreach ($result as $item) {
                    echo '<li><a href="' .
                        esc_url($item["html_url"]) .
                        '" target="_blank" rel="noopener noreferrer">' .
                        esc_html($item["title"]) .
                        "</a></li>";
                }
                echo "</ul>";
            }
        } elseif ("actions" === $tab && "" !== $connection_owner && "" !== $connection_repository) {
            $result = $api->workflow_runs($connection_owner, $connection_repository);
            if (is_wp_error($result)) {
                echo '<div class="notice notice-error"><p>' . esc_html($result->get_error_message()) . "</p></div>";
            } else {
                echo "<h2>" . esc_html__("GitHub Actions", "projectpress") . "</h2><ul>";
                foreach ($result as $item) {
                    echo '<li><a href="' .
                        esc_url($item["html_url"]) .
                        '" target="_blank" rel="noopener noreferrer">' .
                        esc_html($item["name"]) .
                        "</a> — " .
                        esc_html($item["status"] . " " . $item["conclusion"]) .
                        "</li>";
                }
                echo "</ul>";
            }
        } elseif ("releases" === $tab && "" !== $connection_owner && "" !== $connection_repository) {
            $result = $api->releases($connection_owner, $connection_repository);
            if (is_wp_error($result)) {
                echo '<div class="notice notice-error"><p>' . esc_html($result->get_error_message()) . "</p></div>";
            } else {
                echo "<h2>" . esc_html__("Releases", "projectpress") . "</h2><ul>";
                foreach ($result as $item) {
                    echo '<li><a href="' .
                        esc_url($item["html_url"]) .
                        '" target="_blank" rel="noopener noreferrer">' .
                        esc_html($item["name"]) .
                        "</a></li>";
                }
                echo "</ul>";
            }
        } else {
            $result = $api->test_connection();
            if (is_wp_error($result)) {
                echo '<div class="notice notice-error"><p>' . esc_html($result->get_error_message()) . "</p></div>";
            } else {
                echo "<h2>" . esc_html__("Connection Overview", "projectpress") . "</h2>";
                echo "<p>" .
                    esc_html__("Authenticated GitHub account:", "projectpress") .
                    " <strong>" .
                    esc_html($result["login"]) .
                    "</strong></p>";
            }
            echo '<p class="text-secondary">' .
                esc_html__(
                    "Additional GitHub views are available as project and provider integration features are enabled.",
                    "projectpress",
                ) .
                "</p>";
        }
        echo "</div></div></div>";
    }

    /**
     * Build an API-safe error payload.
     *
     * @param \WP_Error $error Error object.
     * @return array<string,mixed>
     * @since 1.0.0
     */
    private function rest_error_payload(\WP_Error $error): array {
        $data = $error->get_error_data() ?? [];
        return [
            "success" => false,
            "code" => $error->get_error_code(),
            "message" => $error->get_error_message(),
            "details" => is_array($data) ? $data : [],
        ];
    }

    /**
     * Resolve an HTTP status for a GitHub error.
     *
     * @param \WP_Error $error Error object.
     * @return int
     * @since 1.0.0
     */
    private function rest_error_status(\WP_Error $error): int {
        $data = $error->get_error_data();
        if (is_array($data) && isset($data["http_status"])) {
            return max(400, min(599, absint($data["http_status"])));
        }
        return [
            "github_project_missing" => 404,
            "github_project_forbidden" => 403,
            "github_connection_invalid" => 422,
            "github_connection_duplicate" => 409,
            "github_connection_missing" => 404,
            "github_connection_delete_failed" => 500,
            "github_connection_save_failed" => 500,
            "github_integration_disabled" => 409,
            "github_not_configured" => 400,
            "github_connection_setup_failed" => 500,
            "github_authentication_failed" => 401,
            "github_authorization_failed" => 403,
            "github_resource_not_found" => 404,
            "github_rate_limited" => 429,
        ][$error->get_error_code()] ?? 400;
    }

    /**
     * Register the GitHub plugin REST API routes.
     *
     * @return void
     * @since 1.0.0
     */
    public function register_rest_routes(): void {
        register_rest_route("projectpress/v1", "/github/status", [
            "methods" => WP_REST_Server::READABLE,
            "callback" => [$this, "rest_status"],
            "permission_callback" => static fn(): bool => current_user_can("manage_options") ||
                current_user_can("projectpress_admin_view"),
        ]);
        register_rest_route("projectpress/v1", "/github/connections", [
            "methods" => WP_REST_Server::READABLE,
            "callback" => [$this, "rest_connections"],
            "permission_callback" => static fn(): bool => current_user_can("manage_options") ||
                current_user_can("projectpress_admin_view"),
            "args" => [
                "project_id" => [
                    "required" => true,
                    "sanitize_callback" => "absint",
                    "validate_callback" => static fn($value): bool => absint($value) > 0,
                ],
            ],
        ]);
        register_rest_route("projectpress/v1", "/github/connections", [
            "methods" => WP_REST_Server::CREATABLE,
            "callback" => [$this, "rest_create_connection"],
            "permission_callback" => static fn(): bool => current_user_can("manage_options") ||
                current_user_can("projectpress_projects_edit"),
        ]);
        register_rest_route("projectpress/v1", "/github/connections/(?P<project_id>\d+)/(?P<id>\d+)", [
            "methods" => WP_REST_Server::DELETABLE,
            "callback" => [$this, "rest_delete_connection"],
            "permission_callback" => static fn(): bool => current_user_can("manage_options") ||
                current_user_can("projectpress_projects_edit"),
        ]);
        register_rest_route("projectpress/v1", "/github/webhook", [
            "methods" => WP_REST_Server::CREATABLE,
            "callback" => [$this, "rest_webhook"],
            "permission_callback" => "__return_true",
        ]);
        register_rest_route("projectpress/v1", "/github/test", [
            "methods" => WP_REST_Server::CREATABLE,
            "callback" => [$this, "rest_test"],
            "permission_callback" => static fn(): bool => current_user_can("manage_options") ||
                current_user_can("projectpress_admin_view"),
        ]);
        register_rest_route("projectpress/v1", "/github/repositories", [
            "methods" => WP_REST_Server::READABLE,
            "callback" => [$this, "rest_repositories"],
            "permission_callback" => static fn(): bool => current_user_can("manage_options") ||
                current_user_can("projectpress_admin_view"),
        ]);
    }
    /**
     * Get the status of the GitHub integration.
     *
     * @param WP_REST_Request $request
     * @return WP_REST_Response
     * @since 1.0.0
     */
    public function rest_status(WP_REST_Request $request): WP_REST_Response {
        unset($request);
        $settings = CoreSettings::get_group("github", []) ?? [];
        return rest_ensure_response([
            "enabled" => !empty($settings["github_integration_enabled"]),
            "configured" => "" !== Settings::get_token(),
            "mode" => (string) ($settings["github_sync_mode"] ?? "manual"),
        ]);
    }
    /**
     * Test the GitHub connection.
     *
     * @param WP_REST_Request $request
     * @return WP_REST_Response
     * @since 1.0.0
     */
    public function rest_test(WP_REST_Request $request): WP_REST_Response {
        unset($request);
        $api = new GitHubAPI();
        $result = $api->test_connection();
        if (is_wp_error($result)) {
            LoggerHelper::write_log("GitHub connection test failed: " . $result->get_error_message());
            $payload = $this->rest_error_payload($result);
            $payload["diagnostics"] = $api->connection_diagnostics();
            return new WP_REST_Response(
                $payload,
                $this->rest_error_status($result),
            );
        }
        return rest_ensure_response(["connected" => true, "account" => $result]);
    }
    /**
     * Get the list of GitHub repositories.
     *
     * @param WP_REST_Request $request
     * @return WP_REST_Response
     * @since 1.0.0
     */
    public function rest_repositories(WP_REST_Request $request): WP_REST_Response {
        unset($request);
        $result = new GitHubAPI()->repositories();
        if (is_wp_error($result)) {
            LoggerHelper::write_log("GitHub repository listing failed: " . $result->get_error_message());
            return new WP_REST_Response(
                $this->rest_error_payload($result),
                $this->rest_error_status($result),
            );
        }
        return rest_ensure_response(["repositories" => $result]);
    }

    /**
     * Get the list of GitHub connections for a specific project.
     *
     * @param WP_REST_Request $request
     * @return WP_REST_Response
     * @since 1.0.0
     */
    public function rest_connections(WP_REST_Request $request): WP_REST_Response {
        $result = new ConnectionService()->for_project(absint($request->get_param("project_id")));
        return is_wp_error($result)
            ? new WP_REST_Response(["message" => $result->get_error_message()], 403)
            : rest_ensure_response(["connections" => $result]);
    }

    /**
     * Create a new GitHub connection for a specific project.
     *
     * @param WP_REST_Request $request
     * @return WP_REST_Response
     * @since 1.0.0
     */
    public function rest_create_connection(WP_REST_Request $request): WP_REST_Response {
        $project_id = absint($request->get_param("project_id"));
        $input = $request->get_json_params();
        if (!is_array($input)) {
            $input = [];
        }
        $result = new ConnectionService()->create($project_id, $input);
        if (is_wp_error($result)) {
            LoggerHelper::write_log("GitHub connection creation failed: " . $result->get_error_message());
            return new WP_REST_Response(
                $this->rest_error_payload($result),
                $this->rest_error_status($result),
            );
        }
        return rest_ensure_response(["connection" => $result]);
    }

    /**
     * Delete a GitHub connection for a specific project.
     *
     * @param WP_REST_Request $request
     * @return WP_REST_Response
     * @since 1.0.0
     */
    public function rest_delete_connection(WP_REST_Request $request): WP_REST_Response {
        $result = new ConnectionService()->delete(
            absint($request->get_param("project_id")),
            absint($request->get_param("id")),
        );
        if (is_wp_error($result)) {
            LoggerHelper::write_log("GitHub connection deletion failed: " . $result->get_error_message());
            return new WP_REST_Response(
                $this->rest_error_payload($result),
                $this->rest_error_status($result),
            );
        }
        return rest_ensure_response(["deleted" => true]);
    }
    /**
     * Handle incoming GitHub webhooks.
     *
     * @param WP_REST_Request $request
     * @return WP_REST_Response
     * @since 1.0.0
     */
    public function rest_webhook(WP_REST_Request $request): WP_REST_Response {
        $settings = CoreSettings::get_group("github", []) ?? [];
        if (empty($settings["github_enable_webhooks"])) {
            return new WP_REST_Response(["message" => __("GitHub webhooks are disabled.", "projectpress")], 404);
        }
        $secret = Settings::get_webhook_secret();
        if ("" === $secret) {
            return new WP_REST_Response(
                ["message" => __("The GitHub webhook secret is not configured.", "projectpress")],
                403,
            );
        }
        $signature = (string) $request->get_header("x-hub-signature-256");
        $payload = $request->get_body();
        $expected = "sha256=" . hash_hmac("sha256", $payload, $secret);
        if ("" === $signature || !hash_equals($expected, $signature)) {
            return new WP_REST_Response(
                ["message" => __("The GitHub webhook signature is invalid.", "projectpress")],
                401,
            );
        }
        $delivery_id = sanitize_text_field((string) $request->get_header("x-github-delivery"));
        $event_type = sanitize_key((string) $request->get_header("x-github-event"));
        if ("" === $event_type) {
            return new WP_REST_Response(
                ["message" => __("The GitHub webhook event type is missing.", "projectpress")],
                400,
            );
        }
        if ("" !== $delivery_id && DBHelper::exists("github_events", ["delivery_id" => $delivery_id])) {
            return rest_ensure_response(["received" => true, "duplicate" => true]);
        }
        $id = DBHelper::insert("github_events", [
            "delivery_id" => "" !== $delivery_id ? $delivery_id : null,
            "event_type" => $event_type,
            "payload" => wp_json_encode(json_decode($payload, true)),
            "processed" => 0,
            "received_at" => current_time("mysql", true),
        ]);
        if (false === $id) {
            return new WP_REST_Response(
                ["message" => __("The GitHub webhook event could not be stored.", "projectpress")],
                500,
            );
        }
        do_action("projectpress_github_webhook_received", $event_type, json_decode($payload, true), $delivery_id, $id);
        return rest_ensure_response(["received" => true, "event_id" => (int) $id]);
    }

    /**
     * Register plugin settings.
     *
     * @return void
     * @since 1.0.0
     */
    public function register_settings(): void {
        Includes::get_instance()->settings()->register();
    }

    /**
     * Get the settings page config.
     *
     * @return array
     * @since 1.0.0
     */
    public function get_settings_page(): array {
        return Includes::get_instance()->settings()->get_settings_page();
    }

    /**
     * Sanitize plugin settings.
     *
     * @param mixed $input
     * @return array
     * @since 1.0.0
     */
    public function sanitize_settings($input): array {
        return Includes::get_instance()->settings()->sanitize($input);
    }

    /**
     * Register plugin assets.
     *
     * @return void
     * @since 1.0.0
     */
    public function register_assets(): void {
        new Assets()->register();
    }

    /**
     * Load the text domain.
     *
     * @return void
     * @since 1.0.0
     */
    public function load_textdomain(): void {
        I18n::load_textdomain();
    }

    /**
     * Get the singleton instance.
     *
     * @return self
     * @since 1.0.0
     */
    public static function get_instance(): self {
        return self::$instance ??= new self();
    }
}
