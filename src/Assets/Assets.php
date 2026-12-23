<?php
/**
 * ProjectPress Assets
 *
 * @package ProjectPress
 * @subpackage Assets
 * @since 1.0.0
 */
namespace ProjectPress\Assets;

use ProjectPress\Includes\Functions\Helpers\ImageHelper;
use ProjectPress\Includes\Functions\Helpers\LoaderHelper;
use ProjectPress\Includes\Functions\Helpers\RequestHelper;
use ProjectPress\Includes\Functions\Helpers\SanitizationHelper;

if (!defined("ABSPATH")) {
    exit();
}

class Assets {
    /**
     * Array to hold registered assets for different pages.
     *
     * @var array
     * @since 1.0.0
     */
    private array $pages = [];
    /**
     * Array to hold registered asset groups.
     *
     * @var array
     * @since 1.0.0
     */
    private array $groups = [];
    /**
     * Array to hold registered asset tabs.
     *
     * @var array
     * @since 1.0.0
     */
    private array $tabs = [];
    /**
     * Array to hold registered project assets.
     *
     * @var array
     * @since 1.0.0
     */
    private array $projects = [];
    /**
     * Array to hold registered overview assets.
     *
     * @var array
     * @since 1.0.0
     */
    private array $overviews = [];
    /**
     * Array to hold registered governance assets.
     *
     * @var array
     * @since 1.0.0
     */
    private array $governances = [];
    /**
     * Registers the default assets for the plugin.
     *
     * @return void
     */
    public function register(): void {
        new LoaderHelper()
            ->register_component($this, [
                [
                    "type" => "filter",
                    "hook" => "projectpress_base_assets",
                    "callback" => "default_assets",
                    "priority" => 90,
                    "accepted_args" => 2,
                ],
                [
                    "type" => "action",
                    "hook" => "wp_enqueue_scripts",
                    "callback" => "enqueue_frontend",
                ],
                [
                    "type" => "action",
                    "hook" => "admin_enqueue_scripts",
                    "callback" => "enqueue_admin",
                ],
            ])
            ->run();
    }
    /**
     * Registers assets for a specific page.
     *
     * @param string $page The page identifier.
     * @param array  $assets The assets to register for the page.
     * @return void
     */
    public function register_page(string $page, array $assets): void {
        $page = SanitizationHelper::key($page);
        $this->pages[$page] = [
            "styles" => array_merge($this->pages[$page]["styles"] ?? [], $assets["styles"] ?? []),
            "scripts" => array_merge($this->pages[$page]["scripts"] ?? [], $assets["scripts"] ?? []),
        ];
    }
    /**
     * Registers assets for a specific group.
     *
     * @param string $group The group identifier.
     * @param array  $assets The assets to register for the group.
     * @return void
     */
    public function register_group(string $group, array $assets): void {
        $group = SanitizationHelper::key($group);
        $this->groups[$group] = [
            "styles" => array_merge($this->groups[$group]["styles"] ?? [], $assets["styles"] ?? []),
            "scripts" => array_merge($this->groups[$group]["scripts"] ?? [], $assets["scripts"] ?? []),
        ];
    }
    /**
     * Registers assets for a specific tab.
     *
     * @param string $tab The tab identifier.
     * @param array  $assets The assets to register for the tab.
     * @return void
     */
    public function register_tab(string $tab, array $assets): void {
        $tab = SanitizationHelper::key($tab);
        $this->tabs[$tab] = [
            "styles" => array_merge($this->tabs[$tab]["styles"] ?? [], $assets["styles"] ?? []),
            "scripts" => array_merge($this->tabs[$tab]["scripts"] ?? [], $assets["scripts"] ?? []),
        ];
    }
    /**
     * Registers assets for a specific project.
     *
     * @param string $project The project identifier.
     * @param array  $assets The assets to register for the project.
     * @return void
     */
    public function register_project(string $project, array $assets): void {
        $project = SanitizationHelper::key($project);
        $this->projects[$project] = [
            "styles" => array_merge($this->projects[$project]["styles"] ?? [], $assets["styles"] ?? []),
            "scripts" => array_merge($this->projects[$project]["scripts"] ?? [], $assets["scripts"] ?? []),
        ];
    }
    /**
     * Registers assets for a specific overview.
     *
     * @param string $overview The overview identifier.
     * @param array  $assets The assets to register for the overview.
     * @return void
     */
    public function register_overview(string $overview, array $assets): void {
        $overview = SanitizationHelper::key($overview);
        $this->overviews[$overview] = [
            "styles" => array_merge($this->overviews[$overview]["styles"] ?? [], $assets["styles"] ?? []),
            "scripts" => array_merge($this->overviews[$overview]["scripts"] ?? [], $assets["scripts"] ?? []),
        ];
    }
    /**
     * Registers assets for a specific governance.
     *
     * @param string $governance The governance identifier.
     * @param array  $assets The assets to register for the governance.
     * @return void
     */
    public function register_governance(string $governance, array $assets): void {
        $governance = SanitizationHelper::key($governance);
        $this->governances[$governance] = [
            "styles" => array_merge($this->governances[$governance]["styles"] ?? [], $assets["styles"] ?? []),
            "scripts" => array_merge($this->governances[$governance]["scripts"] ?? [], $assets["scripts"] ?? []),
        ];
    }
    /**
     * Returns the default assets for the plugin.
     *
     * @param array  $assets The current assets.
     * @param string $context The context (e.g., 'frontend', 'admin').
     * @return array The default assets.
     */
    public function default_assets(array $assets, string $context): array {
        $defaults = [
            "styles" => [
                [
                    "handle" => "projectpress-wp-override",
                    "src" => PROJECTPRESS_ASSETS_URL . "/dist/css/wpoverride.css",
                    "deps" => ["forms"],
                ],
                [
                    "handle" => "projectpress-bootstrap",
                    "src" => PROJECTPRESS_ASSETS_URL . "/dist/css/bootstrap.css",
                    "version" => "5.3.8",
                    "deps" => ["projectpress-wp-override"],
                ],
                [
                    "handle" => "projectpress-bootstrap-select",
                    "src" => PROJECTPRESS_ASSETS_URL . "/dist/css/bootstrap-select.min.css",
                    "version" => "1.2.2",
                    "deps" => ["projectpress-bootstrap"],
                ],
                [
                    "handle" => "projectpress-bs-country-data",
                    "src" => PROJECTPRESS_ASSETS_URL . "/dist/css/bs-country-data.min.css",
                    "version" => "1.0.4",
                    "deps" => ["projectpress-bootstrap-select"],
                ],
                [
                    "handle" => "projectpress-admin-ui",
                    "src" => PROJECTPRESS_ASSETS_URL . "/dist/css/admin.ui.css",
                    "version" => PROJECTPRESS_VERSION,
                    "deps" => ["projectpress-bootstrap"],
                ],
            ],
            "scripts" => [
                [
                    "handle" => "projectpress-bootstrap",
                    "src" => PROJECTPRESS_ASSETS_URL . "/dist/js/bootstrap.js",
                    "version" => "5.3.8",
                    "in_footer" => true,
                ],
                [
                    "handle" => "projectpress-bootstrap-select",
                    "src" => PROJECTPRESS_ASSETS_URL . "/dist/js/bootstrap-select.min.js",
                    "version" => "1.2.2",
                    "deps" => ["projectpress-bootstrap"],
                    "in_footer" => true,
                ],
                [
                    "handle" => "projectpress-bs-country-data",
                    "src" => PROJECTPRESS_ASSETS_URL . "/dist/js/bs-country-data.min.js",
                    "version" => "1.0.4",
                    "deps" => ["projectpress-bootstrap-select"],
                    "in_footer" => true,
                ],
                [
                    "handle" => "projectpress-admin-ui",
                    "src" => PROJECTPRESS_ASSETS_URL . "/dist/js/admin.ui.js",
                    "version" => PROJECTPRESS_VERSION,
                    "deps" => ["projectpress-bootstrap"],
                    "in_footer" => true,
                ],
            ],
        ];

        return ["base" => $defaults] + $defaults;
    }

