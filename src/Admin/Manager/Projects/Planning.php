<?php
/**
 * Project planning workspace section.
 *
 * @package ProjectPress
 * @subpackage Admin/Manager/Projects
 * @since 1.0.0
 */

namespace ProjectPress\Admin\Manager\Projects;

use ProjectPress\Includes\Project\Core\Project;
use ProjectPress\Includes\Project\Planning\GanttChart;
use ProjectPress\Includes\Project\Planning\RoadMap;
use ProjectPress\Includes\Project\ProjectManager as DomainProjectManager;
use ProjectPress\Includes\Functions\Helpers\KanbanHelper;
use ProjectPress\Includes\Functions\Helpers\RoadmapHelper;
use ProjectPress\Includes\Project\Planning\PlanningItemAdapter;
use ProjectPress\Includes\Project\Core\ProjectPermissions;
use ProjectPress\Includes\Project\Work\TaskRepository;
use ProjectPress\Includes\Project\Work\TaskService;
use ProjectPress\Includes\Project\Work\MilestoneRepository;
use ProjectPress\Includes\Project\Work\MilestoneService;

if (!defined("ABSPATH")) {
	exit();
}

/**
 * Renders roadmap, Gantt and Kanban planning views for a project.
 */
final class Planning {
	/**
	 * Domain project manager.
	 *
	 * @var DomainProjectManager
	 */
	private DomainProjectManager $projects;

	/**
	 * Creates the planning workspace section.
	 *
	 * @param DomainProjectManager|null $projects Optional domain project manager.
	 */
	public function __construct(?DomainProjectManager $projects = null) {
		$this->projects = $projects ?? DomainProjectManager::get_instance();
	}

	/**
	 * Renders the project planning workspace.
	 *
	 * @param Project $project Project being displayed.
	 * @return void
	 */
	public function render(Project $project): void {
		$plan = $this->projects->plan($project->get_id());

		if (!$plan) {
			?>
			<div class="alert alert-warning">
				<?php esc_html_e("The project plan is not available.", "projectpress"); ?>
			</div>
			<?php
			return;
		}

		$items = $plan->planning_items();
		$roadmap = RoadMap::group_by_status($items);
		$timeline = GanttChart::rows($items);
		$kanban_items = [];
		foreach ($items as $position => $item) {
			$row = is_object($item) && method_exists($item, "to_array")
				? (array) $item->to_array()
				: (array) $item;
			$row["id"] = absint($row["id"] ?? 0);
			if ($row["id"] < 1) {
				continue;
			}
			$row["title"] = $this->title($row);
			$row["status"] = sanitize_key((string) ($row["status"] ?? "todo"));
			$row["meta"] = $this->humanise((string) ($row["planning_type"] ?? "item"));
			$row["position"] = (int) $position;
			$kanban_items[] = $row;
		}

		$planning_data = PlanningItemAdapter::from_plan($plan);
		$roadmap_items = $planning_data["items"] ?? [];
		$dependencies = $planning_data["dependencies"] ?? [];
		$can_edit = (new ProjectPermissions())->can_edit($project);
		?>
		<div class="card card-body mb-4">
			<h2 class="h4">
				<?php esc_html_e("Workflow", "projectpress"); ?>
			</h2>
			<?php
			KanbanHelper::render(
				$kanban_items,
				[
					"todo" => __("To Do", "projectpress"),
					"in_progress" => __("In Progress", "projectpress"),
					"in_review" => __("In Review", "projectpress"),
					"done" => __("Done", "projectpress"),
				],
				[
					"project_id" => $project->get_id(),
					"can_edit" => false,
					"id" => "pp-kanban-project-" . absint($project->get_id()) . "-planning",
				],
			);
			?>
		</div>

		<div class="row g-4">
			<div class="col-12">
				<?php
				echo RoadmapHelper::render(
					"projectpress-roadmap-" . absint($project->get_id()),
					$roadmap_items,
					[
						"title" => __("Roadmap, Timeline & Gantt", "projectpress"),
						"editable" => $can_edit,
						"zoom" => "month",
						"group_by" => "none",
						"dependencies" => $dependencies,
						"save_action" => "projectpress_roadmap_save",
						"nonce_action" => "projectpress_roadmap_save",
						"capability" => "",
						"save_callback" => static function (string $id, string $start, string $end) use ($project): bool|\WP_Error {
							$parts = explode(":", $id, 2);
							if (count($parts) !== 2) {
								return new \WP_Error("projectpress_planning_invalid_id", __("Invalid planning item.", "projectpress"));
							}
							[$type, $entity_id] = $parts;
							$entity_id = absint($entity_id);
							$permissions = new ProjectPermissions();
							if (!$permissions->can_edit($project)) {
								return new \WP_Error("projectpress_planning_forbidden", __("Not authorised.", "projectpress"));
							}
							if ("task" === $type) {
								$repository = new TaskRepository();
								$task = $repository->find($entity_id);
								if (!$task || $task->get_project_id() !== $project->get_id()) {
									return new \WP_Error("projectpress_planning_task_not_found", __("Task not found.", "projectpress"));
								}
								$service = new TaskService($repository, \ProjectPress\Includes\Project\ProjectManager::get_instance()->repository(), $permissions);
								$result = $service->update($task, ["start_date" => $start, "due_date" => $end]);
								return is_wp_error($result) ? $result : true;
							}
							if ("milestone" === $type) {
								$repository = new MilestoneRepository();
								$milestone = $repository->find($entity_id);
								if (!$milestone || $milestone->get_project_id() !== $project->get_id()) {
									return new \WP_Error("projectpress_planning_milestone_not_found", __("Milestone not found.", "projectpress"));
								}
								$service = new MilestoneService($repository, \ProjectPress\Includes\Project\ProjectManager::get_instance()->repository(), $permissions);
								$result = $service->update($milestone, [
									"start_date" => $start,
									"target_date" => $end,
								]);
								return is_wp_error($result) ? $result : true;
							}
							return new \WP_Error("projectpress_planning_not_editable", __("This planning item is not editable.", "projectpress"));
						},
					],
				);
				?>
			</div>
		</div>
		<?php
	}

	/**
	 * Resolves a display title from a planning row.
	 *
	 * @param array<string, mixed> $item Planning row.
	 * @return string
	 */
	private function title(array $item): string {
		return (string) (
			$item["title"]
			?? $item["task_title"]
			?? $item["milestone_name"]
			?? __("Untitled item", "projectpress")
		);
	}

	/**
	 * Resolves a date from a planning row.
	 *
	 * @param array<string, mixed> $item Planning row.
	 * @return string
	 */
	private function date(array $item): string {
		return (string) (
			$item["target_date"]
			?? $item["due_date"]
			?? $item["target_end_date"]
			?? ""
		);
	}

	/**
	 * Converts a machine value into a readable label.
	 *
	 * @param string $value Machine value.
	 * @return string
	 */
	private function humanise(string $value): string {
		return ucwords(str_replace("_", " ", $value));
	}
}
