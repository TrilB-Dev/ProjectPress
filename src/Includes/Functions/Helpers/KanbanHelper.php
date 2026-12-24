<?php
/**
 * Reusable Kanban layout helper.
 *
 * @package ProjectPress
 * @since 1.0.0
 */
//prettier-ignore
namespace ProjectPress\Includes\Functions\Helpers;

use ProjectPress\Assets\Assets;

if (!defined("ABSPATH")) {
	exit();
}

/**
 * Renders reusable Kanban boards from normalized item arrays.
 */
final class KanbanHelper {
	/**
	 * Render a Kanban board directly.
	 *
	 * @param array<int,array<string,mixed>|object> $items Board items.
	 * @param array<string,string> $statuses Status slug/label map.
	 * @param array<string,mixed> $options Rendering options.
	 * @return void
	 */
	public static function render(array $items, array $statuses = [], array $options = []): void {
		echo self::build($items, $statuses, $options);
	}

	/**
	 * Build a Kanban board as an HTML string.
	 *
	 * @param array<int,array<string,mixed>|object> $items Board items.
	 * @param array<string,string> $statuses Status slug/label map.
	 * @param array<string,mixed> $options Rendering options.
	 * @return string
	 */
	public static function build(array $items = [], array $statuses = [], array $options = []): string {
		$project_id = absint($options["project_id"] ?? 0);
		$can_edit = !empty($options["can_edit"]);
		$statuses = apply_filters(
			"projectpress_kanban_statuses",
			!empty($statuses) ? $statuses : [
				"todo" => __("To Do", "projectpress"),
				"in_progress" => __("In Progress", "projectpress"),
				"in_review" => __("In Review", "projectpress"),
				"done" => __("Done", "projectpress"),
			],
			$project_id,
		);
		if (!is_array($statuses) || empty($statuses)) {
			return "";
		}

		$grouped = array_fill_keys(array_keys($statuses), []);
		foreach ($items as $item) {
			$row = self::normalize_item($item);
			$status = sanitize_key((string) ($row["status"] ?? "todo"));
			if (!array_key_exists($status, $grouped)) {
				continue;
			}
			$row["id"] = absint($row["id"] ?? 0);
			if ($row["id"] < 1) {
				continue;
			}
			$grouped[$status][] = $row;
		}

		foreach ($grouped as &$group) {
			usort($group, static function (array $left, array $right): int {
				return ((int) ($left["position"] ?? 0)) <=> ((int) ($right["position"] ?? 0));
			});
		}
		unset($group);

		$id = sanitize_html_class((string) ($options["id"] ?? "pp-kanban-" . $project_id));
		if ("" === $id) {
			$id = "pp-kanban";
		}
		$heading = trim((string) ($options["heading"] ?? ""));
		$subtitle = trim((string) ($options["subtitle"] ?? ""));
		$create_url = (string) ($options["create_url"] ?? "");
		$update_url = (string) ($options["update_url"] ?? "");
		$nonce = (string) ($options["nonce"] ?? "");
		$action = sanitize_key((string) ($options["action"] ?? "projectpress_kanban_move"));

		ob_start();
		?>
		<section
			id="<?php echo esc_attr($id); ?>"
			class="pp-kanban"
			data-pp-kanban
			data-project-id="<?php echo esc_attr((string) $project_id); ?>"
			data-can-edit="<?php echo $can_edit ? "1" : "0"; ?>"
			data-update-url="<?php echo esc_url($update_url); ?>"
			data-nonce="<?php echo esc_attr($nonce); ?>"
			data-action="<?php echo esc_attr($action); ?>"
		>
			<?php if ("" !== $heading || "" !== $subtitle || ($can_edit && "" !== $create_url)): ?>
				<div class="d-flex align-items-center justify-content-between flex-wrap gap-2 mb-3">
					<?php if ("" !== $heading || "" !== $subtitle): ?>
						<div>
							<?php if ("" !== $heading): ?>
								<h2 class="h4 mb-1"><?php echo esc_html($heading); ?></h2>
							<?php endif; ?>
							<?php if ("" !== $subtitle): ?>
								<p class="text-secondary small mb-0"><?php echo esc_html($subtitle); ?></p>
							<?php endif; ?>
						</div>
					<?php endif; ?>
					<?php if ($can_edit && "" !== $create_url): ?>
						<a class="btn btn-primary" href="<?php echo esc_url($create_url); ?>">
							<?php esc_html_e("+ New Item", "projectpress"); ?>
						</a>
					<?php endif; ?>
				</div>
			<?php endif; ?>
			<div class="pp-kanban-scroller">
				<div class="pp-kanban-columns">
					<?php foreach ($statuses as $slug => $label): ?>
						<?php $slug = sanitize_key((string) $slug); ?>
						<section
							class="pp-kanban-column"
							data-status="<?php echo esc_attr($slug); ?>"
							aria-label="<?php echo esc_attr((string) $label); ?>"
						>
							<header class="pp-kanban-column-head">
								<h3><?php echo esc_html((string) $label); ?></h3>
								<span class="badge rounded-pill text-bg-light" data-count>
									<?php echo esc_html((string) count($grouped[$slug] ?? [])); ?>
								</span>
							</header>
							<div class="pp-kanban-dropzone" data-dropzone>
								<?php foreach ($grouped[$slug] ?? [] as $item): ?>
									<?php echo self::render_card($item, $statuses, $can_edit); ?>
								<?php endforeach; ?>
							</div>
						</section>
					<?php endforeach; ?>
				</div>
			</div>
			<p class="small mt-2 mb-0" data-kanban-message role="status" aria-live="polite"></p>
		</section>
		<?php
		return (string) ob_get_clean();
	}

