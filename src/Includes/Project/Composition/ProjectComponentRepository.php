<?php
/**
 * Project component assignment repository.
 *
 * @package ProjectPress\Includes\Project\Composition
 * @since 1.0.0
 */

namespace ProjectPress\Includes\Project\Composition;

use ProjectPress\Includes\Functions\Helpers\DBHelper;

if (!defined("ABSPATH")) {
	exit();
}

final class ProjectComponentRepository {
	public function for_project(int $project_id): array {
		return array_map(
			static fn(array $row): ProjectComponentAssignment => new ProjectComponentAssignment($row),
			DBHelper::get_all(
				"project_component_assignments",
				["project_id" => absint($project_id)],
				"*",
				"created_at ASC",
			),
		);
	}

	public function find(int $id): ?ProjectComponentAssignment {
		$row = DBHelper::get_by_id("project_component_assignments", absint($id));
		return is_array($row) ? new ProjectComponentAssignment($row) : null;
	}

	public function create(int $project_id, array $data): ?ProjectComponentAssignment {
		$now = current_time("mysql", true);
		$id = DBHelper::insert("project_component_assignments", array_merge($data, [
			"project_id" => absint($project_id),
			"created_by" => get_current_user_id(),
			"created_at" => $now,
			"updated_at" => $now,
		]));
		return false === $id ? null : $this->find((int) $id);
	}

	public function update(ProjectComponentAssignment $assignment, array $data): bool {
		return DBHelper::update(
			"project_component_assignments",
			array_merge($data, ["updated_at" => current_time("mysql", true)]),
			["id" => $assignment->get_id(), "project_id" => $assignment->get_project_id()],
		);
	}

	public function delete(ProjectComponentAssignment $assignment): bool {
		return DBHelper::delete("project_component_assignments", [
			"id" => $assignment->get_id(),
			"project_id" => $assignment->get_project_id(),
		]);
	}
}
