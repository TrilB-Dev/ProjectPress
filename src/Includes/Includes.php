<?php
/**
 * ProjectPress core include and extension registration.
 *
 * @package ProjectPress
 * @subpackage Includes
 * @since 1.0.0
 */

namespace ProjectPress\Includes;

use ProjectPress\Includes\Core\Capabilities;
use ProjectPress\Includes\Core\WP\WPLoader;
use ProjectPress\Includes\Functions\Helpers\LoggerHelper;
use ProjectPress\Includes\Pages\CronJobs;
use ProjectPress\Includes\Pages\PostTypes;
use ProjectPress\Includes\Pages\Shortcodes;
use ProjectPress\Includes\Pages\Taxonomies;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Register the core ProjectPress includes and extension callbacks.
 *
 * @since 1.0.0
 */
final class Includes {
    /**
     * Singleton instance.
     *
     * @var self|null
     * @since 1.0.0
     */
    private static ?self $instance = null;

    /**
     * Registered extension callbacks.
     *
     * @var array<int, callable>
     * @since 1.0.0
     */
    private array $extensions = array();

    /**
     * Whether core ProjectPress components have been initialized.
     *
     * @var bool
     * @since 1.0.0
     */
    private bool $initialized = false;

    /**
     * Initialize the includes registry.
     *
     * @since 1.0.0
     */
    private function __construct() {
        LoggerHelper::write_log( 'ProjectPress includes initialized.' );
    }

    /**
     * Return the singleton includes instance.
     *
     * @return self
     * @since 1.0.0
     */
    public static function get_instance(): self {
        return self::$instance ??= new self();
    }

    /**
     * Register core ProjectPress components once.
     *
     * @return void
     * @since 1.0.0
     */
    public function register_core(): void {
        if ( $this->initialized ) {
            return;
        }

        Capabilities::install();
        PostTypes::register();
        Taxonomies::register();
        Shortcodes::register();
        CronJobs::register();

        $this->initialized = true;
    }

    /**
     * Initialize core components and registered extensions.
     *
     * @return void
     * @since 1.0.0
     */
    public function init(): void {
        $this->register_core();

        foreach ( $this->extensions as $extension ) {
            call_user_func( $extension, $this );
        }
    }

    /**
     * Register or immediately execute an extension callback.
     *
     * @param callable $extension Extension callback.
     * @return self
     * @since 1.0.0
     */
    public function register_extension( callable $extension ): self {
        if ( $this->initialized ) {
            call_user_func( $extension, $this );
        } else {
            $this->extensions[] = $extension;
        }

        return $this;
    }

    /**
     * Register initialization on the WordPress loader.
     *
     * @param WPLoader $loader WordPress hook loader.
     * @param string $hook WordPress hook name.
     * @param int $priority Hook priority.
     * @return self
     * @since 1.0.0
     */
    public function register_hooks( WPLoader $loader, string $hook = 'init', int $priority = 10 ): self {
        $loader->add_action( $hook, $this, 'init', $priority, 0 );
        return $this;
    }

    /**
     * Determine whether core components are initialized.
     *
     * @return bool
     * @since 1.0.0
     */
    public function is_initialized(): bool {
        return $this->initialized;
    }
}