	/**
	 * Normalize an item or domain object.
	 *
	 * @param array<string,mixed>|object $item Item.
	 * @return array<string,mixed>
	 */
	private static function normalize_item($item): array {
		if (is_object($item) && method_exists($item, "to_array")) {
			$row = (array) $item->to_array();
		} elseif (is_object($item)) {
			$row = get_object_vars($item);
		} else {
			$row = (array) $item;
		}

		if (isset($row["status_raw"])) {
			$row["status"] = sanitize_key((string) $row["status_raw"]);
		}
		if (!isset($row["title"])) {
			foreach (["task_title", "title", "name", "milestone_name"] as $key) {
				if (isset($row[$key]) && "" !== (string) $row[$key]) {
					$row["title"] = (string) $row[$key];
					break;
				}
			}
		}
		return $row;
	}

	/**
	 * Render one reusable Kanban card.
	 *
	 * @param array<string,mixed> $item Item.
	 * @param array<string,string> $statuses Status map.
	 * @param bool $can_edit Whether moves are enabled.
	 * @return string
	 */
	private static function render_card(array $item, array $statuses, bool $can_edit): string {
		$id = absint($item["id"] ?? 0);
		ob_start();
		?>
		<article
			class="pp-kanban-task card"
			data-task-id="<?php echo esc_attr((string) $id); ?>"
			draggable="<?php echo $can_edit ? "true" : "false"; ?>"
			tabindex="0"
		>
			<div class="card-body">
				<div class="d-flex align-items-start justify-content-between gap-2 mb-2">
					<span class="small text-secondary">#<?php echo esc_html((string) $id); ?></span>
					<?php if (!empty($item["priority"])): ?>
						<span class="pp-kanban-priority" data-priority="<?php echo esc_attr(sanitize_key((string) $item["priority"])); ?>">
							<?php echo esc_html((string) $item["priority"]); ?>
						</span>
					<?php endif; ?>
				</div>
				<h4 class="h6 mb-2">
					<?php if (!empty($item["url"])): ?>
						<a href="<?php echo esc_url((string) $item["url"]); ?>">
							<?php echo esc_html((string) ($item["title"] ?? "")); ?>
						</a>
					<?php else: ?>
						<?php echo esc_html((string) ($item["title"] ?? "")); ?>
					<?php endif; ?>
				</h4>
				<?php if (!empty($item["milestone"])): ?>
					<p class="small text-secondary mb-2"><?php echo esc_html((string) $item["milestone"]); ?></p>
				<?php elseif (!empty($item["meta"])): ?>
					<p class="small text-secondary mb-2"><?php echo esc_html((string) $item["meta"]); ?></p>
				<?php endif; ?>
				<div class="pp-kanban-task-foot">
					<span><?php echo esc_html((string) ($item["assignee"] ?? "")); ?></span>
					<time><?php echo esc_html((string) ($item["due_date"] ?? "")); ?></time>
				</div>
				<?php if ($can_edit): ?>
					<label class="pp-kanban-move-label">
						<?php esc_html_e("Move to", "projectpress"); ?>
						<select class="form-select form-select-sm" data-move-select aria-label="<?php esc_attr_e("Move item to status", "projectpress"); ?>">
							<option value=""><?php esc_html_e("Choose status", "projectpress"); ?></option>
							<?php foreach ($statuses as $key => $name): ?>
								<option value="<?php echo esc_attr((string) $key); ?>"><?php echo esc_html((string) $name); ?></option>
							<?php endforeach; ?>
						</select>
					</label>
				<?php endif; ?>
			</div>
		</article>
		<?php
		return (string) ob_get_clean();
	}

	/**
	 * Register Kanban assets.
	 *
	 * @param Assets $assets Assets registry.
	 * @param string $scope page|group|tab|p|o|g.
	 * @param string $key Registry key.
	 * @return void
	 */
	public static function register_assets(Assets $assets, string $scope = "page", string $key = "projectpress"): void {
		$bundle = [
			"styles" => [],
			"scripts" => [
				[
					"handle" => "projectpress-admin-kanban",
					"src" => PROJECTPRESS_ASSETS_URL . "/dist/js/admin.kanban.js",
					"deps" => ["projectpress-admin-ui", "projectpress-bootstrap"],
					"in_footer" => true,
					"version" => PROJECTPRESS_VERSION,
				],
			],
		];
		if ("tab" === $scope) {
			$assets->register_tab($key, $bundle);
		} elseif ("group" === $scope) {
			$assets->register_group($key, $bundle);
		} elseif ("p" === $scope) {
			$assets->register_project($key, $bundle);
		} elseif ("o" === $scope) {
			$assets->register_overview($key, $bundle);
		} elseif ("g" === $scope) {
			$assets->register_governance($key, $bundle);
		} else {
			$assets->register_page($key, $bundle);
		}
	}
}
