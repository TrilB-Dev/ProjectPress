<?php
/**
 * SPDX 2.3 JSON document generator.
 *
 * @package ProjectPress\Includes\Plugins\SPDX\Includes\SBOM
 */

namespace ProjectPress\Includes\Plugins\SPDX\Includes\SBOM;

use ProjectPress\Includes\Project\Composition\SBOMService;
use ProjectPress\Includes\Project\Core\ProjectPermissions;
use ProjectPress\Includes\Project\ProjectManager;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class Generator {
	public function generate( $project, ?array $snapshot = null, array $options = [] ): array {
		$id = method_exists( $project, 'get_id' ) ? $project->get_id() : 0;
		$name = method_exists( $project, 'get_name' ) ? $project->get_name() : __( 'Project', 'projectpress' );
		$key = method_exists( $project, 'get_key' ) ? $project->get_key() : (string) $id;
		if ( null === $snapshot ) {
			$projects = ProjectManager::get_instance();
			$snapshot = ( new SBOMService( $projects->repository(), new ProjectPermissions() ) )->snapshot( absint( $id ) );
		}
		$snapshot = is_array( $snapshot ) ? $snapshot : [];
		$packages = [];
		foreach ( array_values( $snapshot['packages'] ?? [] ) as $index => $package ) {
			$package_name = sanitize_text_field( (string) ( $package['name'] ?? 'Package ' . ( $index + 1 ) ) );
			$packages[] = [
				'name' => $package_name,
				'SPDXID' => 'SPDXRef-Package-' . absint( $package['id'] ?? $index + 1 ),
				'versionInfo' => sanitize_text_field( (string) ( $package['version'] ?? '' ) ),
				'downloadLocation' => $this->safe_uri( $package['uri'] ?? '' ),
				'filesAnalyzed' => false,
				'licenseConcluded' => $this->license_expression( $package['licence'] ?? '' ),
				'licenseDeclared' => $this->license_expression( $package['licence'] ?? '' ),
				'copyrightText' => 'NOASSERTION',
				'externalRefs' => isset( $package['identifier'] ) && '' !== $package['identifier']
					? [ [
						'referenceCategory' => 'PACKAGE-MANAGER',
						'referenceType' => 'purl',
						'referenceLocator' => (string) $package['identifier'],
					] ]
					: [],
			];
		}
		if ( [] === $packages ) {
			$packages[] = [
				'name' => sanitize_text_field( $name ),
				'SPDXID' => 'SPDXRef-Project-' . absint( $id ),
				'downloadLocation' => 'NOASSERTION',
				'filesAnalyzed' => false,
				'licenseConcluded' => 'NOASSERTION',
				'licenseDeclared' => 'NOASSERTION',
				'copyrightText' => 'NOASSERTION',
			];
		}

		$relationships = [];
		foreach ( array_values( $snapshot['relationships'] ?? [] ) as $relationship ) {
			$source_id = absint( $relationship['source_id'] ?? $relationship['source_project_id'] ?? 0 );
			$target_id = absint( $relationship['target_id'] ?? $relationship['target_project_id'] ?? 0 );
			if ( $source_id < 1 || $target_id < 1 ) {
				continue;
			}
			$type = sanitize_text_field( (string) ( $relationship['relationship_type'] ?? $relationship['relationship'] ?? 'DEPENDS_ON' ) );
			$relationships[] = [
				'spdxElementId' => 'SPDXRef-' . absint( $source_id ),
				'relatedSpdxElement' => 'SPDXRef-' . absint( $target_id ),
				'relationshipType' => in_array( $type, [ 'DEPENDS_ON', 'CONTAINS', 'DESCRIBES', 'GENERATED_FROM' ], true )
					? $type
					: 'DEPENDS_ON',
			];
		}
		if ( [] === $relationships ) {
			$relationships[] = [
				'spdxElementId' => 'SPDXRef-DOCUMENT',
				'relatedSpdxElement' => $packages[0]['SPDXID'],
				'relationshipType' => 'DESCRIBES',
			];
		}

		$namespace_base = $this->namespace_base( $options );
		return [
			'spdxVersion' => 'SPDX-2.3',
			'dataLicense' => 'CC0-1.0',
			'SPDXID' => 'SPDXRef-DOCUMENT',
			'name' => sanitize_text_field( $name ) . ' SBOM',
			'documentNamespace' => $namespace_base . '/' . rawurlencode( (string) $key ) . '/' . $this->uuid(),
			'creationInfo' => [
				'created' => gmdate( 'Y-m-d\\TH:i:s\\Z' ),
				'creators' => [ $this->default_creator( $options ) ],
			],
			'documentDescribes' => [ $packages[0]['SPDXID'] ],
			'packages' => $packages,
			'relationships' => $relationships,
		];
	}

	private function safe_uri( string $uri ): string {
		$uri = esc_url_raw( $uri );
		return '' !== $uri ? $uri : 'NOASSERTION';
	}

	private function license_expression( string $license ): string {
		$license = trim( sanitize_text_field( $license ) );
		if ( '' === $license ) {
			return 'NOASSERTION';
		}
		return preg_match( '/^[A-Za-z0-9+.-]+(?:\\s+(?:AND|OR|WITH)\\s+[A-Za-z0-9+().-]+)*$/', $license )
			? $license
			: 'LicenseRef-' . sanitize_key( $license );
	}

	private function namespace_base( array $options = [] ): string {
		if ( isset( $options['namespace_base'] ) ) {
			return rtrim( function_exists( '\\esc_url_raw' ) ? \esc_url_raw( (string) $options['namespace_base'] ) : (string) $options['namespace_base'], '/' );
		}
		$settings = \ProjectPress\Includes\Settings\Settings::get_group( 'spdx', [] ) ?? [];
		$base = esc_url_raw( (string) ( $settings['namespace_base'] ?? '' ) );
		return '' !== $base ? rtrim( $base, '/' ) : rtrim( home_url( '/projectpress/spdx' ), '/' );
	}

	private function uuid(): string {
		if ( function_exists( '\\wp_generate_uuid4' ) ) {
			return \wp_generate_uuid4();
		}
		$bytes = random_bytes( 16 );
		$bytes[6] = chr( ( ord( $bytes[6] ) & 0x0f ) | 0x40 );
		$bytes[8] = chr( ( ord( $bytes[8] ) & 0x3f ) | 0x80 );
		$hex = bin2hex( $bytes );
		return substr( $hex, 0, 8 ) . '-' . substr( $hex, 8, 4 ) . '-' . substr( $hex, 12, 4 ) . '-' . substr( $hex, 16, 4 ) . '-' . substr( $hex, 20 );
	}

	private function default_creator( array $options = [] ): string {
		if ( isset( $options['default_creator'] ) ) {
			return sanitize_text_field( (string) $options['default_creator'] );
		}
		$settings = \ProjectPress\Includes\Settings\Settings::get_group( 'spdx', [] ) ?? [];
		return sanitize_text_field( (string) ( $settings['default_creator'] ?? 'Tool: ProjectPress SPDX-0.1.0' ) );
	}
}
