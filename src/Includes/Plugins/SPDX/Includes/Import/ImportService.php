<?php
/**
 * SPDX import service.
 *
 * @package ProjectPress\Includes\Plugins\SPDX\Includes\Import
 */

namespace ProjectPress\Includes\Plugins\SPDX\Includes\Import;

use ProjectPress\Includes\Functions\Helpers\DBHelper;
use ProjectPress\Includes\Plugins\SPDX\Includes\Domain\Document;
use ProjectPress\Includes\Plugins\SPDX\Includes\Storage\AuditService;
use ProjectPress\Includes\Project\Core\ProjectPermissions;
use ProjectPress\Includes\Project\ProjectManager;
use WP_Error;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class ImportService {
	private ProjectManager $projects;
	private ProjectPermissions $permissions;

	public function __construct( ?ProjectManager $projects = null, ?ProjectPermissions $permissions = null ) {
		$this->projects = $projects ?? ProjectManager::get_instance();
		$this->permissions = $permissions ?? new ProjectPermissions();
	}

	public function preview( string $project, Document $document ): array|WP_Error {
		$resolved = $this->projects->resolve( $project );
		if ( is_wp_error( $resolved ) ) {
			return new WP_Error( 'projectpress_spdx_project_not_found', __( 'Project not found.', 'projectpress' ) );
		}
		if ( ! $this->permissions->can_view( $resolved ) ) {
			return new WP_Error( 'projectpress_spdx_forbidden', __( 'You cannot view this project SPDX data.', 'projectpress' ) );
		}
		return ( new ImportPreview() )->build( $resolved->get_id(), $document );
	}

	public function import( string $project, Document $document, string $mode = 'create' ): array|WP_Error {
		$resolved = $this->projects->resolve( $project );
		if ( is_wp_error( $resolved ) ) {
			return new WP_Error( 'projectpress_spdx_project_not_found', __( 'Project not found.', 'projectpress' ) );
		}
		if ( ! $this->permissions->can_edit( $resolved ) ) {
			return new WP_Error( 'projectpress_spdx_forbidden', __( 'You cannot import SPDX data into this project.', 'projectpress' ) );
		}
		$mode = in_array( $mode, [ 'create', 'merge', 'update' ], true ) ? $mode : 'create';
		$now = current_time( 'mysql', true );
		$document_id = DBHelper::insert( 'spdx_documents', [
			'project_id' => $resolved->get_id(),
			'name' => sanitize_text_field( $document->name() ),
			'spdx_version' => $document->spdx_version(),
			'document_namespace' => esc_url_raw( $document->namespace() ),
			'source_type' => 'uploaded',
			'payload' => wp_json_encode( $document->to_array() ),
			'validation_status' => 'pending',
			'package_count' => count( $document->packages() ),
			'relationship_count' => count( $document->relationships() ),
			'created_by' => get_current_user_id(),
			'created_at' => $now,
			'updated_at' => $now,
		] );
		if ( false === $document_id ) {
			return new WP_Error( 'projectpress_spdx_import_failed', __( 'The SPDX document could not be stored.', 'projectpress' ) );
		}

		$imported_packages = 0;
		$imported_package_ids = [];
		foreach ( $document->packages() as $package ) {
			if ( ! is_array( $package ) || '' === trim( (string) ( $package['name'] ?? '' ) ) ) {
				continue;
			}
			$id = DBHelper::insert( 'packages', [
				'project_id' => $resolved->get_id(),
				'name' => sanitize_text_field( (string) $package['name'] ),
				'version' => sanitize_text_field( (string) ( $package['versionInfo'] ?? '' ) ),
				'description' => sanitize_textarea_field( (string) ( $package['description'] ?? '' ) ),
				'identifier' => sanitize_text_field( (string) ( $package['SPDXID'] ?? '' ) ),
				'uri' => esc_url_raw( (string) ( $package['downloadLocation'] ?? '' ) ),
				'licence' => sanitize_text_field( (string) ( $package['licenseConcluded'] ?? $package['licenseDeclared'] ?? '' ) ),
				'format' => 'spdx-2.3',
				'payload' => wp_json_encode( $package ),
				'created_by' => get_current_user_id(),
				'created_at' => $now,
				'updated_at' => $now,
			] );
			if ( false === $id ) {
				foreach ( $imported_package_ids as $imported_package_id ) {
					DBHelper::delete( 'packages', [ 'id' => $imported_package_id, 'project_id' => $resolved->get_id() ] );
				}
				DBHelper::delete( 'spdx_element_mappings', [ 'document_id' => $document_id, 'project_id' => $resolved->get_id() ] );
				DBHelper::delete( 'spdx_documents', [ 'id' => $document_id, 'project_id' => $resolved->get_id() ] );
				return new WP_Error( 'projectpress_spdx_import_partial', __( 'The SPDX import failed and was rolled back.', 'projectpress' ) );
			}
			$imported_package_ids[] = (int) $id;
			$spdx_id = sanitize_text_field( (string) ( $package['SPDXID'] ?? '' ) );
			if ( '' !== $spdx_id ) {
				DBHelper::insert( 'spdx_element_mappings', [
					'document_id' => $document_id,
					'project_id' => $resolved->get_id(),
					'local_type' => 'package',
					'local_id' => (int) $id,
					'spdx_id' => $spdx_id,
					'extension_data' => wp_json_encode( $document->extension_data() ),
					'created_at' => $now,
					'updated_at' => $now,
				] );
			}
			$imported_packages++;
		}

		$imported_asset_ids = [];
		foreach ( $document->files() as $file ) {
			if ( ! is_array( $file ) ) {
				continue;
			}
			$file_name = sanitize_text_field( (string) ( $file['fileName'] ?? '' ) );
			$spdx_id = sanitize_text_field( (string) ( $file['SPDXID'] ?? '' ) );
			if ( '' === $file_name && '' === $spdx_id ) {
				continue;
			}
			$id = DBHelper::insert( 'composition_assets', [
				'project_id' => $resolved->get_id(),
				'name' => '' !== $file_name ? $file_name : $spdx_id,
				'identifier' => $spdx_id,
				'description' => sanitize_textarea_field( (string) ( $file['noticeText'] ?? '' ) ),
				'licence' => sanitize_text_field( (string) ( $file['licenseConcluded'] ?? 'NOASSERTION' ) ),
				'format' => 'spdx-2.3-file',
				'payload' => wp_json_encode( $file ),
				'created_by' => get_current_user_id(),
				'created_at' => $now,
				'updated_at' => $now,
			] );
			if ( false === $id ) {
				foreach ( $imported_asset_ids as $asset_id ) {
					DBHelper::delete( 'composition_assets', [ 'id' => $asset_id, 'project_id' => $resolved->get_id() ] );
				}
				foreach ( $imported_package_ids as $package_id ) {
					DBHelper::delete( 'packages', [ 'id' => $package_id, 'project_id' => $resolved->get_id() ] );
				}
				DBHelper::delete( 'spdx_element_mappings', [ 'document_id' => $document_id, 'project_id' => $resolved->get_id() ] );
				DBHelper::delete( 'spdx_documents', [ 'id' => $document_id, 'project_id' => $resolved->get_id() ] );
				return new WP_Error( 'projectpress_spdx_import_partial', __( 'The SPDX import failed and was rolled back.', 'projectpress' ) );
			}
			$imported_asset_ids[] = (int) $id;
			if ( '' !== $spdx_id ) {
				DBHelper::insert( 'spdx_element_mappings', [
					'document_id' => $document_id,
					'project_id' => $resolved->get_id(),
					'local_type' => 'file',
					'local_id' => (int) $id,
					'spdx_id' => $spdx_id,
					'extension_data' => wp_json_encode( $file ),
					'created_at' => $now,
					'updated_at' => $now,
				] );
			}
		}

		foreach ( $document->extracted_licensing_infos() as $license_info ) {
			if ( ! is_array( $license_info ) ) {
				continue;
			}
			DBHelper::insert( 'composition_licences', [
				'project_id' => $resolved->get_id(),
				'name' => sanitize_text_field( (string) ( $license_info['name'] ?? $license_info['licenseId'] ?? '' ) ),
				'identifier' => sanitize_text_field( (string) ( $license_info['licenseId'] ?? '' ) ),
				'description' => sanitize_textarea_field( (string) ( $license_info['comment'] ?? '' ) ),
				'licence' => sanitize_text_field( (string) ( $license_info['licenseId'] ?? '' ) ),
				'format' => 'spdx-2.3-extracted',
				'payload' => wp_json_encode( $license_info ),
				'created_by' => get_current_user_id(),
				'created_at' => $now,
				'updated_at' => $now,
			] );
		}

		foreach ( $document->relationships() as $relationship ) {
			if ( ! is_array( $relationship ) ) {
				continue;
			}
			$source_spdx = sanitize_text_field( (string) ( $relationship['spdxElementId'] ?? '' ) );
			$target_spdx = sanitize_text_field( (string) ( $relationship['relatedSpdxElement'] ?? '' ) );
			if ( '' === $source_spdx || '' === $target_spdx ) {
				continue;
			}
			$source_mapping = DBHelper::get_row( 'spdx_element_mappings', [ 'document_id' => $document_id, 'spdx_id' => $source_spdx ] );
			$target_mapping = DBHelper::get_row( 'spdx_element_mappings', [ 'document_id' => $document_id, 'spdx_id' => $target_spdx ] );
			if ( ! is_array( $source_mapping ) && 'SPDXRef-DOCUMENT' === $source_spdx ) {
				$source_mapping = [ 'local_id' => $document_id, 'local_type' => 'document' ];
			}
			if ( ! is_array( $target_mapping ) && 'SPDXRef-DOCUMENT' === $target_spdx ) {
				$target_mapping = [ 'local_id' => $document_id, 'local_type' => 'document' ];
			}
			if ( ! is_array( $source_mapping ) || ! is_array( $target_mapping ) ) {
				continue;
			}
			DBHelper::insert( 'composition_relationships', [
				'project_id' => $resolved->get_id(),
				'name' => '',
				'identifier' => '',
				'uri' => '',
				'source_type' => (string) $source_mapping['local_type'],
				'source_id' => (int) $source_mapping['local_id'],
				'target_type' => (string) $target_mapping['local_type'],
				'target_id' => (int) $target_mapping['local_id'],
				'relationship_type' => sanitize_key( (string) ( $relationship['relationshipType'] ?? 'DEPENDS_ON' ), 'DEPENDS_ON' ),
				'description' => sanitize_textarea_field( (string) ( $relationship['comment'] ?? '' ) ),
				'format' => 'spdx-2.3',
				'payload' => wp_json_encode( $relationship ),
				'created_by' => get_current_user_id(),
				'created_at' => $now,
				'updated_at' => $now,
			] );
		}

		( new AuditService() )->record( $resolved->get_id(), 'spdx_import_completed', [
			'document_id' => $document_id,
			'mode' => $mode,
			'package_count' => $imported_packages,
			'relationship_count' => count( $document->relationships() ),
		] );

		return [
			'document_id' => (int) $document_id,
			'mode' => $mode,
			'imported_packages' => $imported_packages,
		];
	}
}
