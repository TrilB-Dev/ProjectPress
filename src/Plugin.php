<?php
/**
 * Core ProjectPress plugin class.
 *
 * @package ProjectPress
 * @since 1.0.0
 */

namespace ProjectPress;

use ProjectPress\Admin\Admin;
use ProjectPress\API\CompositionRoutes;
use ProjectPress\API\DeliveryRoutes;
use ProjectPress\API\GovernanceRoutes;
use ProjectPress\API\PeopleCommunicationRoutes;
use ProjectPress\API\ProjectMembersRoutes;
use ProjectPress\API\QualityRoutes;
use ProjectPress\API\ReportingRoutes;
use ProjectPress\API\Routes;
use ProjectPress\Assets\Assets;
use ProjectPress\Includes\Core\WP\I18n;
use ProjectPress\Includes\Functions\Helpers\LoaderHelper;
use ProjectPress\Includes\Includes;
use ProjectPress\Includes\Plugins\Plugins;
use ProjectPress\Includes\Project\Integration\ProjectExtensions;
use ProjectPress\Public\Frontend;

/**
 * Define and run the ProjectPress plugin.
 *
 * @since 1.0.0
 */
class Plugin {
    /**
     * Hook loader.
     *
     * @var LoaderHelper
     * @since 1.0.0
     */
    protected LoaderHelper $loader;

    /**
     * Main plugin file path.
     *
     * @var string
     * @since 1.0.0
     */
    protected string $plugin_file;

    /**
     * Sanitized plugin name.
     *
     * @var string
     * @since 1.0.0
     */
    protected string $plugin_name;

    /**
     * Core includes registry.
     *
     * @var Includes
     * @since 1.0.0
     */
    protected Includes $includes;

    /**
     * Asset manager.
     *
     * @var Assets
     * @since 1.0.0
     */
    protected Assets $assets;

    /**
     * Administration manager.
     *
     * @var Admin
     * @since 1.0.0
     */
    protected Admin $admin;

    /**
     * Public frontend manager.
     *
     * @var Frontend
     * @since 1.0.0
     */
    protected Frontend $frontend;

    /**
     * Internal and external plugin registry.
     *
     * @var Plugins
     * @since 1.0.0
     */
    protected Plugins $plugins;

    /**
     * Plugin version.
     *
     * @var string
     * @since 1.0.0
     */
    protected string $version;

    /**
     * Initialize plugin properties and core hooks.
     *
     * @param string $plugin_file Main plugin file.
     * @param string $plugin_name Plugin name.
     * @param string $version Plugin version.
     * @since 1.0.0
     */
    public function __construct(
        string $plugin_file = PROJECTPRESS_FILE,
        string $plugin_name = PROJECTPRESS_NAME,
        string $version = PROJECTPRESS_VERSION,
    ) {
        /**
         * Main plugin file.
         *
         * @since 1.0.0
         */
        $this->plugin_file = $plugin_file;
        /**
         * Sanitized plugin name.
         *
         * @since 1.0.0
         */
        $this->plugin_name = sanitize_key($plugin_name);
        /**
         * Plugin version.
         *
         * @since 1.0.0
         */
        $this->version = $version;
        /**
         * Loader helper.
         *
         * @since 1.0.0
         */
        $this->loader = new LoaderHelper();
        /**
         * Set up localization.
         *
         * @since 1.0.0
         */
        $this->set_locale();
        /**
         * Define core hooks.
         *
         * @since 1.0.0
         */
        $this->define_core_hooks();
    }

    /**
     * Register locale loading.
     *
     * @return void
     * @since 1.0.0
     */
    private function set_locale(): void {
        $i18n = new I18n($this->plugin_name, null, $this->plugin_file);
        $this->loader->add_action("plugins_loaded", $i18n, "load_plugin_textdomain");
    }

