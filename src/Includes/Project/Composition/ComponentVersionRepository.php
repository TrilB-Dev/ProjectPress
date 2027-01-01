<?php
/**
 * Component version repository.
 *
 * @package ProjectPress\Includes\Project\Composition
 * @since 1.0.0
 */

namespace ProjectPress\Includes\Project\Composition;

use ProjectPress\Includes\Functions\Helpers\DBHelper;

if (!defined("ABSPATH")) {
	exit();
}

final class ComponentVersionRepository {
	public function all_for_component(int $component_id): array {
		return array_map(
			static fn(array $row): ComponentVersion => new ComponentVersion($row),
			DBHelper::get_all("component_versions", ["component_id" => absint($component_id)], "*", "release_date DESC,created_at DESC"),
		);
	}

	public function find(int $id): ?ComponentVersion {
		$row = DBHelper::get_by_id("component_versions", absint($id));
		return is_array($row) ? new ComponentVersion($row) : null;
	}

	public function find_by_component_and_version(int $component_id, string $version): ?ComponentVersion {
		$row = DBHelper::get_row("component_versions", [
			"component_id" => absint($component_id),
			"version" => sanitize_text_field($version),
		]);
		return is_array($row) ? new ComponentVersion($row) : null;
	}

	public function create(int $component_id, array $data): ?ComponentVersion {
		$now = current_time("mysql", true);
		$id = DBHelper::insert("component_versions", array_merge($data, [
			"component_id" => absint($component_id),
			"created_by" => get_current_user_id(),
			"created_at" => $now,
			"updated_at" => $now,
		]));
		return false === $id ? null : $this->find((int) $id);
	}

	public function update(ComponentVersion $version, array $data): bool {
		return DBHelper::update(
			"component_versions",
			array_merge($data, ["updated_at" => current_time("mysql", true)]),
			["id" => $version->get_id(), "component_id" => $version->get_component_id()],
		);
	}
}
