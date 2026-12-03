<?php
/**
 * SPDX licence policy evaluator.
 *
 * @package ProjectPress\Includes\Plugins\SPDX\Includes\Policies
 */

namespace ProjectPress\Includes\Plugins\SPDX\Includes\Policies;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class PolicyEvaluator {
	public function evaluate( array $document, array $profile = [] ): array {
		$allowed = array_filter( array_map( 'sanitize_text_field', (array) ( $profile['allowed'] ?? [] ) ) );
		$denied = array_filter( array_map( 'sanitize_text_field', (array) ( $profile['denied'] ?? [] ) ) );
		$findings = [];
		foreach ( $document['packages'] ?? [] as $package ) {
			if ( ! is_array( $package ) ) {
				continue;
			}
			$license = strtoupper( sanitize_text_field( (string) ( $package['licenseConcluded'] ?? $package['licenseDeclared'] ?? '' ) ) );
			if ( '' === $license || 'NOASSERTION' === $license ) {
				$findings[] = $this->finding( 'missing_license', 'warning', $package, __( 'The package has no conclusive licence data.', 'projectpress' ) );
				continue;
			}
			if ( [] !== $denied && in_array( $license, array_map( 'strtoupper', $denied ), true ) ) {
				$findings[] = $this->finding( 'denied_license', 'error', $package, __( 'The package uses a denied SPDX licence identifier.', 'projectpress' ) );
			} elseif ( [] !== $allowed && ! in_array( $license, array_map( 'strtoupper', $allowed ), true ) ) {
				$findings[] = $this->finding( 'license_not_allowed', 'error', $package, __( 'The package licence is not in the allowed set.', 'projectpress' ) );
			}
		}
		return [
			'disclaimer' => __( 'Automated policy findings assist compliance review and do not constitute legal advice.', 'projectpress' ),
			'findings' => $findings,
		];
	}

	private function finding( string $code, string $severity, array $package, string $message ): array {
		return [
			'code' => $code,
			'severity' => $severity,
			'category' => 'licence_policy',
			'message' => $message,
			'related_entity_type' => 'package',
			'related_entity_identifier' => (string) ( $package['SPDXID'] ?? $package['name'] ?? '' ),
		];
	}
}
