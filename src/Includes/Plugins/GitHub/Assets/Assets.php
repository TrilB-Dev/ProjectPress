<?php
/**
 * Assets class for GitHub plugin.
 *
 * @package ProjectPress\Includes\Plugins\GitHub\Assets
 */
namespace ProjectPress\Includes\Plugins\GitHub\Assets;

use ProjectPress\Assets\Assets as RootAssets;
use ProjectPress\Includes\Functions\Helpers\LoaderHelper;

final class Assets extends RootAssets {
    /**
     * Registers the asset filters for the GitHub plugin.
     *
     * @since 1.0.0
     */
    public function register(): void {
        new LoaderHelper()
            ->register_component($this, [
                [
                    "type" => "filter",
                    "hook" => "projectpress_admin_assets",
                    "callback" => "register_admin_assets",
                    "accepted_args" => 2,
                ],
                [
                    "type" => "filter",
                    "hook" => "projectpress_frontend_assets",
                    "callback" => "register_frontend_assets",
                    "accepted_args" => 2,
                ],
            ])
            ->run();
        add_filter("script_loader_tag", [$this, "add_crossorigin_attribute"], 10, 3);
    }
    /**
     * Register GitHub asset definitions for the admin context.
     *
     * @param array  $assets The existing asset bundle.
     * @param string $context The current asset context.
     * @return array The updated asset bundle.
     */
    public function register_admin_assets(array $assets, string $context = "admin"): array {
        if ("admin" !== $context) {
            return $assets;
        }

        $current_page = isset($_GET["page"]) ? sanitize_text_field(wp_unslash($_GET["page"])) : "";
        $current_group = isset($_GET["group"]) ? sanitize_text_field(wp_unslash($_GET["group"])) : "";
        $current_tab = isset($_GET["tab"]) ? sanitize_text_field(wp_unslash($_GET["tab"])) : "";

        if ("projectpress" === $current_page && "settings" === $current_group && "plugins" === $current_tab) {
            $assets["scripts"][] = [
                "handle" => "projectpress-github-plugin-settings",
                "src" => PROJECTPRESS_PLUGINS_URL . "/GitHub/Assets/dist/js/admin.plugins.github.js",
                "deps" => ["projectpress-bootstrap"],
                "version" => PROJECTPRESS_VERSION,
                "in_footer" => true,
            ];
        }

        if ("projectpress-github" === $current_page) {
            $assets["styles"][] = [
                "handle" => "projectpress-github-plugin-admin",
                "src" => PROJECTPRESS_PLUGINS_URL . "/GitHub/Assets/dist/css/admin.plugins.github.css",
                "deps" => ["projectpress-admin-ui"],
                "version" => PROJECTPRESS_VERSION,
            ];
            $assets["scripts"][] = [
                "handle" => "projectpress-github-plugin-admin",
                "src" => PROJECTPRESS_PLUGINS_URL . "/GitHub/Assets/dist/js/admin.plugins.github.js",
                "deps" => ["projectpress-bootstrap", "projectpress-admin-ui"],
                "version" => PROJECTPRESS_VERSION,
                "in_footer" => true,
            ];
        }

        return $assets;
    }
    /**
     * Register GitHub asset definitions for the frontend context.
     *
     * @param array  $assets The existing asset bundle.
     * @param string $context The current asset context.
     * @return array The updated asset bundle.
     */
    public function register_frontend_assets(array $assets, string $context = "frontend"): array {
        if ("frontend" !== $context) {
            return $assets;
        }

        return $assets;
    }
    /**
     * Add the crossorigin attribute to a registered GitHub script.
     *
     * @param string $tag The complete script tag.
     * @param string $handle The registered script handle.
     * @param string $src The script source URL.
     * @return string
     */
    public function add_crossorigin_attribute(string $tag, string $handle, string $src): string {
        if ("projectpress-github-plugin-settings" === $handle) {
            $tag = '<script src="' . esc_url($src) . '" crossorigin="anonymous"></script>' . "\n";
        }

        return $tag;
    }
}
