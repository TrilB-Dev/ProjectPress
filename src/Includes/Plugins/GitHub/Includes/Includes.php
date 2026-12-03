<?php
/**
 *
 * @since 1.0.0
 */
namespace ProjectPress\Includes\Plugins\GitHub\Includes;

use ProjectPress\Includes\Plugins\GitHub\Includes\Settings\Settings;
use ProjectPress\Includes\Plugins\GitHub\API\GitHubAPI;
/**
 * The core plugin class.
 *
 * This is used to define internationalization, admin-specific hooks, and public-facing site hooks.
 *
 * @since 1.0.0
 */
final class Includes {
    /**
     * The single instance of the class.
     *
     * @var self|null
     */
    private static ?self $instance = null;
    /**
     * The settings instance.
     *
     * @var Settings
     */
    private Settings $settings;
    /**
     * GitHub API instance.
     *
     * @var GitHubAPI
     */
    private GitHubAPI $api;
    /**
     * Private constructor to prevent direct instantiation.
     * @since 1.0.0
     */
    private function __construct() {
        $this->settings = new Settings();
        $this->api = new GitHubAPI();
    }
    /**
     * Returns the single instance of the class.
     *
     * @return self The single instance of the class.
     * @since 1.0.0
     */
    public static function get_instance(): self {
        return self::$instance ??= new self();
    }
    /**
     * Initializes the plugin.
     *
     * This method is called to set up the plugin's functionality.
     * @since 1.0.0
     */
    public function init(): void {}
    /**
     * Returns the settings instance.
     *
     * @return Settings The settings instance.
     * @since 1.0.0
     */
    public function settings(): Settings {
        return $this->settings;
    }
}
