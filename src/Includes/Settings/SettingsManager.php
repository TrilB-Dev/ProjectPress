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

final class SettingsManager {
	private static array $registered_groups = array();
	private static array $registered_keys   = array();

	public static function table_name(): string { return Database::table_name( 'settings' ); }

	public static function install(): void {
		Database::install();
		CoreSettings::register();
		self::migrate_legacy_settings();
		foreach ( self::registered_defaults() as $group => $settings ) {
			$stored = self::get_group( $group ) ?? array();
			self::set_group( $group, array_merge( $settings, $stored ) );
		}
	}

	public static function get( string $key, $default = null ) {
		foreach ( self::get_all() as $settings ) {
			if ( is_array( $settings ) && array_key_exists( $key, $settings ) ) { return $settings[ $key ]; }
		}
		return self::registered_default( $key, $default );
	}

	public static function set( string $key, $value ): bool {
		$group = self::group_for_key( $key );
		$settings = self::get_group( $group ) ?? array();
		$settings[ sanitize_key( $key ) ] = $value;
		return self::set_group( $group, $settings );
	}

	public static function delete( string $key ): bool {
		$group = self::group_for_key( $key );
		$settings = self::get_group( $group );
		if ( ! is_array( $settings ) || ! array_key_exists( $key, $settings ) ) { return false; }
		unset( $settings[ $key ] );
		return self::set_group( $group, $settings );
	}

	public static function has( string $key ): bool {
		foreach ( self::get_all() as $settings ) {
			if ( is_array( $settings ) && array_key_exists( $key, $settings ) ) { return true; }
		}
		return false;
	}

	public static function get_all(): array {
		global $wpdb;
		$rows = $wpdb->get_results( 'SELECT setting_group, setting_value FROM ' . self::table_name(), ARRAY_A );
		$settings = self::registered_defaults();
		foreach ( $rows ?: array() as $row ) {
			$group  = self::logical_group( $row['setting_group'] );
			$stored = maybe_unserialize( $row['setting_value'] );
			if ( ! is_array( $stored ) ) { continue; }
			$settings[ $group ] = array_merge( $settings[ $group ] ?? array(), $stored );
		}
		return $settings;
	}

	public static function defaults(): array { return CoreSettings::defaults(); }

	public static function get_group( string $group ): ?array {
		global $wpdb;
		$group = self::normalize_group( $group );
		$value = $wpdb->get_var( $wpdb->prepare( 'SELECT setting_value FROM ' . self::table_name() . ' WHERE setting_group = %s', self::storage_group( $group ) ) );
		$stored = null === $value ? null : maybe_unserialize( $value );
		if ( ! is_array( $stored ) ) { return self::registered_defaults()[ $group ] ?? null; }
		return array_merge( self::registered_defaults()[ $group ] ?? array(), $stored );
	}

	public static function set_group( string $group, array $settings ): bool {
		global $wpdb;
		return false !== $wpdb->replace( self::table_name(), array( 'setting_group' => self::storage_group( $group ), 'setting_value' => maybe_serialize( $settings ), 'autoload' => 'yes', 'updated_at' => current_time( 'mysql' ) ), array( '%s', '%s', '%s', '%s' ) );
	}

	public static function register_group( string $group, array $defaults = array() ): bool {
		$group = self::normalize_group( $group );
		if ( '' === $group ) { return false; }
		self::$registered_groups[ $group ] = array_merge( self::$registered_groups[ $group ] ?? array(), $defaults );
		foreach ( $defaults as $key => $default ) {
			$key = sanitize_key( (string) $key );
			if ( '' !== $key ) { self::$registered_keys[ $key ] = $group; }
		}
		return true;
	}

	public static function register_key( string $key, string $group, $default = null ): bool {
		$key = sanitize_key( $key );
		if ( '' === $key || ! self::register_group( $group ) ) { return false; }
		$group = self::normalize_group( $group );
		self::$registered_keys[ $key ] = $group;
		self::$registered_groups[ $group ][ $key ] = $default;
		return true;
	}

	private static function migrate_legacy_settings(): void {
		$access = self::get_raw_group( Settings::ACCESS );
		$map = array( 'create_mods' => 'create_projects', 'write_pages' => 'manage_project_content', 'view_analytics' => 'view_reports' );
		$changed = false;
		foreach ( $map as $legacy => $current ) {
			if ( ! array_key_exists( $current, $access ) && array_key_exists( $legacy, $access ) ) { $access[ $current ] = $access[ $legacy ]; }
			if ( array_key_exists( $legacy, $access ) ) { unset( $access[ $legacy ] ); $changed = true; }
		}
		if ( $changed ) { self::set_group( Settings::ACCESS, $access ); }
	}

	private static function get_raw_group( string $group ): array {
		global $wpdb;
		$value = $wpdb->get_var( $wpdb->prepare( 'SELECT setting_value FROM ' . self::table_name() . ' WHERE setting_group = %s', self::storage_group( $group ) ) );
		$stored = null === $value ? array() : maybe_unserialize( $value );
		return is_array( $stored ) ? $stored : array();
	}

	private static function storage_group( string $group ): string { $group = self::normalize_group( $group ); return 'projectpress_' . $group; }
	private static function logical_group( string $group ): string { return str_starts_with( $group, 'projectpress_' ) ? substr( $group, 13 ) : $group; }
	private static function group_for_key( string $key ): string { $key = sanitize_key( $key ); return self::$registered_keys[ $key ] ?? 'general'; }
	private static function registered_defaults(): array {
		$defaults = CoreSettings::defaults();
		foreach ( self::$registered_groups as $group => $settings ) { $defaults[ $group ] = array_merge( $defaults[ $group ] ?? array(), $settings ); }
		return $defaults;
	}
	private static function registered_default( string $key, $fallback ) {
		$key = sanitize_key( $key );
		foreach ( self::registered_defaults() as $settings ) { if ( array_key_exists( $key, $settings ) ) { return $settings[ $key ]; } }
		return $fallback;
	}
	private static function normalize_group( string $group ): string {
		$group = str_replace( '-', '_', sanitize_key( $group ) );
		if ( str_starts_with( $group, 'projectpress_' ) ) { $group = substr( $group, 13 ); }
		return $group;
	}
}
