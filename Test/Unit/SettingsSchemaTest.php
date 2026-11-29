<?php
/**
 * Tests for the ProjectPress core settings schema.
 *
 * @package ProjectPress
 * @subpackage Tests\Unit
 */

declare( strict_types=1 );

namespace {
	if ( ! defined( 'ABSPATH' ) ) {
		define( 'ABSPATH', __DIR__ );
	}
	if ( ! function_exists( '__' ) ) {
		function __( $text, $domain = null ): string {
			return (string) $text;
		}
	}
	if ( ! function_exists( 'sanitize_key' ) ) {
		function sanitize_key( $key ): string {
			return strtolower( preg_replace( '/[^a-z0-9_\-]/', '', (string) $key ) );
		}
	}
}

namespace ProjectPress\Tests\Unit {
	use PHPUnit\Framework\TestCase;
	use ProjectPress\Includes\Settings\CoreSettings;
	use ProjectPress\Includes\Settings\Settings;

	final class SettingsSchemaTest extends TestCase {
		public function testCoreSettingsExposeExpectedGroups(): void {
			$defaults = CoreSettings::defaults();
			$this->assertSame(
				array( Settings::GENERAL, Settings::PROJECTS, Settings::LAYOUT, Settings::ACCESS, Settings::NOTIFICATIONS, Settings::ACTIVITY, Settings::TOOLS ),
				array_keys( $defaults )
			);
		}

		public function testGeneralDefaultsUseProjectPressSettings(): void {
			$general = CoreSettings::defaults()[ Settings::GENERAL ];
			$this->assertSame( 'ProjectPress', $general['product_name'] );
			$this->assertSame( 20, $general['items_per_page'] );
			$this->assertArrayNotHasKey( 'root_slug', $general );
			$this->assertArrayNotHasKey( 'permalink', $general );
		}

		public function testAccessDefaultsUseProjectManagementKeys(): void {
			$access = CoreSettings::defaults()[ Settings::ACCESS ];
			$this->assertArrayHasKey( 'create_projects', $access );
			$this->assertArrayHasKey( 'manage_project_content', $access );
			$this->assertArrayHasKey( 'view_reports', $access );
			$this->assertArrayHasKey( 'manage_plugins', $access );
			$this->assertArrayNotHasKey( 'create_mods', $access );
			$this->assertArrayNotHasKey( 'write_pages', $access );
		}

		public function testLayoutDefaultsMatchRebuiltWorkspaceUi(): void {
			$layout = CoreSettings::defaults()[ Settings::LAYOUT ];
			$this->assertSame( false, $layout['workspace_compact_header'] );
			$this->assertSame( true, $layout['workspace_show_activity'] );
			$this->assertSame( true, $layout['dashboard_show_summary'] );
			$this->assertArrayNotHasKey( 'show_toc', $layout );
			$this->assertArrayNotHasKey( 'sidebar_position', $layout );
		}
	}
}