    /**
     * Enqueues the frontend assets for the plugin.
     *
     * @return void
     * @since 1.0.0
     */
    public function enqueue_frontend(): void {
        if (!is_singular("projectpress_page")) {
            return;
        }

        $assets = apply_filters("projectpress_base_assets", [], "frontend");
        $this->enqueue_registered("frontend", [
            "styles" => array_merge($assets["base"]["styles"] ?? [], [
                [
                    "handle" => "projectpress-public",
                    "src" => PROJECTPRESS_ASSETS_URL . "/dist/css/public.css",
                    "version" => PROJECTPRESS_VERSION,
                ],
            ]),
            "scripts" => array_merge($assets["base"]["scripts"] ?? [], [
                [
                    "handle" => "projectpress-public",
                    "src" => PROJECTPRESS_ASSETS_URL . "/dist/js/public.js",
                    "version" => PROJECTPRESS_VERSION,
                    "in_footer" => true,
                ],
            ]),
        ]);
    }
    /**
     * Enqueues the admin assets for the plugin.
     *
     * @param string $hook_suffix The current admin page hook suffix.
     * @return void
     * @since 1.0.0
     */
    public function enqueue_admin(string $hook_suffix): void {
        if (false === strpos($hook_suffix, "projectpress")) {
            return;
        }

        $page = RequestHelper::get_key("page", "projectpress");
        $group = RequestHelper::get_key("group", "");
        $tab = RequestHelper::get_key("tab", "");
        $project = RequestHelper::get_key("p", "");
        $overview = RequestHelper::get_key("o", "");
        $governance = RequestHelper::get_key("g", "");
        $registered = [];
        $registered = $this->merge_registered_assets($registered, $this->pages[$page] ?? []);
        if ("" !== $group) {
            $registered = $this->merge_registered_assets($registered, $this->groups[$group] ?? []);
        }
        if ("" !== $tab) {
            $registered = $this->merge_registered_assets($registered, $this->tabs[$tab] ?? []);
        }
        if ("" !== $project) {
            $registered = $this->merge_registered_assets($registered, $this->projects[$project] ?? []);
        }
        if ("" !== $overview) {
            $registered = $this->merge_registered_assets($registered, $this->overviews[$overview] ?? []);
        }
        if ("" !== $governance) {
            $registered = $this->merge_registered_assets($registered, $this->governances[$governance] ?? []);
        }
        $base = apply_filters("projectpress_base_assets", [], "admin");
        $this->enqueue_registered("admin", [
            "styles" => array_merge($base["styles"] ?? [], $registered["styles"] ?? []),
            "scripts" => array_merge(
                $base["scripts"] ?? [],
                [
                    [
                        "handle" => "projectpress-admin-ajax",
                        "src" => PROJECTPRESS_ASSETS_URL . "/dist/js/admin.ajax.js",
                        "version" => PROJECTPRESS_VERSION,
                        "deps" => ["projectpress-bootstrap"],
                        "in_footer" => true,
                    ],
                ],
                $registered["scripts"] ?? [],
            ),
        ]);
    }
    /**
     * Enqueues the registered assets for a given context.
     *
     * @param string $context The context (e.g., 'frontend', 'admin').
     * @param array  $assets The assets to enqueue.
     * @return void
     * @since 1.0.0
     */
    protected function enqueue_registered(string $context, array $assets): void {
        $assets = apply_filters("projectpress_" . $context . "_assets", $assets, $context);
        $this->enqueue_bundle($assets);
    }

