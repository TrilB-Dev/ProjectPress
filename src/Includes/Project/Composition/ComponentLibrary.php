<?php
/**
 * Global component library record.
 *
 * @package ProjectPress\Includes\Project\Composition
 * @since 1.0.0
 */

namespace ProjectPress\Includes\Project\Composition;

use ProjectPress\Includes\Project\Core\ProjectRecord;

if (!defined("ABSPATH")) {
	exit();
}

final class ComponentLibrary extends ProjectRecord {
	public function get_name(): string {
		return sanitize_text_field((string) $this->get("name", ""));
	}

	public function get_slug(): string {
		return sanitize_key((string) $this->get("slug", ""));
	}

	public function get_status(): string {
		return sanitize_key((string) $this->get("status", "active"));
	}

	public function get_type(): string {
		return sanitize_key((string) $this->get("type", ""));
	}
}
