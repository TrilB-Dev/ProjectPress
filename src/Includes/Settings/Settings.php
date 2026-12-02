<?php
/**
 * Public settings facade for ProjectPress.
 *
 * @package ProjectPress
 * @subpackage Includes\Settings
 * @since 1.0.0
 */

namespace ProjectPress\Includes\Settings;

use ProjectPress\Includes\Functions\Helpers\SanitizationHelper;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Provides typed access to ProjectPress settings.
 *
 * @since 1.0.0
 */
final class Settings {
    /**
     * General settings group.
     *
     * @since 1.0.0
     */
    public const GENERAL = 'general';

    /**
     * Project settings group.
     *
     * @since 1.0.0
     */
    public const PROJECTS = 'projects';

    /**
     * Layout settings group.
     *
     * @since 1.0.0
     */
    public const LAYOUT = 'layout';

    /**
     * Access settings group.
     *
     * @since 1.0.0
     */
    public const ACCESS = 'access';

    /**
     * Notifications settings group.
     *
     * @since 1.0.0
     */
    public const NOTIFICATIONS = 'notifications';

    /**
     * Activity settings group.
     *
     * @since 1.0.0
     */
    public const ACTIVITY = 'activity';

    /**
     * Tools settings group.
     *
     * @since 1.0.0
     */
    public const TOOLS = 'tools';

    /**
     * Get a setting value.
     *
     * @param string $key Setting key.
     * @param mixed  $default Default value.
     * @return mixed
     * @since 1.0.0
     */
    public static function get( string $key, $default = null ) {
        return SettingsManager::get( $key, $default );
    }

    /**
     * Get a string setting.
     *
     * @param string $key Setting key.
     * @param string $default Default value.
     * @return string
     * @since 1.0.0
     */
    public static function get_string( string $key, string $default = '' ): string {
        return SanitizationHelper::text( self::get( $key, $default ), $default );
    }

    /**
     * Get a key setting.
     *
     * @param string $key Setting key.
     * @param string $default Default value.
     * @return string
     * @since 1.0.0
     */
    public static function get_key( string $key, string $default = '' ): string {
        return SanitizationHelper::key( self::get( $key, $default ), $default );
    }

    /**
     * Get a slug setting.
     *
     * @param string $key Setting key.
     * @param string $default Default value.
     * @return string
     * @since 1.0.0
     */
    public static function get_slug( string $key, string $default = '' ): string {
        return SanitizationHelper::slug( self::get( $key, $default ), $default );
    }

    /**
     * Get an integer setting.
     *
     * @param string $key Setting key.
     * @param int    $default Default value.
     * @return int
     * @since 1.0.0
     */
    public static function get_int( string $key, int $default = 0 ): int {
        return SanitizationHelper::integer( self::get( $key, $default ), $default );
    }

    /**
     * Get a boolean setting.
     *
     * @param string $key Setting key.
     * @param bool   $default Default value.
     * @return bool
     * @since 1.0.0
     */
    public static function get_bool( string $key, bool $default = false ): bool {
        $value = self::get( $key, $default );
        if ( is_bool( $value ) ) {
            return $value;
        }
        if ( ! is_scalar( $value ) ) {
            return $default;
        }
        $parsed = filter_var( $value, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE );
        return null === $parsed ? $default : $parsed;
    }

    /**
     * Set a setting.
     *
     * @param string $key Setting key.
     * @param mixed  $value Setting value.
     * @return bool Whether the setting was stored.
     * @since 1.0.0
     */
    public static function set( string $key, $value ): bool {
        return SettingsManager::set( $key, $value );
    }

    /**
     * Delete a setting.
     *
     * @param string $key Setting key.
     * @return bool Whether the setting was deleted.
     * @since 1.0.0
     */
    public static function delete( string $key ): bool {
        return SettingsManager::delete( $key );
    }

    /**
     * Determine whether a setting exists.
     *
     * @param string $key Setting key.
     * @return bool Whether the setting exists.
     * @since 1.0.0
     */
    public static function has( string $key ): bool {
        return SettingsManager::has( $key );
    }

    /**
     * Get a settings group.
     *
     * @param string     $group Settings group.
     * @param array|null $default Default value.
     * @return array|null
     * @since 1.0.0
     */
    public static function get_group( string $group, ?array $default = null ): ?array {
        return SettingsManager::get_group( $group ) ?? $default;
    }

    /**
     * Set a settings group.
     *
     * @param string $group Settings group.
     * @param array  $settings Settings values.
     * @return bool Whether the settings were stored.
     * @since 1.0.0
     */
    public static function set_group( string $group, array $settings ): bool {
        return SettingsManager::set_group( $group, $settings );
    }

    /**
     * Register a settings group.
     *
     * @param string $group Settings group.
     * @param array  $defaults Group defaults.
     * @return bool Whether the group was registered.
     * @since 1.0.0
     */
    public static function register_group( string $group, array $defaults = array() ): bool {
        return SettingsManager::register_group( $group, $defaults );
    }

    /**
     * Register a settings key.
     *
     * @param string $key Setting key.
     * @param string $group Settings group.
     * @param mixed  $default Default value.
     * @return bool Whether the key was registered.
     * @since 1.0.0
     */
    public static function register_key( string $key, string $group, $default = null ): bool {
        return SettingsManager::register_key( $key, $group, $default );
    }

    /**
     * Get all settings.
     *
     * @return array<string, array<string, mixed>>
     * @since 1.0.0
     */
    public static function get_all(): array {
        return SettingsManager::get_all();
    }
}