    /**
     * Define core actions and filters.
     *
     * @return void
     * @since 1.0.0
     */
    private function define_core_hooks(): void {
        /**
         * Include core classes and initialize properties.
         *
         * @since 1.0.0
         */
        $this->includes = Includes::get_instance();
        /**
         * Assets helper.
         *
         * @since 1.0.0
         */
        $this->assets = new Assets();
        /**
         * Register assets.
         *
         * @since 1.0.0
         */
        $this->assets->register();
        /**
         * Admin helper.
         *
         * @since 1.0.0
         */
        $this->admin = new Admin($this->assets);
        /**
         * Frontend helper.
         *
         * @since 1.0.0
         */
        $this->frontend = new Frontend();
        /**
         * Plugins helper.
         *
         * @since 1.0.0
         */
        $this->plugins = Plugins::get_instance();

        $this->loader->add_action("init", $this->includes, "init");
        $this->loader->add_action("init", $this->plugins, "init", -10);
        $this->loader->add_action("init", ProjectExtensions::class, "register", -5);

        $this->loader->add_action("rest_api_init", Routes::class, "register_routes");
        $this->loader->add_action("rest_api_init", ProjectMembersRoutes::class, "register_routes");
        $this->loader->add_action("rest_api_init", GovernanceRoutes::class, "register_routes");
        $this->loader->add_action("rest_api_init", QualityRoutes::class, "register_routes");
        $this->loader->add_action("rest_api_init", DeliveryRoutes::class, "register_routes");
        $this->loader->add_action("rest_api_init", PeopleCommunicationRoutes::class, "register_routes");
        $this->loader->add_action("rest_api_init", ReportingRoutes::class, "register_routes");
        $this->loader->add_action("rest_api_init", CompositionRoutes::class, "register_routes");

        $this->loader->add_action("admin_menu", $this->admin, "register_admin_menu");
        $this->loader->add_action("admin_enqueue_scripts", $this->assets, "enqueue_admin");
        $this->loader->add_action("wp_enqueue_scripts", $this->assets, "enqueue_frontend");

        $this->loader->add_filter("rest_post_dispatch", ProjectExtensions::class, "rest_response", 10, 3);
        $this->loader->add_filter("projectpress_project_workspace_tabs", ProjectExtensions::class, "workspace_tabs");
        $this->loader->add_filter(
            "projectpress_project_related_entities",
            ProjectExtensions::class,
            "related_entities",
        );
        $this->loader->add_filter("the_content", $this->frontend, "filter_content");
        $this->loader->add_filter("body_class", $this->frontend, "body_classes");
    }

    /**
     * Execute registered WordPress hooks.
     *
     * @return void
     * @since 1.0.0
     */
    public function run(): void {
        $this->loader->run();
    }

    /**
     * Get the plugin name.
     *
     * @return string
     * @since 1.0.0
     */
    public function get_plugin_name(): string {
        return $this->plugin_name;
    }

    /**
     * Get the main plugin file.
     *
     * @return string
     * @since 1.0.0
     */
    public function get_plugin_file(): string {
        return $this->plugin_file;
    }

    /**
     * Get the core includes registry.
     *
     * @return Includes
     * @since 1.0.0
     */
    public function get_includes(): Includes {
        return $this->includes;
    }

    /**
     * Get the asset manager.
     *
     * @return Assets
     * @since 1.0.0
     */
    public function get_assets(): Assets {
        return $this->assets;
    }

    /**
     * Get the administration manager.
     *
     * @return Admin
     * @since 1.0.0
     */
    public function get_admin(): Admin {
        return $this->admin;
    }

    /**
     * Get the public frontend manager.
     *
     * @return Frontend
     * @since 1.0.0
     */
    public function get_frontend(): Frontend {
        return $this->frontend;
    }

    /**
     * Get the plugin registry.
     *
     * @return Plugins
     * @since 1.0.0
     */
    public function get_plugins(): Plugins {
        return $this->plugins;
    }

    /**
     * Register an external or internal plugin extension.
     *
     * @param callable $extension Extension callback.
     * @return self
     * @since 1.0.0
     */
    public function register_extension(callable $extension): self {
        $this->includes->register_extension($extension);
        return $this;
    }

    /**
     * Get the WordPress hook loader.
     *
     * @return LoaderHelper
     * @since 1.0.0
     */
    public function get_loader(): LoaderHelper {
        return $this->loader;
    }

    /**
     * Get the plugin version.
     *
     * @return string
     * @since 1.0.0
     */
    public function get_version(): string {
        return $this->version;
    }
}
