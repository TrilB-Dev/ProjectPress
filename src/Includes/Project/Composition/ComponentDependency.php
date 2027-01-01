<?php
/**
 * Component dependency record.
 *
 * @package ProjectPress\Includes\Project\Composition
 * @since 1.0.0
 */

namespace ProjectPress\Includes\Project\Composition;

use ProjectPress\Includes\Project\Core\ProjectRecord;

if (!defined("ABSPATH")) {
	exit();
}

final class ComponentDependency extends ProjectRecord {
	public function get_source_version_id(): int {
		return absint($this->get("source_version_id", 0));
	}

	public function get_target_version_id(): ?int {
		$id = absint($this->get("target_version_id", 0));
		return $id ?: null;
	}
}
