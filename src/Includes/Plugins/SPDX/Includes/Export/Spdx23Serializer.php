<?php
/**
 * Deterministic SPDX 2.3 JSON serializer.
 *
 * @package ProjectPress\Includes\Plugins\SPDX\Includes\Export
 */

namespace ProjectPress\Includes\Plugins\SPDX\Includes\Export;

use ProjectPress\Includes\Plugins\SPDX\Includes\Domain\Document;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class Spdx23Serializer {
	public function serialize( Document $document ): string {
		$data = $document->to_array();
		$data = $this->sort_document( $data );
		$json = function_exists( '\\wp_json_encode' )
			? \wp_json_encode( $data, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE )
			: json_encode( $data, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE );
		return false === $json ? '' : $json;
	}

	private function sort_document( array $data ): array {
		if ( isset( $data['packages'] ) && is_array( $data['packages'] ) ) {
			usort( $data['packages'], static fn( array $left, array $right ): int => strcmp(
				(string) ( $left['SPDXID'] ?? '' ),
				(string) ( $right['SPDXID'] ?? '' )
			) );
		}
		if ( isset( $data['files'] ) && is_array( $data['files'] ) ) {
			usort( $data['files'], static fn( array $left, array $right ): int => strcmp(
				(string) ( $left['SPDXID'] ?? '' ),
				(string) ( $right['SPDXID'] ?? '' )
			) );
		}
		if ( isset( $data['relationships'] ) && is_array( $data['relationships'] ) ) {
			usort( $data['relationships'], static function ( array $left, array $right ): int {
				return strcmp(
					( $left['spdxElementId'] ?? '' ) . '|' . ( $left['relationshipType'] ?? '' ) . '|' . ( $left['relatedSpdxElement'] ?? '' ),
					( $right['spdxElementId'] ?? '' ) . '|' . ( $right['relationshipType'] ?? '' ) . '|' . ( $right['relatedSpdxElement'] ?? '' )
				);
			} );
		}
		return $data;
	}
}
