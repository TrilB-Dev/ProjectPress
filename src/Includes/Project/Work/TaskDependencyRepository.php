<?php
namespace ProjectPress\Includes\Project\Work;
use ProjectPress\Includes\Functions\Helpers\DBHelper;
if (!defined('ABSPATH')) { exit; }
final class TaskDependencyRepository {
    public function for_project(int $project_id): array {
        return array_map(static fn($row) => (array) $row,
            DBHelper::get_all('task_dependencies', ['project_id' => absint($project_id)], '*', 'id ASC'));
    }
    public function find(int $id): ?TaskDependency {
        $row = DBHelper::get_by_id('task_dependencies', absint($id));
        return $row ? new TaskDependency((array) $row) : null;
    }
    public function create(array $data) { return DBHelper::insert('task_dependencies', $data); }
    public function delete(int $id): bool { return DBHelper::delete('task_dependencies', ['id' => absint($id)]); }
}
