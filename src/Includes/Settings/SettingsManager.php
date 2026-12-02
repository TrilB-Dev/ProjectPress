<?php
/**
 * ProjectPress settings storage manager.
 *
 * @package ProjectPress
 * @subpackage Includes\Settings
 * @since 1.0.0
 */

namespace ProjectPress\Includes\Settings;

use ProjectPress\Includes\Core\WP\Database;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Manage ProjectPress settings registration and database storage.
 *
 * @since 1.0.0
 */
final class SettingsManager {
    /**
     * Registered settings groups.
     *
     * @var array<string, array<string, mixed>>
     */
    private static array $registered_groups = array();

    /**
     * Registered settings keys by group.
     *
     * @var array<string, string>
     */
    private static array $registered_keys = array();

    /**
     * Get the settings table name.
     *
     * @return string
     * @since 1.0.0
     */
    public static function table_name(): string {
        return Database::table_name( 'settings' );
    }

    /**
     * Install settings storage and defaults.
     *
     * @return void
     * @since 1.0.0
     */
    public static function install(): void {
        Database::install();
        CoreSettings::register();
        foreach ( self::registered_defaults() as $group => $settings ) {
            $stored = self::get_group( $group ) ?? array();
            self::set_group( $group, array_merge( $settings, $stored ) );
        }
    }

    /**
     * Get a setting value.
     *
     * @param string $key Setting key.
     * @param mixed  $default Default value.
     * @return mixed
     * @since 1.0.0
     */
    public static function get( string $key, $default = null ) {
        foreach ( self::get_all() as $settings ) {
            if ( is_array( $settings ) && array_key_exists( $key, $settings ) ) {
                return $settings[ $key ];
            }
        }
        return self::registered_default( $key, $default );
    }

    /**
     * Set a setting value.
     *
     * @param string $key Setting key.
     * @param mixed  $value Setting value.
     * @return bool Whether the setting was stored.
     * @since 1.0.0
     */
    public static function set( string $key, $value ): bool {
        $group = self::group_for_key( $key );
        $settings = self::get_group( $group ) ?? array();
        $settings[ sanitize_key( $key ) ] = $value;
        return self::set_group( $group, $settings );
    }

    /**
     * Delete a setting value.
     *
     * @param string $key Setting key.
     * @return bool Whether the setting was deleted.
     * @since 1.0.0
     */
    public static function delete( string $key ): bool {
        $group = self::group_for_key( $key );
        $settings = self::get_group( $group );
        if ( ! is_array( $settings ) || ! array_key_exists( $key, $settings ) ) {
            return false;
        }
        unset( $settings[ $key ] );
        return self::set_group( $group, $settings );
    }

    /**
     * Determine whether a setting exists.
     *
     * @param string $key Setting key.
     * @return bool Whether the setting exists.
     * @since 1.0.0
     */
    public static function has( string $key ): bool {
        foreach ( self::get_all() as $settings ) {
            if ( is_array( $settings ) && array_key_exists( $key, $settings ) ) {
                return true;
            }
        }
        return false;
    }

    /**
     * Get all settings.
     *
     * @return array<string, array<string, mixed>>
     * @since 1.0.0
     */
    public static function get_all(): array {
        global $wpdb;
        $rows = $wpdb->get_results( 'SELECT setting_group, setting_value FROM ' . self::table_name(), ARRAY_A );
        $settings = self::registered_defaults();
        foreach ( $rows ?: array() as $row ) {
            $group = self::logical_group( $row['setting_group'] );
            $stored = maybe_unserialize( $row['setting_value'] );
            if ( ! is_array( $stored ) ) {
                continue;
            }
            $settings[ $group ] = array_merge( $settings[ $group ] ?? array(), $stored );
        }
        return $settings;
    }

    /**
     * Get canonical core settings defaults.
     *
     * @return array<string, array<string, mixed>>
     * @since 1.0.0
     */
    public static function defaults(): array {
        return CoreSettings::defaults();
    }

