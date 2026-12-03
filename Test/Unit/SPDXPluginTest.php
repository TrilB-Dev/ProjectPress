<?php

declare( strict_types=1 );

namespace ProjectPress\Tests\Unit;

use PHPUnit\Framework\TestCase;
use ProjectPress\Includes\Core\WP\Database;
use ProjectPress\Includes\Plugins\SPDX\Includes\Includes;
use ProjectPress\Includes\Plugins\SPDX\Includes\SBOM\Generator;
use ProjectPress\Includes\Plugins\SPDX\SPDX;
use ProjectPress\Includes\Plugins\DatabaseProviderInterface;
use ProjectPress\Includes\Plugins\RestRouteProviderInterface;
use ProjectPress\Includes\Plugins\SettingsProviderInterface;
use ProjectPress\Includes\Project\Integration\ProjectWorkspaceProviderInterface;

final class SPDXPluginTest extends TestCase {
	public function testPluginIdentityAndProviderContracts(): void {
		$plugin = SPDX::get_instance();

		$this->assertSame( 'projectpress-spdx', $plugin->get_slug() );
		$this->assertSame( '0.1.0', $plugin->get_version() );
		$this->assertInstanceOf( SettingsProviderInterface::class, $plugin );
		$this->assertInstanceOf( DatabaseProviderInterface::class, $plugin );
		$this->assertInstanceOf( ProjectWorkspaceProviderInterface::class, $plugin );
	}

	public function testPluginTablesCanBeRegistered(): void {
		SPDX::get_instance()->register_tables();
		$tables = array_keys( Database::get_plugin_tables() );

		foreach ( [
			'spdx_documents',
			'spdx_element_mappings',
			'spdx_validation_runs',
			'spdx_validation_findings',
			'spdx_catalogue',
		] as $table ) {
			$this->assertContains( $table, $tables );
		}
	}

	public function testProjectWorkspaceRegistrationIsPresent(): void {
		$tabs = SPDX::get_instance()->get_project_workspace_tabs();
		$this->assertArrayHasKey( 'sbom', $tabs );
		$this->assertSame( 'SBOM', $tabs['sbom']['label'] );
		$this->assertIsCallable( $tabs['sbom']['render_callback'] );
	}

	public function testGeneratorProducesSpdx23DocumentShape(): void {
		$project = new class() {
			public function get_id(): int {
				return 42;
			}
			public function get_name(): string {
				return 'Example Project';
			}
			public function get_key(): string {
				return 'EXAMPLE-42';
			}
		};

		$document = ( new Generator() )->generate(
			$project,
			[
				'components' => [],
				'packages' => [],
				'assets' => [],
				'licences' => [],
				'attributions' => [],
				'provenance' => [],
				'relationships' => [],
			],
			[
				'namespace_base' => 'https://example.test/projectpress/spdx',
				'default_creator' => 'Tool: ProjectPress SPDX-0.1.0',
			]
		);
		$this->assertSame( 'SPDX-2.3', $document['spdxVersion'] );
		$this->assertSame( 'CC0-1.0', $document['dataLicense'] );
		$this->assertSame( 'SPDXRef-DOCUMENT', $document['SPDXID'] );
		$this->assertArrayHasKey( 'creationInfo', $document );
		$this->assertNotEmpty( $document['packages'] );
		$this->assertNotEmpty( $document['relationships'] );
	}

	public function testPermanentDeleteCleanlyIncludesSpdxTables(): void {
		$source = file_get_contents( dirname( __DIR__, 2 ) . '/src/Includes/Project/Core/ProjectRepository.php' );
		foreach ( [
			"'spdx_documents'",
			"'spdx_element_mappings'",
			"'spdx_validation_runs'",
			"'spdx_validation_findings'",
		] as $table ) {
			$this->assertStringContainsString( $table, (string) $source );
		}
	}

	public function testIncludesFeatureComposerIsAvailable(): void {
		$this->assertInstanceOf( Includes::class, Includes::get_instance() );
	}
}
