<?php
namespace ProjectPress\Includes\Project\Work;
use ProjectPress\Includes\Project\Core\ProjectRepository;
use ProjectPress\Includes\Project\Core\ProjectPermissions;
use WP_Error;
if (!defined('ABSPATH')) { exit; }
/** Same-project, acyclic task scheduling relationships. Does not auto-reschedule. */
final class TaskDependencyService {
    public function __construct(
        private TaskDependencyRepository $dependencies,
        private TaskRepository $tasks,
        private ProjectRepository $projects,
        private ProjectPermissions $permissions,
    ) {}
    public function create(int $project_id, int $predecessor_id, int $successor_id, string $type = 'FS', int $lag_minutes = 0) {
        $project = $this->projects->find($project_id);
        if (!$project || !$this->permissions->can_edit($project)) {
            return new WP_Error('pp_dependency_forbidden', __('Not authorised to edit dependencies.', 'projectpress'));
        }
        if (!$predecessor_id || !$successor_id || $predecessor_id === $successor_id || !in_array($type, ['FS', 'SS', 'FF', 'SF'], true)) {
            return new WP_Error('pp_dependency_invalid', __('Invalid dependency.', 'projectpress'));
        }
        $a = $this->tasks->find($predecessor_id); $b = $this->tasks->find($successor_id);
        if (!$a || !$b || $a->get_project_id() !== $project_id || $b->get_project_id() !== $project_id) {
            return new WP_Error('pp_dependency_project', __('Both tasks must belong to this project.', 'projectpress'));
        }
        $graph = [];
        foreach ($this->dependencies->for_project($project_id) as $edge) {
            $from = (int) $edge['predecessor_task_id']; $to = (int) $edge['successor_task_id'];
            if ($from === $predecessor_id && $to === $successor_id) {
                return new WP_Error('pp_dependency_duplicate', __('Dependency already exists.', 'projectpress'));
            }
            $graph[$from][] = $to;
        }
        $pending = [$successor_id]; $seen = [];
        while ($pending) {
            $current = array_pop($pending);
            if ($current === $predecessor_id) { return new WP_Error('pp_dependency_cycle', __('Circular dependency.', 'projectpress')); }
            if (isset($seen[$current])) { continue; }
            $seen[$current] = true;
            foreach ($graph[$current] ?? [] as $next) { $pending[] = $next; }
        }
        $id = $this->dependencies->create([
            'project_id' => $project_id, 'predecessor_task_id' => $predecessor_id,
            'successor_task_id' => $successor_id, 'dependency_type' => $type,
            'lag_minutes' => $lag_minutes, 'created_by' => get_current_user_id(),
            'created_at' => current_time('mysql', true),
        ]);
        return $id ? $this->dependencies->find((int) $id) : new WP_Error('pp_dependency_failed', __('Could not save dependency.', 'projectpress'));
    }
    public function delete(TaskDependency $dependency) {
        $project = $this->projects->find($dependency->get_project_id());
        if (!$project || !$this->permissions->can_edit($project)) {
            return new WP_Error('pp_dependency_forbidden', __('Not authorised.', 'projectpress'));
        }
        return $this->dependencies->delete($dependency->get_id()) ? true : new WP_Error('pp_dependency_failed', __('Could not delete dependency.', 'projectpress'));
    }
}
