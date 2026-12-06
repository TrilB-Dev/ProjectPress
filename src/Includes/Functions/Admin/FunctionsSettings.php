<?php
/**
 * Global settings validation and browser save handling.
 *
 * @package ProjectPress
 * @subpackage Includes\Functions\Admin
 */
namespace ProjectPress\Includes\Functions\Admin;

use ProjectPress\Includes\Core\Defaults;
use ProjectPress\Includes\Core\Roles;
use ProjectPress\Includes\Functions\Helpers\PermissionHelper;
use ProjectPress\Includes\Functions\Helpers\SanitizationHelper;
use ProjectPress\Includes\Functions\Helpers\UrlHelper;
use ProjectPress\Includes\Project\Core\ProjectClassificationRepository;
use ProjectPress\Includes\Project\Requirements\RequirementService;
use ProjectPress\Includes\Project\Work\FeatureService;
use ProjectPress\Includes\Project\Work\MilestoneService;
use ProjectPress\Includes\Project\Work\TaskService;
use ProjectPress\Includes\Project\Work\UserStoryService;
use ProjectPress\Includes\Settings\Settings;
use WP_Error;

if ( ! defined( 'ABSPATH' ) ) { exit; }

final class FunctionsSettings {
	public function register_settings(): void {}

	/** @return array<string, array<string, string>> Select values shared by forms and validation. */
	public static function allowed_values( string $group ): array {
		if ( 'projects' === $group ) {
			return array(
				'default_status' => ProjectClassificationRepository::value_choices('pp_project_status'),
				'default_priority' => ProjectClassificationRepository::value_choices('pp_project_priority'),
				'default_visibility' => ProjectClassificationRepository::value_choices('pp_project_visibility'),
			);
		}
		if ( 'content' === $group ) {
			return array_fill_keys( array_keys( Defaults::default_settings()['content'] ), Defaults::content_publication_states() );
		}
		if ( 'work' !== $group ) { return array(); }
		$labels = array(
			'todo' => __( 'To Do', 'projectpress' ), 'in_progress' => __( 'In Progress', 'projectpress' ),
			'blocked' => __( 'Blocked', 'projectpress' ), 'done' => __( 'Done', 'projectpress' ),
			'planned' => __( 'Planned', 'projectpress' ), 'active' => __( 'Active', 'projectpress' ),
			'completed' => __( 'Completed', 'projectpress' ), 'cancelled' => __( 'Cancelled', 'projectpress' ),
			'draft' => __( 'Draft', 'projectpress' ), 'approved' => __( 'Approved', 'projectpress' ),
			'rejected' => __( 'Rejected', 'projectpress' ), 'backlog' => __( 'Backlog', 'projectpress' ),
			'ready' => __( 'Ready', 'projectpress' ),
		);
		$output = array( 'default_task_priority' => ProjectClassificationRepository::value_choices('pp_project_priority') );
		foreach ( array(
			'default_task_status' => TaskService::statuses(),
			'default_milestone_status' => MilestoneService::statuses(),
			'default_requirement_status' => RequirementService::statuses(),
			'default_feature_status' => FeatureService::statuses(),
			'default_story_status' => UserStoryService::statuses(),
		) as $key => $values ) {
			$output[ $key ] = array_intersect_key( $labels, array_flip( $values ) );
		}
		return $output;
	}

	/**
	 * Validate only editable global fields; unrendered preferences remain untouched.
	 *
	 * @param string $group Owning group.
	 * @param mixed  $input Submitted values.
	 * @return array|WP_Error Validated values or an explicit error.
	 */
	public function sanitize_group( string $group, $input ) {
		if ( ! is_array( $input ) ) {
			return new WP_Error( 'projectpress_settings_invalid', __( 'Settings must be submitted as an array.', 'projectpress' ) );
		}
		$fields = array(
			'general' => array( 'product_name', 'product_description', 'items_per_page' ),
			'projects' => array( 'default_status', 'default_priority', 'default_visibility' ),
			'work' => array_keys( Defaults::default_settings()['work'] ),
			'layout' => array( 'workspace_compact_header', 'workspace_show_activity', 'dashboard_show_summary' ),
			'notifications' => array( 'enabled' ),
			'activity' => array( 'enabled' ),
			'tools' => array( 'debug_logging', 'console_logging' ),
			'content' => array_keys( Defaults::default_settings()['content'] ),
			'reporting' => array( 'show_totals', 'show_status_breakdown' ),
			'api' => array( 'resources_enabled', 'writes_enabled' ),
		);
		if ( ! isset( $fields[ $group ] ) ) {
			return new WP_Error( 'projectpress_settings_group_invalid', __( 'This settings group cannot be saved.', 'projectpress' ) );
		}
		$output = array();
		$choices = self::allowed_values( $group );
		$defaults = Defaults::default_settings()[ $group ];
		foreach ( $fields[ $group ] as $key ) {
			$value = $input[ $key ] ?? null;
			if ( is_bool( $defaults[ $key ] ) ) {
				$value = array_key_exists( $key, $input ) ? $input[ $key ] : false;
				if ( ! in_array( $value, array( true, false, 1, 0, '1', '0' ), true ) ) {
					return $this->invalid_field( $key );
				}
				$output[ $key ] = in_array( $value, array( true, 1, '1' ), true );
			} elseif ( isset( $choices[ $key ] ) ) {
				if ( ! is_string( $value ) || ! array_key_exists( $value, $choices[ $key ] ) ) {
					return $this->invalid_field( $key );
				}
				$output[ $key ] = $value;
			} elseif ( 'items_per_page' === $key ) {
				if ( ( ! is_int( $value ) && ! is_string( $value ) ) || ! preg_match( '/^[0-9]+$/D', (string) $value ) || (int) $value < 1 || (int) $value > 100 ) {
					return $this->invalid_field( $key );
				}
				$output[ $key ] = (int) $value;
			} else {
				if ( ! is_string( $value ) ) { return $this->invalid_field( $key ); }
				$output[ $key ] = 'product_description' === $key ? SanitizationHelper::textarea( $value ) : SanitizationHelper::text( $value );
				if ( 'product_name' === $key && '' === $output[ $key ] ) { return $this->invalid_field( $key ); }
			}
		}
		return $output;
	}

