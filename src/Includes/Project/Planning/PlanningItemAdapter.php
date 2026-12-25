<?php
namespace ProjectPress\Includes\Project\Planning;
use ProjectPress\Includes\Project\Core\ProjectPlan;
use ProjectPress\Includes\Project\Work\Task;
use ProjectPress\Includes\Project\Work\Milestone;
use ProjectPress\Includes\Project\Requirements\Requirement;
use ProjectPress\Includes\Project\Work\Feature;
use ProjectPress\Includes\Project\Work\UserStory;
if (!defined('ABSPATH')) { exit; }
/** Read-only projection of the canonical project plan for timeline UIs. */
final class PlanningItemAdapter {
    public static function from_plan(ProjectPlan $plan): array {
        $rows = []; $links = [];
        foreach ($plan->dependencies() as $dependency) {
            $d = is_object($dependency) && method_exists($dependency, 'to_array') ? $dependency->to_array() : (array) $dependency;
            $links[] = ['from' => 'task:' . absint($d['predecessor_task_id'] ?? 0),
                'to' => 'task:' . absint($d['successor_task_id'] ?? 0),
                'type' => (string) ($d['dependency_type'] ?? 'FS'), 'lag_minutes' => (int) ($d['lag_minutes'] ?? 0)];
        }
        foreach ($plan->work_items() as $task) {
            if (!$task instanceof Task) { continue; }
            $data = $task->to_array();
            $start = method_exists($task, 'get_start_date') ? $task->get_start_date() : ($data['start_date'] ?? null);
            $scheduled = (bool) self::date($start) && (bool) self::date($task->get_due_date());
            $rows[] = ['id' => 'task:' . $task->get_id(), 'entity_type' => 'task', 'entity_id' => $task->get_id(), 'type' => 'task', 'title' => $task->get_title(),
                'project_id' => $task->get_project_id(), 'parent_id' => $task->get_parent_task_id() ? 'task:' . $task->get_parent_task_id() : '',
                'start' => self::date($start), 'end' => self::date($task->get_due_date()),
                'status' => $task->get_status(), 'group' => $task->get_status(),
                'assignee' => (string) ($task->get_assignee_id() ?? ''), 'progress' => $task->get_status() === 'done' ? 100 : 0,
                'colour' => '#1461c2', 'scheduled' => $scheduled, 'editable' => true,
                'dependencies' => array_values(array_filter($links, static fn($link) => $link['to'] === 'task:' . $task->get_id()))];
        }
        foreach ($plan->milestones() as $milestone) {
            if (!$milestone instanceof Milestone) { continue; }
            $start = self::date($milestone->get_start_date());
            $end = self::date($milestone->get_target_date());
            $rows[] = ['id' => 'milestone:' . $milestone->get_id(), 'entity_type' => 'milestone', 'entity_id' => $milestone->get_id(), 'type' => 'milestone', 'title' => $milestone->get_title(),
                'project_id' => $milestone->get_project_id(), 'parent_id' => '', 'start' => $start ?: $end, 'end' => $end,
                'status' => $milestone->get_status(), 'group' => 'Milestones', 'progress' => 0,
                'colour' => '#f59e0b', 'scheduled' => (bool) ($start ?: $end), 'editable' => true, 'dependencies' => []];
        }
        foreach ($plan->requirements() as $requirement) {
            if (!$requirement instanceof Requirement) { continue; }
            $data = $requirement->to_array();
            $rows[] = ['id' => 'requirement:' . $requirement->get_id(), 'entity_type' => 'requirement', 'entity_id' => $requirement->get_id(),
                'type' => 'requirement', 'title' => $requirement->get_title(), 'project_id' => $requirement->get_project_id(),
                'parent_id' => '', 'start' => '', 'end' => '', 'status' => $requirement->get_status(), 'group' => 'Requirements',
                'assignee' => '', 'progress' => 0, 'colour' => '#6366f1', 'scheduled' => false, 'editable' => false,
                'dependencies' => []];
        }
        foreach ($plan->features() as $feature) {
            if (!$feature instanceof Feature) { continue; }
            $rows[] = ['id' => 'feature:' . $feature->get_id(), 'entity_type' => 'feature', 'entity_id' => $feature->get_id(),
                'type' => 'feature', 'title' => $feature->get_title(), 'project_id' => $feature->get_project_id(),
                'parent_id' => '', 'start' => '', 'end' => '', 'status' => $feature->get_status(), 'group' => 'Features',
                'assignee' => '', 'progress' => 0, 'colour' => '#6366f1', 'scheduled' => false, 'editable' => false,
                'dependencies' => []];
        }
        foreach ($plan->user_stories() as $story) {
            if (!$story instanceof UserStory) { continue; }
            $rows[] = ['id' => 'user-story:' . $story->get_id(), 'entity_type' => 'user_story', 'entity_id' => $story->get_id(),
                'type' => 'user-story', 'title' => $story->get_title(), 'project_id' => $story->get_project_id(),
                'parent_id' => '', 'start' => '', 'end' => '', 'status' => (string) $story->get('status', 'backlog'), 'group' => 'User Stories',
                'assignee' => '', 'progress' => 0, 'colour' => '#6366f1', 'scheduled' => false, 'editable' => false,
                'dependencies' => []];
        }
        return ['items' => $rows, 'dependencies' => $links];
    }
    private static function date($v): string { return $v ? substr((string) $v, 0, 10) : ''; }
}
