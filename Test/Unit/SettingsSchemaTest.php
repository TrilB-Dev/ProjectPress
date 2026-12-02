<?php
/**
 * Tests for canonical core settings processing.
 *
 * @package ProjectPress
 * @subpackage Tests\Unit
 */

declare( strict_types=1 );

namespace {
	if ( ! function_exists( 'maybe_serialize' ) ) {
		function maybe_serialize( $value ) {
			return is_array( $value ) || is_object( $value ) ? serialize( $value ) : $value;
		}
	}
	if ( ! function_exists( 'maybe_unserialize' ) ) {
		function maybe_unserialize( $value ) {
			return is_string( $value ) && str_starts_with( $value, 'a:' ) ? unserialize( $value ) : $value;
		}
	}
}

namespace ProjectPress\Tests\Unit {
	use PHPUnit\Framework\TestCase;
	use ProjectPress\Includes\Core\Defaults;
	use ProjectPress\Includes\Functions\Admin\FunctionsSettings;
	use ProjectPress\Includes\Project\Core\ProjectQuery;
	use ProjectPress\Includes\Project\Core\ProjectValidator;
	use ProjectPress\Includes\Settings\Settings;
	use ProjectPress\Includes\Settings\SettingsManager;

	final class SettingsSchemaTest extends TestCase {
		/**
		 * Original database instance.
		 *
		 * @var mixed
		 */
		private $database;

		protected function setUp(): void {
			parent::setUp();
			$this->database = $GLOBALS['wpdb'] ?? null;
			$GLOBALS['wpdb'] = new class() {
				public string $prefix = 'wp_';
				public array $groups = array();
				public ?string $fail_group = null;

				public function prepare( string $query, string $group ): string {
					return $group;
				}

				public function get_var( string $group ) {
					return isset( $this->groups[ $group ] ) ? maybe_serialize( $this->groups[ $group ] ) : null;
				}

				public function replace( string $table, array $data, array $formats ): int|false {
					if ( $data['setting_group'] === $this->fail_group ) { return false; }
					$this->groups[ $data['setting_group'] ] = maybe_unserialize( $data['setting_value'] );
					return 1;
				}
			};
		}

		protected function tearDown(): void {
			$GLOBALS['wpdb'] = $this->database;
			parent::tearDown();
		}

		public function testDefaultProcessingPreservesConfiguredValuesOnRepeatedInstall(): void {
			$GLOBALS['wpdb']->groups['projectpress_general'] = array(
				'product_name' => 'Our Projects',
				'items_per_page' => 40,
				'root_slug' => 'custom-projects',
				'extension_value' => 'retain',
			);
			$GLOBALS['wpdb']->groups['projectpress_setup'] = array( 'first_install_complete' => true );
			$GLOBALS['wpdb']->groups['projectpress_example_extension'] = array( 'enabled' => false );

			Defaults::install_default_settings();
			Defaults::install_default_settings();

			$general = Settings::get_group( Settings::GENERAL );
			$this->assertSame( 'Our Projects', $general['product_name'] );
			$this->assertSame( 40, $general['items_per_page'] );
			$this->assertSame( 'custom-projects', $general['root_slug'] );
			$this->assertSame( 'retain', $general['extension_value'] );
			$this->assertArrayHasKey( 'product_description', $general );
			$this->assertTrue( Settings::get_group( 'setup' )['first_install_complete'] );
			$this->assertSame( array( 'enabled' => false ), $GLOBALS['wpdb']->groups['projectpress_example_extension'] );
		}

		public function testCoreKeyWritesResolveTheirGroupWithoutASeparateRegistrar(): void {
			$this->assertTrue( Settings::set( 'default_priority', 'high' ) );
			$this->assertSame( 'high', $GLOBALS['wpdb']->groups['projectpress_projects']['default_priority'] );
			$this->assertArrayNotHasKey( 'projectpress_general', $GLOBALS['wpdb']->groups );
		}

		public function testExtensionRegisteredKeysKeepTheirOwningGroup(): void {
			Settings::register_key( 'settings_test_extension_mode', 'settings_test_extension', 'safe' );
			$this->assertTrue( Settings::set( 'settings_test_extension_mode', 'custom' ) );
			$this->assertSame( 'custom', $GLOBALS['wpdb']->groups['projectpress_settings_test_extension']['settings_test_extension_mode'] );
			$this->assertSame( Defaults::default_settings(), SettingsManager::defaults() );
		}

