<?php
/**
 * Component version record.
 *
 * @package ProjectPress\Includes\Project\Composition
 * @since 1.0.0
 */

namespace ProjectPress\Includes\Project\Composition;

use ProjectPress\Includes\Project\Core\ProjectRecord;

if (!defined("ABSPATH")) {
	exit();
}

final class ComponentVersion extends ProjectRecord {
	public function get_component_id(): int {
		return absint($this->get("component_id", 0));
	}

	public function get_version(): string {
		return sanitize_text_field((string) $this->get("version", ""));
	}

	public function get_purl(): string {
		return sanitize_text_field((string) $this->get("purl", ""));
	}

	public function get_license_expression(): string {
		return sanitize_text_field((string) $this->get("licence_expression", ""));
	}
}
