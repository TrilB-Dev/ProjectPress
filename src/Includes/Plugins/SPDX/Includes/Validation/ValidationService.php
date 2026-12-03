<?php
/**
 * SPDX structural validation service.
 *
 * @package ProjectPress\Includes\Plugins\SPDX\Includes\Validation
 */

namespace ProjectPress\Includes\Plugins\SPDX\Includes\Validation;

use ProjectPress\Includes\Plugins\SPDX\Includes\Domain\Document;
use ProjectPress\Includes\Functions\Helpers\DBHelper;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class ValidationService {
	public function persist( int $project_id, ?int $document_id, Document $document ): array|false {
		$result = $this->validate( $document );
		$run_id = DBHelper::insert( 'spdx_validation_runs', [
			'project_id' => absint( $project_id ),
			'document_id' => $document_id,
			'status' => $result['valid'] ? 'valid' : 'invalid',
			'summary' => wp_json_encode( [
				'error_count' => $result['error_count'],
				'warning_count' => $result['warning_count'],
				'information_count' => $result['information_count'],
			] ),
			'created_by' => get_current_user_id(),
			'created_at' => current_time( 'mysql', true ),
		] );
		if ( false === $run_id ) {
			return false;
		}
		foreach ( $result['findings'] as $finding ) {
			DBHelper::insert( 'spdx_validation_findings', [
				'run_id' => $run_id,
				'project_id' => absint( $project_id ),
				'code' => sanitize_key( (string) $finding['code'], 'spdx_validation' ),
				'severity' => sanitize_key( (string) $finding['severity'], 'information' ),
				'category' => sanitize_key( (string) $finding['category'], 'document' ),
				'message' => sanitize_text_field( (string) $finding['message'] ),
				'json_path' => sanitize_text_field( (string) ( $finding['json_path'] ?? '' ) ),
				'entity_type' => sanitize_key( (string) ( $finding['related_entity_type'] ?? '' ) ),
				'entity_identifier' => sanitize_text_field( (string) ( $finding['related_entity_identifier'] ?? '' ) ),
				'remediation' => sanitize_textarea_field( (string) ( $finding['remediation'] ?? '' ) ),
				'created_at' => current_time( 'mysql', true ),
			] );
		}
		return [ 'run_id' => $run_id ] + $result;
	}
	public function validate( Document $document ): array {
		$data = $document->to_array();
		$findings = [];
		$ids = [];

		$this->required( $findings, $data, 'spdxVersion', 'SPDX-2.3', 'supported_spdx_version' );
		$this->required( $findings, $data, 'dataLicense', 'CC0-1.0', 'required_document_field' );
		$this->required( $findings, $data, 'SPDXID', 'SPDXRef-DOCUMENT', 'document_spdx_id' );
		$this->required( $findings, $data, 'name', null, 'required_document_field' );
		$this->required( $findings, $data, 'documentNamespace', null, 'required_document_field' );

		if ( ! preg_match( '/^SPDXRef-[A-Za-z0-9.-]+$/', (string) ( $data['SPDXID'] ?? '' ) ) ) {
			$findings[] = $this->finding( 'invalid_document_spdx_id', 'error', 'identifier', 'Document SPDXID is invalid.', 'SPDXID' );
		}

		$elements = [];
		foreach ( array_merge( $document->packages(), $document->files() ) as $element ) {
			if ( ! is_array( $element ) ) {
				continue;
			}
			$id = (string) ( $element['SPDXID'] ?? '' );
			if ( '' === $id ) {
				$findings[] = $this->finding( 'missing_element_spdx_id', 'error', 'identifier', 'An SPDX package or file is missing SPDXID.', 'packages/files' );
				continue;
			}
			if ( ! preg_match( '/^SPDXRef-[A-Za-z0-9.-]+$/', $id ) ) {
				$findings[] = $this->finding( 'invalid_element_spdx_id', 'error', 'identifier', 'A package or file SPDXID is invalid.', $id );
			}
			if ( isset( $ids[ $id ] ) ) {
				$findings[] = $this->finding( 'duplicate_spdx_id', 'error', 'identifier', 'An SPDXID is used more than once.', $id );
			}
			$ids[ $id ] = true;
			$elements[ $id ] = true;
		}
		$elements['SPDXRef-DOCUMENT'] = true;

		foreach ( $document->relationships() as $relationship ) {
			if ( ! is_array( $relationship ) ) {
				continue;
			}
			$source = (string) ( $relationship['spdxElementId'] ?? '' );
			$target = (string) ( $relationship['relatedSpdxElement'] ?? '' );
			if ( '' === $source || '' === $target ) {
				$findings[] = $this->finding( 'invalid_relationship', 'error', 'relationship', 'A relationship requires source and target identifiers.', null );
				continue;
			}
			if ( ! isset( $elements[ $source ] ) ) {
				$findings[] = $this->finding( 'missing_relationship_source', 'error', 'relationship', 'Relationship source does not exist.', $source );
			}
			if ( ! isset( $elements[ $target ] ) ) {
				$findings[] = $this->finding( 'missing_relationship_target', 'error', 'relationship', 'Relationship target does not exist.', $target );
			}
		}

		foreach ( $document->packages() as $package ) {
			if ( ! is_array( $package ) ) {
				continue;
			}
			if ( isset( $package['checksums'] ) && is_array( $package['checksums'] ) ) {
				foreach ( $package['checksums'] as $checksum ) {
					if ( ! is_array( $checksum ) ) {
						continue;
					}
					$value = (string) ( $checksum['checksumValue'] ?? '' );
					if ( '' === $value || ! preg_match( '/^[A-Fa-f0-9]+$/', $value ) ) {
						$findings[] = $this->finding( 'invalid_checksum', 'error', 'checksum', 'A package checksum is invalid.', (string) ( $checksum['algorithm'] ?? '' ) );
					}
				}
			}
		}

		$errors = count( array_filter( $findings, static fn( array $finding ): bool => 'error' === $finding['severity'] ) );
		return [
			'valid' => 0 === $errors,
			'error_count' => $errors,
			'warning_count' => count( array_filter( $findings, static fn( array $finding ): bool => 'warning' === $finding['severity'] ) ),
			'information_count' => count( array_filter( $findings, static fn( array $finding ): bool => 'information' === $finding['severity'] ) ),
			'findings' => $findings,
		];
	}

	private function required( array &$findings, array $data, string $key, ?string $expected, string $code ): void {
		if ( ! array_key_exists( $key, $data ) || '' === (string) $data[ $key ] ) {
			$findings[] = $this->finding( $code, 'error', 'document', sprintf( '%s is required.', $key ), $key );
			return;
		}
		if ( null !== $expected && ( 'spdxVersion' === $key || 'dataLicense' === $key ) && $expected !== (string) $data[ $key ] ) {
			$findings[] = $this->finding( $code, 'error', 'document', sprintf( '%s must be %s.', $key, $expected ), $key );
		}
	}

	private function finding( string $code, string $severity, string $category, string $message, ?string $path ): array {
		return [
			'code' => $code,
			'severity' => $severity,
			'category' => $category,
			'message' => $message,
			'json_path' => $path,
			'related_entity_type' => null,
			'related_entity_identifier' => null,
			'remediation' => null,
		];
	}
}