		public function testWorkMigrationPreservesDestinationAndUnrelatedProjectValues(): void {
			$GLOBALS['wpdb']->groups['projectpress_projects'] = array(
				'default_task_status' => 'blocked', 'default_story_status' => 'ready',
				'default_visibility' => 'public', 'extension_value' => 'retain',
			);
			$GLOBALS['wpdb']->groups['projectpress_work'] = array( 'default_task_status' => 'done' );
			$this->assertTrue( Defaults::migrate_work_settings() );
			$this->assertTrue( Defaults::migrate_work_settings() );
			$this->assertSame( array( 'default_task_status' => 'done', 'default_story_status' => 'ready' ), $GLOBALS['wpdb']->groups['projectpress_work'] );
			$this->assertSame( array( 'default_visibility' => 'public', 'extension_value' => 'retain' ), $GLOBALS['wpdb']->groups['projectpress_projects'] );
		}

		public function testFailedWorkMigrationCanBeRetriedWithoutLosingLegacyValues(): void {
			$legacy = array( 'default_task_status' => 'blocked' );
			$GLOBALS['wpdb']->groups['projectpress_projects'] = $legacy;
			$GLOBALS['wpdb']->fail_group = 'projectpress_work';
			$this->assertFalse( Defaults::migrate_work_settings() );
			$this->assertSame( $legacy, $GLOBALS['wpdb']->groups['projectpress_projects'] );
			$this->assertArrayNotHasKey( 'projectpress_work', $GLOBALS['wpdb']->groups );
			$GLOBALS['wpdb']->fail_group = 'projectpress_projects';
			$this->assertFalse( Defaults::migrate_work_settings() );
			$this->assertSame( $legacy, $GLOBALS['wpdb']->groups['projectpress_projects'] );
			$GLOBALS['wpdb']->fail_group = null;
			$this->assertTrue( Defaults::migrate_work_settings() );
			$this->assertSame( $legacy, $GLOBALS['wpdb']->groups['projectpress_work'] );
			$this->assertSame( array(), $GLOBALS['wpdb']->groups['projectpress_projects'] );
		}

		public function testSettingsRejectInvalidEnumsShapesAndPagination(): void {
			$handler = new FunctionsSettings();
			$this->assertInstanceOf( \WP_Error::class, $handler->sanitize_group( 'projects', array(
				'default_status' => 'unknown', 'default_priority' => 'normal', 'default_visibility' => 'private',
			) ) );
			$this->assertInstanceOf( \WP_Error::class, $handler->sanitize_group( 'general', 'invalid' ) );
			foreach ( array( 0, 101, '1.5', array( 20 ) ) as $size ) {
				$this->assertInstanceOf( \WP_Error::class, $handler->sanitize_group( 'general', array(
					'product_name' => 'ProjectPress', 'product_description' => '', 'items_per_page' => $size,
				) ) );
			}
			foreach ( array( 1, 100 ) as $size ) {
				$clean = $handler->sanitize_group( 'general', array(
					'product_name' => 'ProjectPress', 'product_description' => '', 'items_per_page' => $size,
				) );
				$this->assertSame( $size, $clean['items_per_page'] );
			}
		}

		public function testUncheckedSwitchIsOffAndUnrenderedPreferencesAreNotReplaced(): void {
			$handler = new FunctionsSettings();
			$this->assertSame( array( 'enabled' => false ), $handler->sanitize_group( 'notifications', array( 'assignment_notifications' => '0' ) ) );
			$this->assertInstanceOf( \WP_Error::class, $handler->sanitize_group( 'notifications', array( 'enabled' => null ) ) );
			$this->assertInstanceOf( \WP_Error::class, $handler->sanitize_group( 'notifications', array( 'enabled' => array( '1' ) ) ) );
		}

		public function testGlobalDefaultsApplyOnlyWhenCreationValuesAreOmitted(): void {
			$GLOBALS['wpdb']->groups['projectpress_projects'] = array(
				'default_status' => 'active', 'default_priority' => 'high', 'default_visibility' => 'public',
			);
			$GLOBALS['wpdb']->groups['projectpress_general'] = array( 'items_per_page' => 37 );
			$validator = new ProjectValidator();
			$data = $validator->validate( array( 'name' => 'Configured project' ) );
			$this->assertSame( 'active', $data['status'] );
			$this->assertSame( 'high', $data['priority'] );
			$this->assertSame( 'public', $data['visibility'] );
			$this->assertSame( 37, ( new ProjectQuery() )->get( 'per_page' ) );
			$this->assertSame( 12, ( new ProjectQuery( array( 'per_page' => 12 ) ) )->get( 'per_page' ) );
			$this->assertArrayNotHasKey( 'status', $validator->validate( array( 'description' => 'Edited' ), true ) );
		}
	}
}