    /**
     * Get a settings group.
     *
     * @param string $group Settings group.
     * @return array|null
     * @since 1.0.0
     */
    public static function get_group( string $group ): ?array {
        global $wpdb;
        $group = self::normalize_group( $group );
        $value = $wpdb->get_var(
            $wpdb->prepare(
                'SELECT setting_value FROM ' . self::table_name() . ' WHERE setting_group = %s',
                self::storage_group( $group )
            )
        );
        $stored = null === $value ? null : maybe_unserialize( $value );
        if ( ! is_array( $stored ) ) {
            return self::registered_defaults()[ $group ] ?? null;
        }
        return array_merge( self::registered_defaults()[ $group ] ?? array(), $stored );
    }

    /**
     * Store a settings group.
     *
     * @param string $group Settings group.
     * @param array  $settings Settings values.
     * @return bool Whether the settings were stored.
     * @since 1.0.0
     */
    public static function set_group( string $group, array $settings ): bool {
        global $wpdb;
        return false !== $wpdb->replace(
            self::table_name(),
            array(
                'setting_group' => self::storage_group( $group ),
                'setting_value' => maybe_serialize( $settings ),
                'autoload'      => 'yes',
                'updated_at'    => current_time( 'mysql' ),
            ),
            array( '%s', '%s', '%s', '%s' )
        );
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
        $group = self::normalize_group( $group );
        if ( '' === $group ) {
            return false;
        }
        self::$registered_groups[ $group ] = array_merge( self::$registered_groups[ $group ] ?? array(), $defaults );
        foreach ( $defaults as $key => $default ) {
            $key = sanitize_key( (string) $key );
            if ( '' !== $key ) {
                self::$registered_keys[ $key ] = $group;
            }
        }
        return true;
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
        $key = sanitize_key( $key );
        if ( '' === $key || ! self::register_group( $group ) ) {
            return false;
        }
        $group = self::normalize_group( $group );
        self::$registered_keys[ $key ] = $group;
        self::$registered_groups[ $group ][ $key ] = $default;
        return true;
    }

    /**
     * Convert a logical group name to its storage name.
     *
     * @param string $group Logical settings group.
     * @return string
     * @since 1.0.0
     */
    private static function storage_group( string $group ): string {
        return 'projectpress_' . self::normalize_group( $group );
    }

    /**
     * Convert a storage group name to its logical name.
     *
     * @param string $group Storage settings group.
     * @return string
     * @since 1.0.0
     */
    private static function logical_group( string $group ): string {
        return str_starts_with( $group, 'projectpress_' ) ? substr( $group, 13 ) : $group;
    }

    /**
     * Resolve the settings group for a key.
     *
     * @param string $key Setting key.
     * @return string
     * @since 1.0.0
     */
    private static function group_for_key( string $key ): string {
        $key = sanitize_key( $key );
        return self::$registered_keys[ $key ] ?? 'general';
    }

    /**
     * Get registered and core settings defaults.
     *
     * @return array<string, array<string, mixed>>
     * @since 1.0.0
     */
    private static function registered_defaults(): array {
        $defaults = CoreSettings::defaults();
        foreach ( self::$registered_groups as $group => $settings ) {
            $defaults[ $group ] = array_merge( $defaults[ $group ] ?? array(), $settings );
        }
        return $defaults;
    }

    /**
     * Get the registered default for a setting key.
     *
     * @param string $key Setting key.
     * @param mixed  $fallback Fallback value.
     * @return mixed
     * @since 1.0.0
     */
    private static function registered_default( string $key, $fallback ) {
        $key = sanitize_key( $key );
        foreach ( self::registered_defaults() as $settings ) {
            if ( array_key_exists( $key, $settings ) ) {
                return $settings[ $key ];
            }
        }
        return $fallback;
    }

    /**
     * Normalize a settings group name.
     *
     * @param string $group Settings group.
     * @return string
     * @since 1.0.0
     */
    private static function normalize_group( string $group ): string {
        $group = str_replace( '-', '_', sanitize_key( $group ) );
        return str_starts_with( $group, 'projectpress_' ) ? substr( $group, 13 ) : $group;
    }
}
