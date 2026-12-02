<?php
/**
 * Project-level permission checks.
 *
 * @package ProjectPress\Includes\Project\Core
 * @since 1.0.0
 */

namespace ProjectPress\Includes\Project\Core;

use ProjectPress\Includes\Functions\Helpers\PermissionHelper;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Applies project permission rules and filters.
 *
 * @since 1.0.0
 */
final class ProjectPermissions {
	/**
	 * Check project view permission.
	 *
	 * @param Project $project Project entity.
	 * @param int|null $user_id User ID.
	 * @return bool
	 * @since 1.0.0
	 */
	public function can_view( Project $project, ?int $user_id = null ): bool {
		$user_id = $user_id ?? PermissionHelper::user_id();
		$allowed = 'public' === $project->get_visibility()
			|| ( $user_id > 0 && (
				$user_id === $project->get_owner_id()
				|| user_can( $user_id, 'projectpress_projects_edit_others' )
				|| user_can( $user_id, 'manage_options' )
				|| $this->has_team_access( $project, $user_id )
			) );
		return (bool) apply_filters( 'projectpress_user_can_view_project', $allowed, $user_id, $project );
	}

	/**
	 * Check project edit permission.
	 *
	 * @param Project $project Project entity.
	 * @param int|null $user_id User ID.
	 * @return bool
	 * @since 1.0.0
	 */
	public function can_edit( Project $project, ?int $user_id = null ): bool {
		$user_id = $user_id ?? PermissionHelper::user_id();
		$allowed = $user_id > 0
			&& ( $user_id === $project->get_owner_id()
				|| user_can( $user_id, 'projectpress_projects_edit_others' )
				|| user_can( $user_id, 'manage_options' )
				|| ( user_can( $user_id, 'projectpress_projects_edit' ) && $this->has_team_access( $project, $user_id, true ) ) );
		return (bool) apply_filters( 'projectpress_user_can_edit_project', $allowed, $user_id, $project );
	}

	/**
	 * Check project creation permission.
	 *
	 * @return bool
	 * @since 1.0.0
	 */
	public function can_create(): bool {
		return PermissionHelper::can_any( array( 'projectpress_projects_create', 'manage_options' ) );
	}

	/**
	 * Check project archive permission.
	 *
	 * @param Project $project Project entity.
	 * @param int|null $user_id User ID.
	 * @return bool
	 * @since 1.0.0
	 */
	public function can_archive( Project $project, ?int $user_id = null ): bool {
		return $this->can_edit( $project, $user_id );
	}

	/**
	 * Check project restore permission.
	 *
	 * @param Project $project Project entity.
	 * @param int|null $user_id User ID.
	 * @return bool
	 * @since 1.0.0
	 */
	public function can_restore( Project $project, ?int $user_id = null ): bool {
		return $this->can_edit( $project, $user_id );
	}

	/**
	 * Check project permanent deletion permission.
	 *
	 * @param Project $project Project entity.
	 * @return bool
	 * @since 1.0.0
	 */
	public function can_delete( Project $project ): bool {
		$user_id = PermissionHelper::user_id();
		return $user_id > 0 && (
			user_can( $user_id, 'manage_options' )
			|| ( user_can( $user_id, 'projectpress_projects_delete' )
				&& ( $user_id === $project->get_owner_id() || user_can( $user_id, 'projectpress_projects_edit_others' ) ) )
		);
	}

	/**
	 * Resolve active membership from authoritative team relationships.
	 *
	 * @param Project $project Project.
	 * @param int     $user_id WordPress user.
	 * @param bool    $edit Whether an editable team and member role are required.
	 * @return bool
	 */
	private function has_team_access( Project $project, int $user_id, bool $edit = false ): bool {
		$teams = new TeamRepository();
		foreach ( $teams->for_project( $project->get_id() ) as $assignment ) {
			if ( ! in_array( $assignment['team_role'], $edit ? array( 'owner', 'manager', 'contributor' ) : array( 'owner', 'manager', 'contributor', 'viewer' ), true ) ) {
				continue;
			}
			foreach ( $teams->members( (int) $assignment['team_id'] ) as $member ) {
				if ( $user_id === (int) $member['user_id'] && 'active' === $member['member_status']
					&& in_array( $member['member_role'], $edit ? array( 'manager', 'member' ) : array( 'manager', 'member', 'viewer' ), true ) ) {
					return true;
				}
			}
		}
		return false;
	}
}
