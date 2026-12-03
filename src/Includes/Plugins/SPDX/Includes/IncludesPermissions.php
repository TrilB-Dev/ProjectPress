<?php
/**
 * SPDX project permission resolver.
 *
 * @package ProjectPress\Includes\Plugins\SPDX\Includes
 */

namespace ProjectPress\Includes\Plugins\SPDX\Includes;

use ProjectPress\Includes\Project\Core\ProjectPermissions;
use ProjectPress\Includes\Project\Core\ProjectRepository;
use WP_Error;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class IncludesPermissions {
	private ProjectRepository $projects;
	private ProjectPermissions $permissions;

	public function __construct( ProjectRepository $projects, ProjectPermissions $permissions ) {
		$this->projects = $projects;
		$this->permissions = $permissions;
	}

	public function can_view_project( string $project ): bool|WP_Error {
		$resolved = \ProjectPress\Includes\Project\ProjectManager::get_instance()->resolve( $project );
		if ( is_wp_error( $resolved ) ) {
			return new WP_Error( 'projectpress_spdx_project_not_found', __( 'Project not found.', 'projectpress' ), [ 'status' => 404 ] );
		}
		return $this->permissions->can_view( $resolved );
	}
}
