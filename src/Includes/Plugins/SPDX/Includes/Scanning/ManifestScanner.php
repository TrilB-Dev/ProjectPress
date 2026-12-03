<?php
/**
 * Safe Composer and npm manifest scanner.
 *
 * @package ProjectPress\Includes\Plugins\SPDX\Includes\Scanning
 */

namespace ProjectPress\Includes\Plugins\SPDX\Includes\Scanning;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class ManifestScanner {
	public function scan( array $manifests ): array {
		$packages = [];
		$warnings = [];
		foreach ( $manifests as $manifest ) {
			if ( ! is_array( $manifest ) ) {
				continue;
			}
			$type = sanitize_key( (string) ( $manifest['type'] ?? '' ) );
			$data = $manifest['data'] ?? null;
			if ( ! is_array( $data ) ) {
				$warnings[] = [ 'code' => 'invalid_manifest', 'severity' => 'error', 'message' => __( 'Manifest data must be an object.', 'projectpress' ) ];
				continue;
			}
			if ( 'composer' === $type ) {
				$packages = array_merge( $packages, $this->composer( $data ) );
			} elseif ( 'npm' === $type ) {
				$packages = array_merge( $packages, $this->npm( $data ) );
			} else {
				$warnings[] = [ 'code' => 'unsupported_manifest', 'severity' => 'warning', 'message' => __( 'The manifest type is not supported.', 'projectpress' ) ];
			}
		}
		return [ 'packages' => $packages, 'warnings' => $warnings ];
	}

	private function composer( array $data ): array {
		$packages = [];
		foreach ( $data['packages'] ?? [] as $package ) {
			if ( ! is_array( $package ) ) {
				continue;
			}
			$packages[] = [
				'name' => (string) ( $package['name'] ?? '' ),
				'version' => (string) ( $package['version'] ?? '' ),
				'license' => is_array( $package['license'] ?? null ) ? implode( ' OR ', $package['license'] ) : (string) ( $package['license'] ?? '' ),
				'evidence' => 'composer.lock',
			];
		}
		return $packages;
	}

	private function npm( array $data ): array {
		$packages = [];
		foreach ( array_merge( $data['dependencies'] ?? [], $data['packages'] ?? [] ) as $key => $package ) {
			if ( is_string( $package ) ) {
				$packages[] = [
					'name' => (string) $key,
					'version' => sanitize_text_field( $package ),
					'license' => '',
					'evidence' => 'package-lock.json',
				];
				continue;
			}
			if ( is_array( $package ) ) {
				$packages[] = [
					'name' => (string) ( $package['name'] ?? $key ),
					'version' => (string) ( $package['version'] ?? '' ),
					'license' => (string) ( $package['license'] ?? '' ),
					'evidence' => 'package-lock.json',
				];
			}
		}
		return $packages;
	}
}
