<?php
/**
 * Component dependency repository.
 *
 * @package ProjectPress\Includes\Project\Composition
 * @since 1.0.0
 */

namespace ProjectPress\Includes\Project\Composition;

use ProjectPress\Includes\Functions\Helpers\DBHelper;

if (!defined("ABSPATH")) {
	exit();
}

final class ComponentDependencyRepository {
	public function for_source(int $source_version_id): array {
		return array_map(
			static fn(array $row): ComponentDependency => new ComponentDependency($row),
			DBHelper::get_all(
				"component_dependencies",
				["source_version_id" => absint($source_version_id)],
				"*",
				"id ASC",
			),
		);
	}

	public function create(array $data): ?ComponentDependency {
		$id = DBHelper::insert("component_dependencies", array_merge($data, [
			"created_by" => get_current_user_id(),
			"created_at" => current_time("mysql", true),
		]));
		$row = false === $id ? null : DBHelper::get_by_id("component_dependencies", (int) $id);
		return is_array($row) ? new ComponentDependency($row) : null;
	}

	public function delete(int $id): bool {
		return DBHelper::delete("component_dependencies", ["id" => absint($id)]);
	}
}