    /**
     * Merge registered style and script bundles once by handle.
     *
     * @param array<string, array<int, array<string, mixed>>> $target Current bundle.
     * @param array<string, array<int, array<string, mixed>>> $source Registered bundle.
     * @return array<string, array<int, array<string, mixed>>>
     */
    private function merge_registered_assets(array $target, array $source): array {
        $target["styles"] = array_merge($target["styles"] ?? [], $source["styles"] ?? []);
        $target["scripts"] = array_merge($target["scripts"] ?? [], $source["scripts"] ?? []);

        foreach (["styles", "scripts"] as $type) {
            $seen = [];
            $unique = [];
            foreach ($target[$type] ?? [] as $asset) {
                $handle = (string) ($asset["handle"] ?? "");
                if ("" !== $handle && isset($seen[$handle])) {
                    continue;
                }
                if ("" !== $handle) {
                    $seen[$handle] = true;
                }
                $unique[] = $asset;
            }
            $target[$type] = $unique;
        }

        return $target;
    }
    /**
     * Enqueues a bundle of assets (styles and scripts).
     *
     * @param array $assets The assets to enqueue.
     * @return void
     * @since 1.0.0
     */
    protected function enqueue_bundle(array $assets): void {
        $enqueued_styles = [];
        foreach ($assets["styles"] ?? [] as $style) {
            $handle = (string) ($style["handle"] ?? "");
            if ("" === $handle || isset($enqueued_styles[$handle])) {
                continue;
            }
            $enqueued_styles[$handle] = true;
            LoaderHelper::enqueue_style(
                $style["handle"],
                $style["src"],
                $style["deps"] ?? [],
                $style["version"] ?? PROJECTPRESS_VERSION,
                $style["media"] ?? "all",
            );
        }
        $enqueued_scripts = [];
        foreach ($assets["scripts"] ?? [] as $script) {
            $handle = (string) ($script["handle"] ?? "");
            if ("" === $handle || isset($enqueued_scripts[$handle])) {
                continue;
            }
            $enqueued_scripts[$handle] = true;
            LoaderHelper::enqueue_script(
                $script["handle"],
                $script["src"],
                $script["deps"] ?? [],
                $script["version"] ?? PROJECTPRESS_VERSION,
                $script["in_footer"] ?? true,
            );
            if (isset($script["localize"]["object_name"], $script["localize"]["data"])) {
                LoaderHelper::localize_script(
                    $script["handle"],
                    $script["localize"]["object_name"],
                    $script["localize"]["data"],
                );
            }
        }

        if (wp_script_is("projectpress-admin-ui", "enqueued")) {
            LoaderHelper::localize_script("projectpress-admin-ui", "projectpressOnboarding", [
                "ajaxUrl" => admin_url("admin-ajax.php"),
                "nonce" => wp_create_nonce("projectpress_dismiss_onboarding"),
            ]);
        }

        $route = $this->current_admin_route();
        $settings_page = "projectpress" === $route["page"] && "settings" === $route["group"];
        $plugin_tab = in_array($route["tab"], ["plugins", "third-party"], true);

        if ($settings_page && $plugin_tab) {
            $settings_config = [
                "ajaxUrl" => admin_url("admin-ajax.php"),
                "nonce" => wp_create_nonce("projectpress_settings_tabs"),
                "pluginNonce" => wp_create_nonce("wp_rest"),
                "pluginSettingsNonce" => wp_create_nonce("wp_rest"),
                "restUrl" => rest_url("projectpress/v1/"),
                "restNonce" => wp_create_nonce("wp_rest"),
            ];
            foreach (["projectpress-admin-settings", "projectpress-admin-plugins"] as $handle) {
                if (wp_script_is($handle, "enqueued")) {
                    LoaderHelper::localize_script($handle, "projectpressSettingsTabs", $settings_config);
                }
            }
            if (wp_script_is("projectpress-admin-ajax", "enqueued")) {
                LoaderHelper::localize_script("projectpress-admin-ajax", "projectpressManager", [
                    "restUrl" => rest_url("projectpress/v1/"),
                    "restNonce" => wp_create_nonce("wp_rest"),
                    "nonce" => wp_create_nonce("wp_rest"),
                ]);
            }
        }
        if (
            "projectpress" === $route["page"] &&
            in_array($route["group"], ["wiki-manager", "wikis"], true) &&
            wp_script_is("projectpress-admin", "enqueued")
        ) {
            LoaderHelper::localize_script("projectpress-admin", "projectpressManager", [
                "ajaxUrl" => admin_url("admin-ajax.php"),
                "nonce" => wp_create_nonce("projectpress_manage"),
            ]);
        }
    }

    /**
     * Get the current admin route values.
     *
     * @return array{page:string,group:string,tab:string}
     */
    private function current_admin_route(): array {
        return [
            "page" => RequestHelper::get_key("page", ""),
            "group" => RequestHelper::get_key("group", ""),
            "tab" => RequestHelper::get_key("tab", ""),
        ];
    }
    /**
     * Retrieves the URL of an image asset.
     *
     * @param string $file The image file name.
     * @return string The URL of the image asset.
     * @since 1.0.0
     */
    public static function get_image(string $file): string {
        return ImageHelper::get_image_url("core", $file);
    }
}
