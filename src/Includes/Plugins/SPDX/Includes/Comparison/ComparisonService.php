<?php
/**
 * SPDX document comparison service.
 *
 * @package ProjectPress\Includes\Plugins\SPDX\Includes\Comparison
 */

namespace ProjectPress\Includes\Plugins\SPDX\Includes\Comparison;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class ComparisonService {
	public function compare( array $left, array $right ): array {
		$left_packages = $this->package_map( $left['packages'] ?? [] );
		$right_packages = $this->package_map( $right['packages'] ?? [] );
		$added = array_values( array_diff_key( $right_packages, $left_packages ) );
		$removed = array_values( array_diff_key( $left_packages, $right_packages ) );
		$changed = [];
		foreach ( array_intersect_key( $left_packages, $right_packages ) as $key => $left_package ) {
			$right_package = $right_packages[ $key ];
			if ( $left_package !== $right_package ) {
				$changed[] = [
					'key' => $key,
					'left' => $left_package,
					'right' => $right_package,
				];
			}
		}
		$left_relationships = $this->relationship_map( $left['relationships'] ?? [] );
		$right_relationships = $this->relationship_map( $right['relationships'] ?? [] );
		return [
			'summary' => [
				'added_packages' => count( $added ),
				'removed_packages' => count( $removed ),
				'changed_packages' => count( $changed ),
				'added_relationships' => count( array_diff_key( $right_relationships, $left_relationships ) ),
				'removed_relationships' => count( array_diff_key( $left_relationships, $right_relationships ) ),
			],
			'added_packages' => $added,
			'removed_packages' => $removed,
			'changed_packages' => $changed,
			'added_relationships' => array_values( array_diff_key( $right_relationships, $left_relationships ) ),
			'removed_relationships' => array_values( array_diff_key( $left_relationships, $right_relationships ) ),
		];
	}

	private function package_map( array $packages ): array {
		$map = [];
		foreach ( $packages as $package ) {
			if ( ! is_array( $package ) ) {
				continue;
			}
			$purl = '';
			foreach ( $package['externalRefs'] ?? [] as $reference ) {
				if ( is_array( $reference ) && 'purl' === ( $reference['referenceType'] ?? '' ) ) {
					$purl = (string) $reference['referenceLocator'];
					break;
				}
			}
			$key = '' !== $purl
				? 'purl:' . $purl
				: 'name-version:' . strtolower( (string) ( $package['name'] ?? '' ) ) . '@' . strtolower( (string) ( $package['versionInfo'] ?? '' ) );
			$map[ $key ] = $package;
		}
		return $map;
	}

	private function relationship_map( array $relationships ): array {
		$map = [];
		foreach ( $relationships as $relationship ) {
			if ( ! is_array( $relationship ) ) {
				continue;
			}
			$key = ( $relationship['spdxElementId'] ?? '' ) . '|' . ( $relationship['relationshipType'] ?? '' ) . '|' . ( $relationship['relatedSpdxElement'] ?? '' );
			$map[ $key ] = $relationship;
		}
		return $map;
	}
}
