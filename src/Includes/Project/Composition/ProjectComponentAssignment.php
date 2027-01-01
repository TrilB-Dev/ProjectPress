<?php
/**
 * Project component assignment record.
 *
 * @package ProjectPress\Includes\Project\Composition
 * @since 1.0.0
 */

namespace ProjectPress\Includes\Project\Composition;

use ProjectPress\Includes\Project\Core\ProjectRecord;

if (!defined("ABSPATH")) {
	exit();
}

final class ProjectComponentAssignment extends ProjectRecord {
	public function get_project_id(): int {
		return absint($this->get("project_id", 0));
	}

	public function get_component_version_id(): int {
		return absint($this->get("component_version_id", 0));
	}

	public function is_direct(): bool {
		return 1 === (int) $this->get("is_direct", 0);
	}
}
