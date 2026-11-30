<?php
/**
 * Interfaces for ProjectPress extensions.
 *
 * @package ProjectPress
 * @subpackage Includes\Plugins
 */
namespace ProjectPress\Includes\Plugins;

interface PluginInterface {
	public function get_slug(): string;
	public function get_name(): string;
	public function get_version(): string;
	public function get_author(): string;
	public function get_author_uri(): string;
	public function get_description(): string;
	public function get_uri(): string;
	public function get_license(): string;
	public function is_active(): bool;
	public function init(): void;
}

interface SettingsProviderInterface {
	public function register_settings(): void;
}

interface SettingsPageProviderInterface {
	/**
	 * Return the extension settings page and field definitions.
	 *
	 * The returned array may define a `table` or `box` layout for the settings modal.
	 *
	 * @return array<string, mixed>
	 */
	public function get_settings_page(): array;

	/** @return array<string, mixed> */
	public function sanitize_settings( $input ): array;
}

interface DatabaseProviderInterface {
	public function register_tables(): void;
}

interface ShortcodeProviderInterface {
	/** @return array<int, array<string, mixed>> */
	public function get_shortcodes(): array;
}

interface AssetsProviderInterface {
	public function register_assets(): void;
}

interface AdminPageProviderInterface {
	public function register_admin_pages(): void;
}

interface AdminMenuProviderInterface extends PluginInterface {
	/** @return array<int, array<string, mixed>> */
	public function get_admin_menu(): array;
}

interface AdminSidebarProviderInterface extends PluginInterface {
	/**
	 * Return sidebar item and group definitions.
	 *
	 * Items use `type => item` and a valid ProjectPress sidebar parent slug.
	 * Groups use `type => group` and an `items` array.
	 *
	 * @return array<int, array<string, mixed>>
	 */
	public function get_admin_sidebar(): array;
}

interface RestRouteProviderInterface {
	public function register_rest_routes(): void;
}

interface FrontendProviderInterface {
	public function register_frontend(): void;
}

interface I18nProviderInterface {
	public function load_textdomain(): void;
}
