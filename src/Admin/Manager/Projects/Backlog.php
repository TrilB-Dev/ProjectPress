<?php
/**
 * Project backlog workspace.
 *
 * @package ProjectPress
 * @subpackage Admin/Manager/Projects
 * @since 1.0.0
 */
//prettier-ignore
namespace ProjectPress\Admin\Manager\Projects;

use ProjectPress\Includes\Functions\Helpers\ClassificationBadgeHelper;
use ProjectPress\Includes\Functions\Helpers\DataTablesHelper;
use ProjectPress\Includes\Project\Core\Project;
use ProjectPress\Includes\Project\Core\ProjectClassificationRegistry;
use ProjectPress\Includes\Project\Requirements\RequirementRepository;
use ProjectPress\Includes\Project\Work\Backlog as DomainBacklog;
use ProjectPress\Includes\Project\Work\FeatureRepository;
use ProjectPress\Includes\Project\Work\TaskRepository;
use ProjectPress\Includes\Project\Work\UserStoryRepository;

if (!defined("ABSPATH")) {
	exit();
}

final class Backlog {
	public function render(Project $project): void {
		$project_id = $project->get_id();
		$groups = [
			"requirement" => [
				"label" => __("Requirements", "projectpress"),
				"items" => DomainBacklog::open((new RequirementRepository())->for_project($project_id)),
			],
			"feature" => [
				"label" => __("Features", "projectpress"),
				"items" => DomainBacklog::open((new FeatureRepository())->for_project($project_id)),
			],
			"user_story" => [
				"label" => __("User Stories", "projectpress"),
				"items" => DomainBacklog::open((new UserStoryRepository())->for_project($project_id)),
			],
			"task" => [
				"label" => __("Tasks", "projectpress"),
				"items" => DomainBacklog::open((new TaskRepository())->for_project($project_id)),
			],
		];

		$rows = [];
		foreach ($groups as $type => $group) {
			foreach ($group["items"] as $item) {
				$title = method_exists($item, "get_title")
					? $item->get_title()
					: (string) $item->get("title", "");
				$status = method_exists($item, "get_status")
					? $item->get_status()
					: (string) $item->get("status", "");
				$priority = method_exists($item, "get_priority")
					? $item->get_priority()
					: "";

				$rows[] = [
					"type" => esc_html($group["label"]),
					"title" => esc_html($title),
					"status" => "" !== $status
						? ClassificationBadgeHelper::render("pp_status", $status)
						: "",
					"priority" => "" !== $priority
						? ClassificationBadgeHelper::render("pp_priority", $priority)
						: "",
					"type_slug" => $type,
					"status_slug" => $status,
					"priority_slug" => $priority,
				];
			}
		}
		?>
		<section class="pp-backlog" data-pp-backlog>
			<header class="pp-backlog-heading d-flex justify-content-between align-items-center flex-wrap gap-3 mb-3">
				<div>
					<h2 class="h4 mb-1"><?php esc_html_e("Backlog", "projectpress"); ?></h2>
					<p class="text-secondary mb-0"><?php esc_html_e("Open project work grouped by canonical record type.", "projectpress"); ?></p>
				</div>
				<div class="btn-group" role="group" aria-label="<?php esc_attr_e("Backlog view", "projectpress"); ?>">
					<button type="button" class="btn btn-primary" data-backlog-view="list" aria-pressed="true"><?php esc_html_e("List", "projectpress"); ?></button>
					<button type="button" class="btn btn-outline-primary" data-backlog-view="board" aria-pressed="false"><?php esc_html_e("Board", "projectpress"); ?></button>
				</div>
			</header>

			<div class="pp-backlog-toolbar d-flex flex-wrap gap-2 mb-3">
				<label class="visually-hidden" for="pp-backlog-search"><?php esc_html_e("Search backlog", "projectpress"); ?></label>
				<input type="search" class="form-control form-control-sm" id="pp-backlog-search" data-backlog-search placeholder="<?php esc_attr_e("Search backlog...", "projectpress"); ?>">
				<select class="form-select form-select-sm" data-backlog-type aria-label="<?php esc_attr_e("Filter record type", "projectpress"); ?>">
					<option value=""><?php esc_html_e("All types", "projectpress"); ?></option>
					<?php foreach ($groups as $type => $group): ?>
						<option value="<?php echo esc_attr($type); ?>"><?php echo esc_html($group["label"]); ?></option>
					<?php endforeach; ?>
				</select>
				<select class="form-select form-select-sm" data-backlog-status aria-label="<?php esc_attr_e("Filter status", "projectpress"); ?>">
					<option value=""><?php esc_html_e("All statuses", "projectpress"); ?></option>
					<?php foreach (ProjectClassificationRegistry::choices("pp_status", "") as $status => $label): ?>
						<option value="<?php echo esc_attr($status); ?>"><?php echo esc_html($label); ?></option>
					<?php endforeach; ?>
				</select>
				<select class="form-select form-select-sm" data-backlog-priority aria-label="<?php esc_attr_e("Filter priority", "projectpress"); ?>">
					<option value=""><?php esc_html_e("All priorities", "projectpress"); ?></option>
					<?php foreach (ProjectClassificationRegistry::choices("pp_priority", "") as $priority => $label): ?>
						<option value="<?php echo esc_attr($priority); ?>"><?php echo esc_html($label); ?></option>
					<?php endforeach; ?>
				</select>
				<span class="ms-auto align-self-center small text-secondary" data-backlog-count><?php echo esc_html((string) count($rows)); ?></span>
			</div>

			<div data-backlog-list>
				<?php
				echo DataTablesHelper::table(
					"projectpress-project-backlog-table",
					[
						["field" => "type", "title" => __("Type", "projectpress"), "defaultContent" => ""],
						["field" => "title", "title" => __("Title", "projectpress"), "escape" => false, "defaultContent" => ""],
						["field" => "status", "title" => __("Status", "projectpress"), "escape" => false, "defaultContent" => ""],
						["field" => "priority", "title" => __("Priority", "projectpress"), "escape" => false, "defaultContent" => ""],
						["field" => "type_slug", "title" => __("Type Slug", "projectpress"), "visible" => false, "searchable" => false],
						["field" => "status_slug", "title" => __("Status Slug", "projectpress"), "visible" => false, "searchable" => false],
						["field" => "priority_slug", "title" => __("Priority Slug", "projectpress"), "visible" => false, "searchable" => false],
					],
					$rows,
					[
						"class" => "table table-hover align-middle mb-0",
						"pageLength" => 25,
						"responsive" => true,
						"order" => [[0, "asc"], [1, "asc"]],
					],
				);
				?>
			</div>

			<div class="pp-backlog-board" data-backlog-board hidden>
				<?php foreach ($groups as $type => $group): ?>
					<section class="pp-backlog-lane" data-backlog-lane="<?php echo esc_attr($type); ?>">
						<header>
							<h3><?php echo esc_html($group["label"]); ?></h3>
							<span class="badge text-bg-light"><?php echo esc_html((string) count($group["items"])); ?></span>
						</header>
						<div class="pp-backlog-lane-items">
							<?php foreach ($group["items"] as $item):
								$title = method_exists($item, "get_title")
									? $item->get_title()
									: (string) $item->get("title", "");
								$status = method_exists($item, "get_status")
									? $item->get_status()
									: (string) $item->get("status", "");
								$priority = method_exists($item, "get_priority")
									? $item->get_priority()
									: "";
							?>
								<article
									class="pp-backlog-card"
									data-backlog-item
									data-type="<?php echo esc_attr($type); ?>"
									data-status="<?php echo esc_attr($status); ?>"
									data-priority="<?php echo esc_attr($priority); ?>"
								>
									<strong><?php echo esc_html($title); ?></strong>
									<?php if ("" !== $status): ?>
										<div><?php echo ClassificationBadgeHelper::render("pp_status", $status); ?></div>
									<?php endif; ?>
									<?php if ("" !== $priority): ?>
										<div><?php echo ClassificationBadgeHelper::render("pp_priority", $priority); ?></div>
									<?php endif; ?>
								</article>
							<?php endforeach; ?>
							<?php if (empty($group["items"])): ?>
								<p class="text-secondary small mb-0 p-2"><?php esc_html_e("No open items.", "projectpress"); ?></p>
							<?php endif; ?>
						</div>
					</section>
				<?php endforeach; ?>
			</div>
		</section>
		<?php
	}
}
