<?php
/**
 * Role registration for ProjectPress.
 *
 * @package ProjectPress\Includes\Core
 * @since 1.0.0
 */
namespace ProjectPress\Includes\Core;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class Roles {
	/** Project manager role identifier. */
	public const MANAGER_ROLE = 'projectpress_manager';

	/** Project contributor role identifier. */
	public const CONTRIBUTOR_ROLE = 'projectpress_contributor';

	/** Install the default ProjectPress roles. */
	public static function install(): void {
		if ( ! function_exists( 'add_role' ) || ! function_exists( 'get_role' ) ) {
			return;
		}

		self::manager_role();
		self::contributor_role();
	}

	/** Get the project manager role identifier. */
	public static function manager_role(): string {
		if ( ! get_role( self::MANAGER_ROLE ) ) {
			add_role(
				self::MANAGER_ROLE,
				__( 'Project Manager', 'projectpress' ),
				array(
					'read'                              => true,
					'projectpress_admin_view'           => true,
					'projectpress_dashboard_view'       => true,
					'projectpress_projects_view'        => true,
					'projectpress_projects_create'      => true,
					'projectpress_projects_edit'        => true,
					'projectpress_projects_edit_others' => true,
					'projectpress_projects_delete'      => true,
					'projectpress_projects_taxonomies'  => true,
					'projectpress_teams_view'           => true,
					'projectpress_teams_manage'         => true,
					'projectpress_fields_view'          => true,
					'projectpress_fields_manage'        => true,
				)
			);
		}

		return self::MANAGER_ROLE;
	}

	/** Get the project contributor role identifier. */
	public static function contributor_role(): string {
		if ( ! get_role( self::CONTRIBUTOR_ROLE ) ) {
			add_role(
				self::CONTRIBUTOR_ROLE,
				__( 'Project Contributor', 'projectpress' ),
				array(
					'read'                         => true,
					'projectpress_admin_view'      => true,
					'projectpress_dashboard_view'  => true,
					'projectpress_projects_view'   => true,
					'projectpress_projects_create' => true,
					'projectpress_projects_edit'   => true,
					'projectpress_teams_view'      => true,
				)
			);
		}

		return self::CONTRIBUTOR_ROLE;
	}
}
