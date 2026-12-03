<?php
/**
 * SPDX import preview builder.
 *
 * @package ProjectPress\Includes\Plugins\SPDX\Includes\Import
 */

namespace ProjectPress\Includes\Plugins\SPDX\Includes\Import;

use ProjectPress\Includes\Functions\Helpers\DBHelper;
use ProjectPress\Includes\Plugins\SPDX\Includes\Domain\Document;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class ImportPreview {
	public function build( int $project_id, Document $document ): array {
		$packages = $document->packages();
		$relationships = $document->relationships();
		$files = $document->files();
		$extracted = $document->extracted_licensing_infos();
		$warnings = [];
		if ( '' === $document->namespace() ) {
			$warnings[] = [ 'code' => 'missing_namespace', 'severity' => 'warning', 'message' => __( 'documentNamespace is missing.', 'projectpress' ) ];
		}
		if ( [] === $document->creation_info() ) {
			$warnings[] = [ 'code' => 'missing_creation_info', 'severity' => 'warning', 'message' => __( 'creationInfo is missing.', 'projectpress' ) ];
		}

		$duplicates = [];
		foreach ( $packages as $package ) {
			if ( ! is_array( $package ) ) {
				continue;
			}
			$name = sanitize_text_field( (string) ( $package['name'] ?? '' ) );
			$version = sanitize_text_field( (string) ( $package['versionInfo'] ?? '' ) );
			if ( '' === $name ) {
				continue;
			}
			$existing = DBHelper::get_row(
				'packages',
				[
					'project_id' => absint( $project_id ),
					'name' => $name,
					'version' => $version,
				]
			);
			if ( is_array( $existing ) ) {
				$duplicates[] = [
					'name' => $name,
					'version' => $version,
					'existing_id' => (int) $existing['id'],
				];
			}
		}

		return [
			'name' => $document->name(),
			'namespace' => $document->namespace(),
			'spdx_version' => $document->spdx_version(),
			'package_count' => count( $packages ),
			'file_count' => count( $files ),
			'extracted_licensing_info_count' => count( $extracted ),
			'relationship_count' => count( $relationships ),
			'extension_property_count' => count( $document->extension_data() ),
			'duplicates' => $duplicates,
			'warnings' => $warnings,
		];
	}
}
