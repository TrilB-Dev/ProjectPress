<?php
/**
 * Component library repository.
 *
 * @package ProjectPress\Includes\Project\Composition
 * @since 1.0.0
 */

namespace ProjectPress\Includes\Project\Composition;

use ProjectPress\Includes\Functions\Helpers\DBHelper;

if (!defined("ABSPATH")) {
	exit();
}

final class ComponentLibraryRepository {
	public function all(): array {
		return array_map(
			static fn(array $row): ComponentLibrary => new ComponentLibrary($row),
			DBHelper::get_all("component_library", [], "*", "name ASC"),
		);
	}

	public function find(int $id): ?ComponentLibrary {
		$row = DBHelper::get_by_id("component_library", absint($id));
		return is_array($row) ? new ComponentLibrary($row) : null;
	}

	public function find_by_slug(string $slug): ?ComponentLibrary {
		$row = DBHelper::get_row("component_library", ["slug" => sanitize_key($slug)]);
		return is_array($row) ? new ComponentLibrary($row) : null;
	}

	public function create(array $data): ?ComponentLibrary {
		$now = current_time("mysql", true);
		$id = DBHelper::insert("component_library", array_merge($data, [
			"created_by" => get_current_user_id(),
			"created_at" => $now,
			"updated_at" => $now,
		]));
		return false === $id ? null : $this->find((int) $id);
	}

	public function update(ComponentLibrary $component, array $data): bool {
		return DBHelper::update(
			"component_library",
			array_merge($data, ["updated_at" => current_time("mysql", true)]),
			["id" => $component->get_id()],
		);
	}

	public function archive(ComponentLibrary $component): bool {
		return $this->update($component, ["status" => "archived"]);
	}

	public function count_projects(int $component_id): int {
		global $wpdb;
		$assignment_table = DBHelper::table_name("project_component_assignments");
		$version_table = DBHelper::table_name("component_versions");
		return (int) $wpdb->get_var(
			$wpdb->prepare(
				"SELECT COUNT(DISTINCT a.project_id) FROM {$assignment_table} a INNER JOIN {$version_table} v ON v.id = a.component_version_id WHERE v.component_id = %d",
				$component_id,
			),
		);
	}
}
