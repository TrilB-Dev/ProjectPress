<?php
/**
 * Define the activation functionality for the plugin.
 *
 * Handles the registration and execution of activation callbacks.
 *
 * @since 1.0.0
 *
 * @package    ProjectPress
 * @subpackage ProjectPress/Includes/Core/WP
 */
namespace ProjectPress\Includes\Core\WP;

use ProjectPress\Includes\Core\Capabilities;
use ProjectPress\Includes\Core\Defaults;
use ProjectPress\Includes\Core\Roles;
use ProjectPress\Includes\Includes;
use ProjectPress\Includes\Plugins\Plugins;
use ProjectPress\Includes\Settings\SettingsManager;
use ProjectPress\Includes\Settings\Settings;

if (!defined("ABSPATH")) {
    exit();
}

final class Activator {
    /**
     * Registered activation callbacks.
     *
     * @var array<int, callable>
     */
    private static array $callbacks = [];

    /**
     * Register extension activation callbacks.
     *
     * @param callable $callback Callback invoked during activation.
     * @return void
     */
    public static function register(callable $callback): void {
        self::$callbacks[] = $callback;
    }

    /**
     * Run ProjectPress and extension activation tasks.
     *
     * @param array<int, callable>|null $callbacks Optional callbacks for this run.
     * @return void
     */
    public static function activate(?array $callbacks = null): void {
        if (function_exists("load_plugin_textdomain") && defined("PROJECTPRESS_FILE")) {
            load_plugin_textdomain(
                "projectpress",
                false,
                dirname(plugin_basename(PROJECTPRESS_FILE)) . "/languages",
            );
        }

        Settings::register_group("setup", [
            "first_install_complete" => false,
            "onboarding_steps_complete" => 0,
        ]);

        Plugins::get_instance()->init();
        Includes::get_instance()->init();
        Database::install();
        Database::update();
        Roles::install();
        Capabilities::install();
        SettingsManager::install();
        Defaults::install_defaults();

        foreach ($callbacks ?? self::$callbacks as $callback) {
            call_user_func($callback);
        }

        flush_rewrite_rules();
    }
}
