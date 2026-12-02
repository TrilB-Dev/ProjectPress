<?php
/**
 * Canonical ProjectPress core settings schema.
 *
 * @package ProjectPress
 * @subpackage Includes\Settings
 * @since 1.0.0
 */

namespace ProjectPress\Includes\Settings;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Define core settings groups and defaults.
 *
 * @since 1.0.0
 */
final class CoreSettings {
	/**
	 * Return canonical core settings defaults.
	 *
	 * @return array<string, array<string, mixed>>
	 * @since 1.0.0
	 */
	public static function defaults(): array {
		return array(
			Settings::GENERAL => array(
				'product_name'        => 'ProjectPress',
				'product_description' => __( 'Project management powered by ProjectPress.', 'projectpress' ),
				'items_per_page'      => 20,
				'root_name'           => 'ProjectPress',
				'root_description'    => '',
				'enable_frontend'     => false,
				'frontend_page_id'    => 0,
				'archive_title'       => __( 'Projects', 'projectpress' ),
				'archive_description' => '',
				'root_slug'           => 'projects',
				'category_slug'       => 'project-category',
				'tag_slug'            => 'project-tag',
				'type_slug'           => 'project-type',
				'permalink'           => '%project_root%/%project_slug%',
				'project_default_status'             => 'planning',
				'project_default_priority'           => 'normal',
				'project_default_visibility'         => 'private',
				'project_default_type_id'            => 0,
				'project_default_owner_policy'       => 'creator',
				'project_default_owner_id'           => 0,
				'project_default_team_id'            => 0,
				'project_key_generation_mode'        => 'automatic_with_manual_override',
				'project_key_prefix'                 => '',
				'project_slug_generation'            => 'from_name_with_manual_override',
				'frontend_landing_destination'       => 'projects',
				'backend_landing_destination'        => 'projects',
				'project_default_workspace_tab'      => 'overview',
				'frontend_projects_per_page'         => 20,
				'backend_projects_per_page'          => 20,
				'project_list_order_by'              => 'updated_at',
				'project_list_order'                 => 'DESC',
				'project_list_include_archived'      => false,
				'project_date_format'                => '',
				'project_time_format'                => '',
				'project_week_start'                 => 'inherit',
				'project_working_days'               => array( 1, 2, 3, 4, 5 ),
				'project_working_hours_per_day'      => 8,
				'project_allow_calendar_overrides'   => false,
				'frontend_allow_indexing'            => false,
				'frontend_include_in_sitemap'        => false,
				'frontend_enable_structured_metadata'=> false,
			),
			Settings::PROJECTS => array(
				'default_status'             => 'planning',
				'default_priority'           => 'normal',
				'default_visibility'         => 'private',
				'default_task_status'        => 'todo',
				'default_task_priority'      => 'normal',
				'default_milestone_status'   => 'planned',
				'default_requirement_status' => 'draft',
				'default_feature_status'     => 'planned',
				'default_story_status'       => 'backlog',
			),
			Settings::LAYOUT => array(
				'workspace_compact_header' => false,
				'workspace_show_activity'  => true,
				'dashboard_show_summary'   => true,
			),
			Settings::ACCESS => array(
				'create_projects'        => array( 'manage_options' ),
				'manage_project_content' => array( 'manage_options' ),
				'view_reports'           => array( 'manage_options' ),
				'manage_plugins'         => array( 'manage_options' ),
			),
			Settings::NOTIFICATIONS => array(
				'enabled'                  => true,
				'assignment_notifications' => true,
				'due_date_notifications'   => true,
				'milestone_notifications'  => true,
			),
			Settings::ACTIVITY => array(
				'enabled' => true,
			),
			Settings::TOOLS => array(
				'debug_logging'   => false,
				'console_logging' => false,
			),
		);
	}

	/**
	 * Register all core groups with the settings manager.
	 *
	 * @return void
	 * @since 1.0.0
	 */
	public static function register(): void {
		foreach ( self::defaults() as $group => $defaults ) {
			Settings::register_group( $group, $defaults );
		}
	}
}
