<?php
/**
 * SPDX integration plugin for ProjectPress.
 *
 * @package ProjectPress\Includes\Plugins\SPDX
 */

namespace ProjectPress\Includes\Plugins\SPDX;

use ProjectPress\Includes\Core\WP\Database;
use ProjectPress\Includes\Plugins\AdminMenuProviderInterface;
use ProjectPress\Includes\Plugins\AdminSidebarProviderInterface;
use ProjectPress\Includes\Plugins\AssetsProviderInterface;
use ProjectPress\Includes\Plugins\DatabaseProviderInterface;
use ProjectPress\Includes\Plugins\I18nProviderInterface;
use ProjectPress\Includes\Plugins\PluginInterface;
use ProjectPress\Includes\Plugins\SettingsPageProviderInterface;
use ProjectPress\Includes\Plugins\SettingsProviderInterface;
use ProjectPress\Includes\Plugins\SPDX\Assets\Assets;
use ProjectPress\Includes\Plugins\SPDX\Includes\Core\I18n;
use ProjectPress\Includes\Plugins\SPDX\Includes\Includes;
use ProjectPress\Includes\Plugins\SPDX\Includes\Settings\Settings;
use ProjectPress\Includes\Project\Integration\ProjectWorkspaceProviderInterface;
use ProjectPress\Includes\Settings\Settings as CoreSettings;
use WP_REST_Request;
use WP_REST_Response;
use WP_REST_Server;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class SPDX implements
	PluginInterface,
	SettingsProviderInterface,
	SettingsPageProviderInterface,
	DatabaseProviderInterface,
	AssetsProviderInterface,
	I18nProviderInterface,
	AdminMenuProviderInterface,
	AdminSidebarProviderInterface,
	ProjectWorkspaceProviderInterface {
	private static ?self $instance = null;

	public function get_slug(): string {
		return 'projectpress-spdx';
	}

	public function get_name(): string {
		return 'SPDX';
	}

	public function get_version(): string {
		return '0.1.0';
	}

	public function get_author(): string {
		return 'TrilB.Dev';
	}

	public function get_author_uri(): string {
		return 'https://trilb.dev';
	}

	public function get_description(): string {
		return __( 'SPDX licence and Software Bill of Materials management for ProjectPress.', 'projectpress' );
	}

	public function get_uri(): string {
		return 'https://trilb.dev/collection/web-extension/wordpress/projectpress';
	}

	public function get_license(): string {
		return 'GPL-2.0-or-later';
	}

	public function is_active(): bool {
		return true;
	}

	private function __construct() {}

	public function init(): void {
		Includes::get_instance()->init();
		add_action( 'rest_api_init', [ $this, 'register_rest_routes' ] );
	}

	public function register_settings(): void {
		Includes::get_instance()->settings()->register();
	}

	public function get_settings_page(): array {
		return Includes::get_instance()->settings()->get_settings_page();
	}

	public function sanitize_settings( $input ): array {
		return Includes::get_instance()->settings()->sanitize( $input );
	}

	public function register_assets(): void {
		( new Assets() )->register();
	}

	public function load_textdomain(): void {
		I18n::load_textdomain();
	}

	public function register_tables(): void {
		Database::register_plugin_table( 'spdx_comparison_runs', static function ( string $table_name, string $charset ): string {
			return "CREATE TABLE {$table_name} (\n" .
				"id bigint(20) unsigned NOT NULL AUTO_INCREMENT,\n" .
				"project_id bigint(20) unsigned NOT NULL,\n" .
				"left_document_id bigint(20) unsigned DEFAULT NULL,\n" .
				"right_document_id bigint(20) unsigned DEFAULT NULL,\n" .
				"summary longtext DEFAULT NULL,\n" .
				"payload longtext DEFAULT NULL,\n" .
				"created_by bigint(20) unsigned DEFAULT NULL,\n" .
				"created_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,\n" .
				"PRIMARY KEY (id),\n" .
				"KEY project_created (project_id,created_at)\n" .
				") {$charset};";
		} );
		Database::register_plugin_table( 'spdx_policy_profiles', static function ( string $table_name, string $charset ): string {
			return "CREATE TABLE {$table_name} (\n" .
				"id bigint(20) unsigned NOT NULL AUTO_INCREMENT,\n" .
				"project_id bigint(20) unsigned NOT NULL,\n" .
				"name varchar(191) NOT NULL,\n" .
				"payload longtext NOT NULL,\n" .
				"created_by bigint(20) unsigned DEFAULT NULL,\n" .
				"created_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,\n" .
				"updated_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,\n" .
				"PRIMARY KEY (id),\n" .
				"KEY project_name (project_id,name)\n" .
				") {$charset};";
		} );
		Database::register_plugin_table( 'spdx_policy_findings', static function ( string $table_name, string $charset ): string {
			return "CREATE TABLE {$table_name} (\n" .
				"id bigint(20) unsigned NOT NULL AUTO_INCREMENT,\n" .
				"project_id bigint(20) unsigned NOT NULL,\n" .
				"profile_id bigint(20) unsigned DEFAULT NULL,\n" .
				"document_id bigint(20) unsigned DEFAULT NULL,\n" .
				"code varchar(128) NOT NULL,\n" .
				"severity varchar(32) NOT NULL,\n" .
				"category varchar(64) NOT NULL,\n" .
				"message text NOT NULL,\n" .
				"related_entity_identifier varchar(191) DEFAULT NULL,\n" .
				"created_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,\n" .
				"PRIMARY KEY (id),\n" .
				"KEY project_profile (project_id,profile_id),\n" .
				"KEY severity (severity)\n" .
				") {$charset};";
		} );
		Database::register_plugin_table( 'spdx_tool_runs', static function ( string $table_name, string $charset ): string {
			return "CREATE TABLE {$table_name} (\n" .
				"id bigint(20) unsigned NOT NULL AUTO_INCREMENT,\n" .
				"project_id bigint(20) unsigned DEFAULT NULL,\n" .
				"adapter varchar(64) NOT NULL,\n" .
				"operation varchar(64) NOT NULL,\n" .
				"status varchar(32) NOT NULL DEFAULT 'disabled',\n" .
				"summary text DEFAULT NULL,\n" .
				"created_by bigint(20) unsigned DEFAULT NULL,\n" .
				"created_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,\n" .
				"PRIMARY KEY (id),\n" .
				"KEY project_adapter (project_id,adapter),\n" .
				"KEY created_at (created_at)\n" .
				") {$charset};";
		} );
		Database::register_plugin_table( 'spdx_audit_events', static function ( string $table_name, string $charset ): string {
			return "CREATE TABLE {$table_name} (\n" .
				"id bigint(20) unsigned NOT NULL AUTO_INCREMENT,\n" .
				"project_id bigint(20) unsigned DEFAULT NULL,\n" .
				"user_id bigint(20) unsigned DEFAULT NULL,\n" .
				"event_key varchar(128) NOT NULL,\n" .
				"payload longtext DEFAULT NULL,\n" .
				"created_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,\n" .
				"PRIMARY KEY (id),\n" .
				"KEY project_event (project_id,event_key),\n" .
				"KEY created_at (created_at)\n" .
				") {$charset};";
		} );
		Database::register_plugin_table( 'spdx_documents', static function ( string $table_name, string $charset ): string {
			return "CREATE TABLE {$table_name} (\n" .
				"id bigint(20) unsigned NOT NULL AUTO_INCREMENT,\n" .
				"project_id bigint(20) unsigned NOT NULL,\n" .
				"name varchar(191) NOT NULL,\n" .
				"spdx_version varchar(32) NOT NULL DEFAULT 'SPDX-2.3',\n" .
				"document_namespace varchar(512) NOT NULL,\n" .
				"source_type varchar(32) NOT NULL DEFAULT 'generated',\n" .
				"payload longtext NOT NULL,\n" .
				"validation_status varchar(32) NOT NULL DEFAULT 'pending',\n" .
				"package_count int unsigned NOT NULL DEFAULT 0,\n" .
				"relationship_count int unsigned NOT NULL DEFAULT 0,\n" .
				"created_by bigint(20) unsigned DEFAULT NULL,\n" .
				"created_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,\n" .
				"updated_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,\n" .
				"PRIMARY KEY (id),\n" .
				"UNIQUE KEY document_namespace (document_namespace),\n" .
				"KEY project_status (project_id,validation_status),\n" .
				"KEY created_at (created_at)\n" .
				") {$charset};";
		} );

		Database::register_plugin_table( 'spdx_element_mappings', static function ( string $table_name, string $charset ): string {
			return "CREATE TABLE {$table_name} (\n" .
				"id bigint(20) unsigned NOT NULL AUTO_INCREMENT,\n" .
				"document_id bigint(20) unsigned NOT NULL,\n" .
				"project_id bigint(20) unsigned NOT NULL,\n" .
				"local_type varchar(64) NOT NULL,\n" .
				"local_id bigint(20) unsigned NOT NULL,\n" .
				"spdx_id varchar(191) NOT NULL,\n" .
				"extension_data longtext DEFAULT NULL,\n" .
				"created_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,\n" .
				"updated_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,\n" .
				"PRIMARY KEY (id),\n" .
				"UNIQUE KEY document_element (document_id,spdx_id),\n" .
				"UNIQUE KEY document_local (document_id,local_type,local_id),\n" .
				"KEY project_lookup (project_id,local_type,local_id)\n" .
				") {$charset};";
		} );

		Database::register_plugin_table( 'spdx_validation_runs', static function ( string $table_name, string $charset ): string {
			return "CREATE TABLE {$table_name} (\n" .
				"id bigint(20) unsigned NOT NULL AUTO_INCREMENT,\n" .
				"project_id bigint(20) unsigned NOT NULL,\n" .
				"document_id bigint(20) unsigned DEFAULT NULL,\n" .
				"status varchar(32) NOT NULL DEFAULT 'pending',\n" .
				"summary longtext DEFAULT NULL,\n" .
				"created_by bigint(20) unsigned DEFAULT NULL,\n" .
				"created_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,\n" .
				"PRIMARY KEY (id),\n" .
				"KEY project_document (project_id,document_id),\n" .
				"KEY created_at (created_at)\n" .
				") {$charset};";
		} );

		Database::register_plugin_table( 'spdx_validation_findings', static function ( string $table_name, string $charset ): string {
			return "CREATE TABLE {$table_name} (\n" .
				"id bigint(20) unsigned NOT NULL AUTO_INCREMENT,\n" .
				"run_id bigint(20) unsigned NOT NULL,\n" .
				"project_id bigint(20) unsigned NOT NULL,\n" .
				"code varchar(128) NOT NULL,\n" .
				"severity varchar(32) NOT NULL,\n" .
				"category varchar(64) NOT NULL,\n" .
				"message text NOT NULL,\n" .
				"json_path varchar(512) DEFAULT NULL,\n" .
				"entity_type varchar(64) DEFAULT NULL,\n" .
				"entity_identifier varchar(191) DEFAULT NULL,\n" .
				"remediation text DEFAULT NULL,\n" .
				"created_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,\n" .
				"PRIMARY KEY (id),\n" .
				"KEY run_severity (run_id,severity),\n" .
				"KEY project_category (project_id,category)\n" .
				") {$charset};";
		} );

		Database::register_plugin_table( 'spdx_catalogue', static function ( string $table_name, string $charset ): string {
			return "CREATE TABLE {$table_name} (\n" .
				"id bigint(20) unsigned NOT NULL AUTO_INCREMENT,\n" .
				"identifier varchar(191) NOT NULL,\n" .
				"kind varchar(32) NOT NULL DEFAULT 'license',\n" .
				"name varchar(191) NOT NULL,\n" .
				"details_url varchar(512) DEFAULT NULL,\n" .
				"reference_url varchar(512) DEFAULT NULL,\n" .
				"osi_approved tinyint(1) DEFAULT NULL,\n" .
				"fsf_libre tinyint(1) DEFAULT NULL,\n" .
				"deprecated tinyint(1) NOT NULL DEFAULT 0,\n" .
				"license_text longtext DEFAULT NULL,\n" .
				"standard_header longtext DEFAULT NULL,\n" .
				"payload longtext DEFAULT NULL,\n" .
				"source_version varchar(64) DEFAULT NULL,\n" .
				"synchronised_at datetime DEFAULT NULL,\n" .
				"PRIMARY KEY (id),\n" .
				"UNIQUE KEY catalogue_identity (kind,identifier),\n" .
				"KEY identifier (identifier),\n" .
				"KEY deprecated (deprecated),\n" .
				"KEY kind_name (kind,name)\n" .
				") {$charset};";
		} );
	}

	public function get_project_workspace_tabs(): array {
		return [
			'sbom' => [
				'label' => __( 'SBOM', 'projectpress' ),
				'render_callback' => [ Includes::get_instance(), 'render_project_workspace' ],
				'priority' => 55,
			],
		];
	}

	public function get_admin_menu(): array {
		return [];
	}

	public function get_admin_sidebar(): array {
		$settings = CoreSettings::get_group( 'spdx', [] ) ?? [];
		if ( empty( $settings['enabled'] ) ) {
			return [];
		}
		return [
			[
				'label' => __( 'SPDX', 'projectpress' ),
				'icon' => 'fa-solid fa-boxes-packing',
				'parent' => '',
				'slug' => 'projectpress-spdx',
				'capability' => 'projectpress_settings_plugins_int_view',
			],
			[
				'label' => __( 'Overview', 'projectpress' ),
				'icon' => 'fa-solid fa-gauge',
				'parent' => 'projectpress-spdx',
				'slug' => 'projectpress&group=settings&tab=plugins',
				'capability' => 'projectpress_settings_plugins_int_view',
			],
		];
	}

	public function register_rest_routes(): void {
		register_rest_route( 'projectpress/v1', '/projects/(?P<project>[A-Za-z0-9_-]+)/spdx/policies', [
			'methods' => WP_REST_Server::READABLE,
			'callback' => [ $this, 'rest_policy_index' ],
			'permission_callback' => [ $this, 'rest_can_view_project' ],
		] );
		register_rest_route( 'projectpress/v1', '/projects/(?P<project>[A-Za-z0-9_-]+)/spdx/policies', [
			'methods' => WP_REST_Server::CREATABLE,
			'callback' => [ $this, 'rest_policy_create' ],
			'permission_callback' => [ $this, 'rest_can_edit_project' ],
			'args' => [
				'name' => [ 'required' => true, 'sanitize_callback' => 'sanitize_text_field' ],
				'payload' => [ 'required' => true, 'type' => 'object' ],
			],
		] );
		register_rest_route( 'projectpress/v1', '/projects/(?P<project>[A-Za-z0-9_-]+)/spdx/export/download', [
			'methods' => WP_REST_Server::CREATABLE,
			'callback' => [ $this, 'rest_export_download' ],
			'permission_callback' => [ $this, 'rest_can_view_project' ],
		] );
		register_rest_route( 'projectpress/v1', '/projects/(?P<project>[A-Za-z0-9_-]+)/spdx/import/upload', [
			'methods' => WP_REST_Server::CREATABLE,
			'callback' => [ $this, 'rest_import_upload' ],
			'permission_callback' => [ $this, 'rest_can_edit_project' ],
		] );
		register_rest_route( 'projectpress/v1', '/projects/(?P<project>[A-Za-z0-9_-]+)/spdx/reports/(?P<type>summary|licences|validation|packages|relationships|comparison)', [
			'methods' => WP_REST_Server::READABLE,
			'callback' => [ $this, 'rest_report' ],
			'permission_callback' => [ $this, 'rest_can_view_project' ],
			'args' => [
				'format' => [ 'sanitize_callback' => 'sanitize_key', 'default' => 'json' ],
			],
		] );
		register_rest_route( 'projectpress/v1', '/projects/(?P<project>[A-Za-z0-9_-]+)/spdx/compare', [
			'methods' => WP_REST_Server::CREATABLE,
			'callback' => [ $this, 'rest_compare' ],
			'permission_callback' => [ $this, 'rest_can_view_project' ],
			'args' => [
				'left' => [ 'required' => true, 'type' => 'object' ],
				'right' => [ 'required' => true, 'type' => 'object' ],
			],
		] );
		register_rest_route( 'projectpress/v1', '/projects/(?P<project>[A-Za-z0-9_-]+)/spdx/scan', [
			'methods' => WP_REST_Server::CREATABLE,
			'callback' => [ $this, 'rest_scan' ],
			'permission_callback' => [ $this, 'rest_can_view_project' ],
			'args' => [
				'manifests' => [ 'required' => true, 'type' => 'array' ],
			],
		] );
		register_rest_route( 'projectpress/v1', '/spdx/tools/status', [
			'methods' => WP_REST_Server::READABLE,
			'callback' => [ $this, 'rest_tools_status' ],
			'permission_callback' => static fn(): bool => current_user_can( 'manage_options' ) || current_user_can( 'projectpress_settings_plugins_int_view' ),
		] );
		register_rest_route( 'projectpress/v1', '/projects/(?P<project>[A-Za-z0-9_-]+)/spdx/policy/evaluate', [
			'methods' => WP_REST_Server::CREATABLE,
			'callback' => [ $this, 'rest_policy_evaluate' ],
			'permission_callback' => [ $this, 'rest_can_view_project' ],
			'args' => [
				'document' => [ 'required' => true, 'type' => 'object' ],
			],
		] );
		register_rest_route( 'projectpress/v1', '/projects/(?P<project>[A-Za-z0-9_-]+)/spdx/export', [
			'methods' => WP_REST_Server::CREATABLE,
			'callback' => [ $this, 'rest_export' ],
			'permission_callback' => [ $this, 'rest_can_view_project' ],
		] );
		register_rest_route( 'projectpress/v1', '/projects/(?P<project>[A-Za-z0-9_-]+)/spdx/validate', [
			'methods' => WP_REST_Server::CREATABLE,
			'callback' => [ $this, 'rest_validate' ],
			'permission_callback' => [ $this, 'rest_can_view_project' ],
		] );
		register_rest_route( 'projectpress/v1', '/projects/(?P<project>[A-Za-z0-9_-]+)/spdx/import/preview', [
			'methods' => WP_REST_Server::CREATABLE,
			'callback' => [ $this, 'rest_import_preview' ],
			'permission_callback' => [ $this, 'rest_can_edit_project' ],
			'args' => [
				'document' => [ 'required' => true, 'type' => 'string' ],
			],
		] );
		register_rest_route( 'projectpress/v1', '/projects/(?P<project>[A-Za-z0-9_-]+)/spdx/import', [
			'methods' => WP_REST_Server::CREATABLE,
			'callback' => [ $this, 'rest_import' ],
			'permission_callback' => [ $this, 'rest_can_edit_project' ],
			'args' => [
				'document' => [ 'required' => true, 'type' => 'string' ],
				'mode' => [ 'sanitize_callback' => 'sanitize_key', 'default' => 'create' ],
			],
		] );
		register_rest_route( 'projectpress/v1', '/spdx/expressions/validate', [
			'methods' => WP_REST_Server::CREATABLE,
			'callback' => [ $this, 'rest_expression' ],
			'permission_callback' => static fn(): bool => current_user_can( 'manage_options' ) || current_user_can( 'projectpress_settings_plugins_int_view' ),
			'args' => [
				'expression' => [
					'required' => true,
					'type' => 'string',
					'sanitize_callback' => 'sanitize_text_field',
				],
			],
		] );
		register_rest_route( 'projectpress/v1', '/spdx/licences', [
			'methods' => WP_REST_Server::READABLE,
			'callback' => [ $this, 'rest_licences' ],
			'permission_callback' => static fn(): bool => current_user_can( 'manage_options' ) || current_user_can( 'projectpress_settings_plugins_int_view' ),
			'args' => [
				'search' => [ 'sanitize_callback' => 'sanitize_text_field' ],
				'deprecated' => [ 'sanitize_callback' => static fn( $value ): string => sanitize_key( (string) $value ) ],
				'page' => [ 'sanitize_callback' => 'absint', 'default' => 1 ],
				'per_page' => [ 'sanitize_callback' => 'absint', 'default' => 50 ],
			],
		] );
		register_rest_route( 'projectpress/v1', '/spdx/licences/(?P<identifier>[A-Za-z0-9_.+-]+)', [
			'methods' => WP_REST_Server::READABLE,
			'callback' => [ $this, 'rest_licence' ],
			'permission_callback' => static fn(): bool => current_user_can( 'manage_options' ) || current_user_can( 'projectpress_settings_plugins_int_view' ),
		] );
		register_rest_route( 'projectpress/v1', '/spdx/catalogue/update', [
			'methods' => WP_REST_Server::CREATABLE,
			'callback' => [ $this, 'rest_catalogue_update' ],
			'permission_callback' => static fn(): bool => current_user_can( 'manage_options' ) || current_user_can( 'projectpress_settings_plugins_int_edit' ),
		] );
		register_rest_route( 'projectpress/v1', '/projects/(?P<project>[A-Za-z0-9_-]+)/spdx', [
			'methods' => WP_REST_Server::READABLE,
			'callback' => [ $this, 'rest_summary' ],
			'permission_callback' => [ $this, 'rest_can_view_project' ],
		] );
		register_rest_route( 'projectpress/v1', '/projects/(?P<project>[A-Za-z0-9_-]+)/spdx/status', [
			'methods' => WP_REST_Server::READABLE,
			'callback' => [ $this, 'rest_status' ],
			'permission_callback' => [ $this, 'rest_can_view_project' ],
		] );
	}

	public function rest_can_view_project( WP_REST_Request $request ) {
		return Includes::get_instance()->permissions()->can_view_project( (string) $request->get_param( 'project' ) );
	}

	public function rest_can_edit_project( WP_REST_Request $request ) {
		$resolved = \ProjectPress\Includes\Project\ProjectManager::get_instance()->resolve( (string) $request->get_param( 'project' ) );
		if ( is_wp_error( $resolved ) ) {
			return new \WP_Error( 'projectpress_spdx_project_not_found', __( 'Project not found.', 'projectpress' ), [ 'status' => 404 ] );
		}
		$permissions = new \ProjectPress\Includes\Project\Core\ProjectPermissions();
		return $permissions->can_edit( $resolved )
			? true
			: new \WP_Error( 'projectpress_spdx_forbidden', __( 'You cannot edit this project.', 'projectpress' ), [ 'status' => rest_authorization_required_code() ] );
	}

	public function rest_summary( WP_REST_Request $request ): WP_REST_Response {
		$result = Includes::get_instance()->summary( (string) $request->get_param( 'project' ) );
		return is_wp_error( $result )
			? new WP_REST_Response( [ 'success' => false, 'message' => $result->get_error_message() ], 404 )
			: rest_ensure_response( [ 'success' => true, 'data' => $result ] );
	}

	public function rest_status( WP_REST_Request $request ): WP_REST_Response {
		unset( $request );
		return rest_ensure_response( [
			'success' => true,
			'data' => [
				'enabled' => Includes::get_instance()->settings()->is_enabled(),
				'spdx_version' => 'SPDX-2.3',
				'catalogue' => Includes::get_instance()->catalogue()->status(),
			],
		] );
	}

	public function rest_licences( WP_REST_Request $request ): WP_REST_Response {
		$result = Includes::get_instance()->catalogue()->search(
			(string) $request->get_param( 'search' ),
			(string) $request->get_param( 'deprecated' ),
			max( 1, absint( $request->get_param( 'page' ) ) ),
			max( 1, min( 100, absint( $request->get_param( 'per_page' ) ) )
		) );
		return rest_ensure_response( [ 'success' => true, 'data' => $result ] );
	}

	public function rest_licence( WP_REST_Request $request ): WP_REST_Response {
		$identifier = sanitize_text_field( (string) $request->get_param( 'identifier' ) );
		$license = Includes::get_instance()->catalogue()->find( $identifier );
		return null === $license
			? new WP_REST_Response( [ 'success' => false, 'message' => __( 'Licence not found.', 'projectpress' ) ], 404 )
			: rest_ensure_response( [ 'success' => true, 'data' => $license ] );
	}

	public function rest_catalogue_update( WP_REST_Request $request ): WP_REST_Response {
		unset( $request );
		$result = Includes::get_instance()->catalogue()->update();
		return is_wp_error( $result )
			? new WP_REST_Response( [ 'success' => false, 'message' => $result->get_error_message() ], 502 )
			: rest_ensure_response( [ 'success' => true, 'data' => $result ] );
	}

	public function rest_expression( WP_REST_Request $request ): WP_REST_Response {
		$expression = (string) $request->get_param( 'expression' );
		$result = ( new \ProjectPress\Includes\Plugins\SPDX\Includes\Expressions\ExpressionService(
			Includes::get_instance()->catalogue()
		) )->validate( $expression );
		return rest_ensure_response( [ 'success' => true, 'data' => $result ] );
	}

	public function rest_import_preview( WP_REST_Request $request ): WP_REST_Response {
		$document = ( new \ProjectPress\Includes\Plugins\SPDX\Includes\Import\JsonParser() )->parse(
			(string) $request->get_param( 'document' )
		);
		if ( is_wp_error( $document ) ) {
			return new WP_REST_Response( [ 'success' => false, 'message' => $document->get_error_message() ], 400 );
		}
		$result = ( new \ProjectPress\Includes\Plugins\SPDX\Includes\Import\ImportService() )->preview(
			(string) $request->get_param( 'project' ),
			$document
		);
		return is_wp_error( $result )
			? new WP_REST_Response( [ 'success' => false, 'message' => $result->get_error_message() ], 400 )
			: rest_ensure_response( [ 'success' => true, 'data' => $result ] );
	}

	public function rest_import( WP_REST_Request $request ): WP_REST_Response {
		$document = ( new \ProjectPress\Includes\Plugins\SPDX\Includes\Import\JsonParser() )->parse(
			(string) $request->get_param( 'document' )
		);
		if ( is_wp_error( $document ) ) {
			return new WP_REST_Response( [ 'success' => false, 'message' => $document->get_error_message() ], 400 );
		}
		$result = ( new \ProjectPress\Includes\Plugins\SPDX\Includes\Import\ImportService() )->import(
			(string) $request->get_param( 'project' ),
			$document,
			(string) $request->get_param( 'mode' )
		);
		return is_wp_error( $result )
			? new WP_REST_Response( [ 'success' => false, 'message' => $result->get_error_message() ], 400 )
			: rest_ensure_response( [ 'success' => true, 'data' => $result ] );
	}

	public function rest_import_upload( WP_REST_Request $request ): WP_REST_Response {
		$mode = sanitize_key( (string) $request->get_param( 'mode' ) );
		$mode = in_array( $mode, [ 'preview', 'create', 'merge', 'update' ], true ) ? $mode : 'preview';
		$upload = ( new \ProjectPress\Includes\Plugins\SPDX\Includes\Import\UploadService() )->validate( $_FILES );
		if ( is_wp_error( $upload ) ) {
			return new WP_REST_Response( [ 'success' => false, 'message' => $upload->get_error_message() ], 400 );
		}
		$document = ( new \ProjectPress\Includes\Plugins\SPDX\Includes\Import\JsonParser() )->parse( $upload['contents'] );
		if ( is_wp_error( $document ) ) {
			return new WP_REST_Response( [ 'success' => false, 'message' => $document->get_error_message() ], 400 );
		}
		$service = new \ProjectPress\Includes\Plugins\SPDX\Includes\Import\ImportService();
		$project = (string) $request->get_param( 'project' );
		if ( 'preview' === $mode ) {
			$result = $service->preview( $project, $document );
		} else {
			$result = $service->import( $project, $document, $mode );
		}
		return is_wp_error( $result )
			? new WP_REST_Response( [ 'success' => false, 'message' => $result->get_error_message() ], 400 )
			: rest_ensure_response( [ 'success' => true, 'data' => $result, 'filename' => $upload['name'] ] );
	}

	public function rest_export( WP_REST_Request $request ): WP_REST_Response {
		$result = Includes::get_instance()->summary( (string) $request->get_param( 'project' ) );
		if ( is_wp_error( $result ) ) {
			return new WP_REST_Response( [ 'success' => false, 'message' => $result->get_error_message() ], 404 );
		}
		$document = new \ProjectPress\Includes\Plugins\SPDX\Includes\Domain\Document( $result['document'] );
		$export = ( new \ProjectPress\Includes\Plugins\SPDX\Includes\Export\ExportService() )->serialize_from_document( $document );
		( new \ProjectPress\Includes\Plugins\SPDX\Includes\Storage\AuditService() )->record( $result['project_id'], 'spdx_export_completed', [
			'project_id' => $result['project_id'],
			'valid' => $export['validation']['valid'] ?? false,
		] );
		return rest_ensure_response( [ 'success' => true, 'data' => $export ] );
	}

	public function rest_export_download( WP_REST_Request $request ): WP_REST_Response {
		$result = Includes::get_instance()->summary( (string) $request->get_param( 'project' ) );
		if ( is_wp_error( $result ) ) {
			return new WP_REST_Response( [ 'success' => false, 'message' => $result->get_error_message() ], 404 );
		}
		$document = new \ProjectPress\Includes\Plugins\SPDX\Includes\Domain\Document( $result['document'] );
		$export = ( new \ProjectPress\Includes\Plugins\SPDX\Includes\Export\ExportService() )->serialize_from_document( $document );
		$response = rest_ensure_response( [
			'success' => true,
			'data' => [
				'filename' => sanitize_file_name( (string) ( $document->name() ?: 'project' ) . '-spdx-2.3.json' ),
				'json' => $export['json'],
				'validation' => $export['validation'],
			],
		] );
		$response->header( 'Content-Disposition', 'attachment; filename="' . sanitize_file_name( (string) $document->name() . '-spdx-2.3.json' ) . '"' );
		$response->header( 'Content-Type', 'application/spdx+json; charset=utf-8' );
		return $response;
	}

	public function rest_validate( WP_REST_Request $request ): WP_REST_Response {
		$document_json = (string) $request->get_param( 'document' );
		$export = ( new \ProjectPress\Includes\Plugins\SPDX\Includes\Export\ExportService() )->parse_and_validate( $document_json );
		if ( is_wp_error( $export['error'] ) ) {
			return new WP_REST_Response( [ 'success' => false, 'message' => $export['error']->get_error_message() ], 400 );
		}
		$project = \ProjectPress\Includes\Project\ProjectManager::get_instance()->resolve( (string) $request->get_param( 'project' ) );
		if ( ! is_wp_error( $project ) ) {
			$document = ( new \ProjectPress\Includes\Plugins\SPDX\Includes\Import\JsonParser() )->parse( $document_json );
			if ( ! is_wp_error( $document ) ) {
				( new \ProjectPress\Includes\Plugins\SPDX\Includes\Validation\ValidationService() )->persist( $project->get_id(), null, $document );
			}
		}
		return rest_ensure_response( [ 'success' => true, 'data' => $export['validation'] ] );
	}

	public function rest_compare( WP_REST_Request $request ): WP_REST_Response {
		$left = $request->get_param( 'left' );
		$right = $request->get_param( 'right' );
		if ( ! is_array( $left ) || ! is_array( $right ) ) {
			return new WP_REST_Response( [ 'success' => false, 'message' => __( 'Both comparison documents are required.', 'projectpress' ) ], 400 );
		}
		$result = ( new \ProjectPress\Includes\Plugins\SPDX\Includes\Comparison\ComparisonService() )->compare( $left, $right );
		$project = \ProjectPress\Includes\Project\ProjectManager::get_instance()->resolve( (string) $request->get_param( 'project' ) );
		if ( ! is_wp_error( $project ) ) {
			\ProjectPress\Includes\Functions\Helpers\DBHelper::insert( 'spdx_comparison_runs', [
				'project_id' => $project->get_id(),
				'summary' => wp_json_encode( $result['summary'] ),
				'payload' => wp_json_encode( $result ),
				'created_by' => get_current_user_id(),
				'created_at' => current_time( 'mysql', true ),
			] );
		}
		return rest_ensure_response( [ 'success' => true, 'data' => $result ] );
	}

	public function rest_scan( WP_REST_Request $request ): WP_REST_Response {
		$manifests = $request->get_param( 'manifests' );
		if ( ! is_array( $manifests ) ) {
			return new WP_REST_Response( [ 'success' => false, 'message' => __( 'Manifest input must be an array.', 'projectpress' ) ], 400 );
		}
		$result = ( new \ProjectPress\Includes\Plugins\SPDX\Includes\Scanning\ManifestScanner() )->scan( $manifests );
		return rest_ensure_response( [ 'success' => true, 'data' => $result ] );
	}

	public function rest_tools_status( WP_REST_Request $request ): WP_REST_Response {
		unset( $request );
		$result = ( new \ProjectPress\Includes\Plugins\SPDX\Includes\Tools\ToolStatusService() )->status();
		return rest_ensure_response( [ 'success' => true, 'data' => $result ] );
	}

	public function rest_policy_evaluate( WP_REST_Request $request ): WP_REST_Response {
		$document = $request->get_param( 'document' );
		if ( ! is_array( $document ) ) {
			return new WP_REST_Response( [ 'success' => false, 'message' => __( 'A document object is required.', 'projectpress' ) ], 400 );
		}
		$result = ( new \ProjectPress\Includes\Plugins\SPDX\Includes\Policies\PolicyEvaluator() )->evaluate( $document );
		$project = \ProjectPress\Includes\Project\ProjectManager::get_instance()->resolve( (string) $request->get_param( 'project' ) );
		if ( ! is_wp_error( $project ) ) {
			foreach ( $result['findings'] as $finding ) {
				\ProjectPress\Includes\Functions\Helpers\DBHelper::insert( 'spdx_policy_findings', [
					'project_id' => $project->get_id(),
					'code' => sanitize_key( (string) $finding['code'], 'spdx_policy' ),
					'severity' => sanitize_key( (string) $finding['severity'], 'information' ),
					'category' => sanitize_key( (string) $finding['category'], 'licence_policy' ),
					'message' => sanitize_text_field( (string) $finding['message'] ),
					'related_entity_identifier' => sanitize_text_field( (string) $finding['related_entity_identifier'] ),
					'created_at' => current_time( 'mysql', true ),
				] );
			}
		}
		return rest_ensure_response( [ 'success' => true, 'data' => $result ] );
	}

	public function rest_policy_index( WP_REST_Request $request ): WP_REST_Response {
		$project = \ProjectPress\Includes\Project\ProjectManager::get_instance()->resolve( (string) $request->get_param( 'project' ) );
		if ( is_wp_error( $project ) ) {
			return new WP_REST_Response( [ 'success' => false, 'message' => __( 'Project not found.', 'projectpress' ) ], 404 );
		}
		$profiles = \ProjectPress\Includes\Functions\Helpers\DBHelper::get_all( 'spdx_policy_profiles', [ 'project_id' => $project->get_id() ], '*', 'name ASC' );
		foreach ( $profiles as &$profile ) {
			$profile['payload'] = json_decode( (string) $profile['payload'], true );
		}
		unset( $profile );
		return rest_ensure_response( [ 'success' => true, 'data' => $profiles ] );
	}

	public function rest_policy_create( WP_REST_Request $request ): WP_REST_Response {
		$project = \ProjectPress\Includes\Project\ProjectManager::get_instance()->resolve( (string) $request->get_param( 'project' ) );
		if ( is_wp_error( $project ) ) {
			return new WP_REST_Response( [ 'success' => false, 'message' => __( 'Project not found.', 'projectpress' ) ], 404 );
		}
		$payload = $request->get_param( 'payload' );
		$id = \ProjectPress\Includes\Functions\Helpers\DBHelper::insert( 'spdx_policy_profiles', [
			'project_id' => $project->get_id(),
			'name' => sanitize_text_field( (string) $request->get_param( 'name' ) ),
			'payload' => wp_json_encode( is_array( $payload ) ? $payload : [] ),
			'created_by' => get_current_user_id(),
			'created_at' => current_time( 'mysql', true ),
			'updated_at' => current_time( 'mysql', true ),
		] );
		if ( false === $id ) {
			return new WP_REST_Response( [ 'success' => false, 'message' => __( 'Policy profile could not be saved.', 'projectpress' ) ], 500 );
		}
		return rest_ensure_response( [ 'success' => true, 'data' => [ 'id' => (int) $id ] ], 201 );
	}

	public function rest_report( WP_REST_Request $request ): WP_REST_Response {
		$summary = Includes::get_instance()->summary( (string) $request->get_param( 'project' ) );
		if ( is_wp_error( $summary ) ) {
			return new WP_REST_Response( [ 'success' => false, 'message' => $summary->get_error_message() ], 404 );
		}
		$type = sanitize_key( (string) $request->get_param( 'type' ) );
		$format = sanitize_key( (string) $request->get_param( 'format' ) );
		$document = $summary['document'];
		$report = [
			'type' => $type,
			'project_id' => $summary['project_id'],
			'document' => $document,
		];
		if ( 'licences' === $type ) {
			$licenses = [];
			foreach ( $document['packages'] ?? [] as $package ) {
				if ( ! is_array( $package ) ) {
					continue;
				}
				$licenses[] = [
					'package' => (string) ( $package['name'] ?? '' ),
					'license_concluded' => (string) ( $package['licenseConcluded'] ?? 'NOASSERTION' ),
					'license_declared' => (string) ( $package['licenseDeclared'] ?? 'NOASSERTION' ),
				];
			}
			$report['rows'] = $licenses;
		}
		$service = new \ProjectPress\Includes\Plugins\SPDX\Includes\Reports\ReportService();
		if ( 'csv' === $format ) {
			$rows = $report['rows'] ?? [];
			$csv = $service->csv( $rows, [ 'package', 'license_concluded', 'license_declared' ] );
			$response = new WP_REST_Response( [ 'success' => true, 'data' => $csv ] );
			$response->header( 'Content-Type', 'text/csv; charset=utf-8' );
			return $response;
		}
		return rest_ensure_response( [ 'success' => true, 'data' => $report, 'json' => $service->json( $report ) ] );
	}

	public static function get_instance(): self {
		return self::$instance ??= new self();
	}
}