	private function invalid_field( string $key ): WP_Error {
		return new WP_Error( 'projectpress_settings_value_invalid', sprintf( __( 'Invalid setting: %s. No settings were saved.', 'projectpress' ), $key ) );
	}

	public function general_save(): void { $this->save_group( 'general' ); }
	public function projects_save(): void { $this->save_group( 'projects' ); }
	public function work_save(): void { $this->save_group( 'work' ); }
	public function layout_save(): void { $this->save_group( 'layout' ); }
	public function notifications_save(): void { $this->save_group( 'notifications' ); }
	public function activity_save(): void { $this->save_group( 'activity' ); }
	public function tools_save(): void { $this->save_group( 'tools' ); }
	public function content_save(): void { $this->save_group( 'content' ); }
	public function reporting_save(): void { $this->save_group( 'reporting' ); }
	public function api_save(): void { $this->save_group( 'api' ); }

	public function save_settings(): void {
		$action = SanitizationHelper::key( wp_unslash( $_POST['action'] ?? '' ) );
		foreach ( array( 'general', 'projects', 'work', 'layout', 'access', 'notifications', 'activity', 'tools', 'content', 'reporting', 'api' ) as $group ) {
			if ( 'projectpress_save_' . $group . '_settings' === $action ) {
				$this->{$group . '_save'}();
				return;
			}
		}
		wp_die( esc_html__( 'Unknown ProjectPress settings action.', 'projectpress' ) );
	}

	private function save_group( string $group ): void {
		if ( ! PermissionHelper::can_any( array( 'manage_options', 'projectpress_settings_' . $group . '_edit' ) ) ) {
			wp_die( esc_html__( 'You are not allowed to change these ProjectPress settings.', 'projectpress' ) );
		}
		check_admin_referer( 'projectpress_save_' . $group . '_settings' );
		$input = wp_unslash( $_POST[ 'projectpress_' . $group ] ?? array() );
		$clean = $this->sanitize_group( $group, $input );
		if ( is_wp_error( $clean ) ) { $this->redirect_after_save( $group, false, $clean->get_error_message() ); }
		if ( 'work' === $group && ! Defaults::migrate_work_settings() ) {
			$this->redirect_after_save( $group, false, __( 'Work settings could not be migrated. No new settings were saved.', 'projectpress' ) );
		}
		$result = Settings::set_group( $group, array_merge( Settings::get_group( $group, array() ), $clean ) );
		$this->redirect_after_save( $group, $result, $result ? __( 'ProjectPress settings saved successfully.', 'projectpress' ) : __( 'Failed to save ProjectPress settings.', 'projectpress' ) );
	}

	public function access_save(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Only trusted administrators can change global role grants.', 'projectpress' ) );
		}
		check_admin_referer( 'projectpress_save_access_settings' );
		$result = Roles::save_settings_grants( wp_unslash( $_POST['projectpress_access'] ?? array() ) );
		$this->redirect_after_save( 'access', ! is_wp_error( $result ), is_wp_error( $result ) ? $result->get_error_message() : __( 'ProjectPress role grants saved.', 'projectpress' ) );
	}

	private function redirect_after_save( string $tab, bool $success, string $message ): void {
		wp_safe_redirect( UrlHelper::admin_page( 'projectpress', array( 'group' => 'settings', 'tab' => $tab, $success ? 'settings_saved' : 'settings_failed' => '1', 'settings_message' => rawurlencode( $message ) ) ) );
		exit;
	}
}
