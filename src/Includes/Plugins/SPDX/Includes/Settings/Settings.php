<?php
/**
 * SPDX plugin settings.
 *
 * @package ProjectPress\Includes\Plugins\SPDX\Includes\Settings
 */

namespace ProjectPress\Includes\Plugins\SPDX\Includes\Settings;

use ProjectPress\Includes\Settings\Settings as BaseSettings;
use ProjectPress\Includes\Functions\Helpers\SanitizationHelper;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class Settings {
	public function register(): void {
		BaseSettings::register_group( 'spdx', [
			'enabled' => false,
			'catalogue_source' => 'https://raw.githubusercontent.com/spdx/license-list-data/main/json/licenses.json',
			'catalogue_exceptions_source' => 'https://raw.githubusercontent.com/spdx/license-list-data/main/json/exceptions.json',
			'catalogue_auto_update' => false,
			'catalogue_update_interval' => 'weekly',
			'import_max_bytes' => 10485760,
			'enabled_spdx_versions' => [ 'SPDX-2.3' ],
			'default_creator' => 'Tool: ProjectPress SPDX-0.1.0',
			'namespace_base' => '',
			'external_tools_enabled' => false,
		] );
	}

	public function is_enabled(): bool {
		$settings = BaseSettings::get_group( 'spdx', [] ) ?? [];
		return ! empty( $settings['enabled'] );
	}

	public function get_settings_page(): array {
		return [
			'slug' => 'spdx',
			'label' => __( 'SPDX', 'projectpress' ),
			'title' => __( 'SPDX Settings', 'projectpress' ),
			'layout' => 'table',
			'fields' => [
				[
					'key' => 'enabled',
					'label' => __( 'Enable SPDX Integration', 'projectpress' ),
					'description' => __( 'Enable SPDX project workspace and API features.', 'projectpress' ),
					'type' => 'switch',
					'default' => false,
				],
				[
					'key' => 'catalogue_auto_update',
					'label' => __( 'Automatic Licence Catalogue Updates', 'projectpress' ),
					'description' => __( 'Periodically refresh the local SPDX licence catalogue.', 'projectpress' ),
					'type' => 'switch',
					'default' => false,
				],
				[
					'key' => 'catalogue_update_interval',
					'label' => __( 'Catalogue Update Interval', 'projectpress' ),
					'description' => __( 'WordPress schedule used for catalogue updates.', 'projectpress' ),
					'type' => 'select',
					'options' => [
						[ 'value' => 'daily', 'label' => __( 'Daily', 'projectpress' ) ],
						[ 'value' => 'weekly', 'label' => __( 'Weekly', 'projectpress' ) ],
						[ 'value' => 'monthly', 'label' => __( 'Monthly', 'projectpress' ) ],
					],
					'default' => 'weekly',
				],
				[
					'key' => 'import_max_bytes',
					'label' => __( 'Maximum Import Size', 'projectpress' ),
					'description' => __( 'Maximum uploaded SPDX document size in bytes.', 'projectpress' ),
					'type' => 'text',
					'default' => 10485760,
				],
				[
					'key' => 'default_creator',
					'label' => __( 'Default SPDX Creator', 'projectpress' ),
					'description' => __( 'Creator string used in newly generated SPDX documents.', 'projectpress' ),
					'type' => 'text',
					'default' => 'Tool: ProjectPress SPDX-0.1.0',
				],
				[
					'key' => 'namespace_base',
					'label' => __( 'Document Namespace Base', 'projectpress' ),
					'description' => __( 'Optional base URL for SPDX document namespaces.', 'projectpress' ),
					'type' => 'text',
					'default' => '',
				],
				[
					'key' => 'external_tools_enabled',
					'label' => __( 'Enable External SPDX Tools', 'projectpress' ),
					'description' => __( 'Reserved for future optional external tool integrations.', 'projectpress' ),
					'type' => 'switch',
					'default' => false,
				],
			],
		];
	}

	public function sanitize( $input ): array {
		$input = is_array( $input ) ? $input : [];
		$existing = BaseSettings::get_group( 'spdx', [] ) ?? [];
		$clean = [
			'enabled' => ! empty( $input['enabled'] ) && in_array( $input['enabled'], [ true, 1, '1', 'true', 'on' ], true ),
			'catalogue_auto_update' => ! empty( $input['catalogue_auto_update'] ) && in_array( $input['catalogue_auto_update'], [ true, 1, '1', 'true', 'on' ], true ),
			'external_tools_enabled' => ! empty( $input['external_tools_enabled'] ) && in_array( $input['external_tools_enabled'], [ true, 1, '1', 'true', 'on' ], true ),
			'catalogue_update_interval' => in_array( sanitize_key( (string) ( $input['catalogue_update_interval'] ?? 'weekly' ) ), [ 'daily', 'weekly', 'monthly' ], true )
				? sanitize_key( (string) $input['catalogue_update_interval'] )
				: 'weekly',
			'import_max_bytes' => max( 1024, min( 104857600, absint( $input['import_max_bytes'] ?? 10485760 ) ) ),
			'enabled_spdx_versions' => [ 'SPDX-2.3' ],
			'default_creator' => SanitizationHelper::text( (string) ( $input['default_creator'] ?? 'Tool: ProjectPress SPDX-0.1.0' ), 'Tool: ProjectPress SPDX-0.1.0' ),
			'namespace_base' => esc_url_raw( (string) ( $input['namespace_base'] ?? '' ) ),
			'catalogue_source' => (string) ( $existing['catalogue_source'] ?? 'https://raw.githubusercontent.com/spdx/license-list-data/main/json/licenses.json' ),
			'catalogue_exceptions_source' => (string) ( $existing['catalogue_exceptions_source'] ?? 'https://raw.githubusercontent.com/spdx/license-list-data/main/json/exceptions.json' ),
		];
		BaseSettings::set_group( 'spdx', array_merge( $existing, $clean ) );
		return $clean;
	}
}
