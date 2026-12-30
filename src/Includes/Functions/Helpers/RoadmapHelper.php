<?php
/** Split-panel planning helper, backed by DataTablesHelper. */
namespace ProjectPress\Includes\Functions\Helpers;
use ProjectPress\Assets\Assets;
if (!defined("ABSPATH")) {
    exit();
}
final class RoadmapHelper {
    private static array $actions = [];
    public static function render(string $id, array $items = [], array $options = []): string {
        $id = sanitize_html_class($id) ?: "projectpress-roadmap-" . wp_unique_id();
        $options = array_merge(
            [
                "title" => __("Roadmap", "projectpress"),
                "zoom" => "month",
                "group_by" => "none",
                "editable" => false,
                "show_chart" => true,
                "dependencies" => [],
                "markers" => [],
                "save_action" => "projectpress_roadmap_save",
                "nonce_action" => "projectpress_roadmap_save",
                "capability" => "edit_posts",
                "save_callback" => null,
                "ajax_url" => admin_url("admin-ajax.php"),
            ],
            $options,
        );
        if (is_callable($options["save_callback"])) {
            self::register_ajax((string) $options["save_action"], $options["save_callback"], $options);
        }
        $items = self::normalize_items($items);
        foreach ($items as &$item) {
            $status_term = get_term_by("slug", sanitize_key($item["status"]), "pp_status");
            if (!$status_term instanceof \WP_Term) {
                $status_term = self::resolve_status_term($item["status"]);
            }
            $item["status_name"] = $status_term instanceof \WP_Term ? $status_term->name : $item["status"];
            $item["status_colour"] = $status_term instanceof \WP_Term
                ? (sanitize_hex_color((string) get_term_meta($status_term->term_id, "_pp_colour", true)) ?: "#64748b")
                : "#64748b";
            $item["colour"] = $item["status_colour"];
        }
        unset($item);
        foreach ($items as &$item) {
            $status_term = get_term_by("slug", sanitize_key($item["status"]), "pp_status");
            if (!$status_term instanceof \WP_Term) {
                $status_term = self::resolve_status_term($item["status"]);
            }
            $status_name = $status_term instanceof \WP_Term ? $status_term->name : $item["status"];
            $status_colour = $status_term instanceof \WP_Term
                ? sanitize_hex_color((string) get_term_meta($status_term->term_id, "_pp_colour", true))
                : "";
            $item["status_name"] = $status_name;
            $item["status_colour"] = $status_colour ?: "#64748b";
            $item["status"] = sanitize_key($item["status"]);
        }
        unset($item);
        $by_parent = [];
        $known = array_fill_keys(array_column($items, "id"), true);
        foreach ($items as $item) {
            $parent = $item["parent_id"];
            if (!$parent || !isset($known[$parent]) || $parent === $item["id"]) {
                $parent = "";
            }
            $by_parent[$parent][] = $item;
        }
        $ordered = [];
        $visited = [];
        $visit = static function (array $item) use (&$visit, &$ordered, &$visited, $by_parent): void {
            if (isset($visited[$item["id"]])) {
                return;
            }
            $visited[$item["id"]] = true;
            $ordered[] = $item;
            foreach ($by_parent[$item["id"]] ?? [] as $child) {
                $visit($child);
            }
        };
        foreach ($by_parent[""] ?? [] as $item) {
            $visit($item);
        }
        foreach ($items as $item) {
            $visit($item);
        }
        $items = $ordered;
        $rows = [];
        foreach ($items as $i => $item) {
            $rows[] = array_merge($item, [
                "dt_id" => "pp-roadmap-" . $id . "-" . $i,
                "position" => $i,
                "status_slug" => sanitize_key($item["status"]),
                "status" => ClassificationBadgeHelper::render(
                    "pp_status",
                    sanitize_key($item["status"]),
                    $item["status_name"]
                ),
            ]);
        }
        $config = [
            "items" => $items,
            "groupBy" => in_array($options["group_by"], ["none", "group", "status", "assignee"], true)
                ? $options["group_by"]
                : "none",
            "dependencies" => array_values((array) $options["dependencies"]),
            "markers" => array_values((array) $options["markers"]),
            "zoom" => in_array($options["zoom"], ["month", "quarter", "year"], true) ? $options["zoom"] : "month",
            "editable" => (bool) $options["editable"] && is_callable($options["save_callback"]),
            "save" => [
                "url" => esc_url_raw($options["ajax_url"]),
                "action" => sanitize_key($options["save_action"]),
                "nonce" => wp_create_nonce($options["nonce_action"]),
            ],
        ];
        $columns = [
            ["field" => "title", "title" => __("Work item", "projectpress")],
            ["field" => "status", "title" => __("Status", "projectpress"), "escape" => false],
            ["field" => "start", "title" => __("Start", "projectpress")],
            ["field" => "end", "title" => __("Due", "projectpress")],
            ["field" => "group", "title" => __("Group", "projectpress"), "visible" => false],
            ["field" => "assignee", "title" => __("Assignee", "projectpress"), "visible" => false],
            [
                "field" => "position",
                "title" => __("Position", "projectpress"),
                "visible" => false,
                "searchable" => false,
            ],
        ];
        $table = DataTablesHelper::table($id . "-table", $columns, $rows, [
            "class" => "table table-sm table-hover roadmap-table w-100",
            "rowId" => "dt_id",
            "order" => [],
            "paging" => true,
            "pageLength" => 25,
            "searching" => true,
            "ordering" => false,
            "info" => true,
            "autoWidth" => false,
            "responsive" => false,
            "layout" => ["topStart" => null, "topEnd" => null, "bottomStart" => "info", "bottomEnd" => "paging"],
        ]);
        ob_start();
        ?>
        <section id="<?php echo esc_attr(
            $id,
        ); ?>" class="projectpress-roadmap card" data-projectpress-roadmap="true" data-roadmap-config="<?php echo esc_attr(wp_json_encode($config, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT)); ?>">
            <div class="card-header d-flex flex-wrap align-items-center gap-2">
                <strong class="me-auto"><?php echo esc_html($options["title"]); ?></strong>
                <input type="search" class="form-control form-control-sm roadmap-search" aria-label="<?php esc_attr_e(
                    "Search roadmap",
                    "projectpress",
                ); ?>" placeholder="<?php esc_attr_e("Search items", "projectpress"); ?>">
                <select class="form-select form-select-sm roadmap-status" aria-label="<?php esc_attr_e(
                    "Filter status",
                    "projectpress",
                ); ?>"><option value=""><?php esc_html_e("All statuses", "projectpress"); ?></option></select>
                <select class="form-select form-select-sm roadmap-group" aria-label="<?php esc_attr_e(
                    "Group roadmap",
                    "projectpress",
                ); ?>"><option value="none">Hierarchy</option><option value="group">Group</option><option value="status">Status</option><option value="assignee">Assignee</option></select>
                <select class="form-select form-select-sm roadmap-zoom" aria-label="<?php esc_attr_e(
                    "Zoom",
                    "projectpress",
                ); ?>"><option value="month">Month</option><option value="quarter">Quarter</option><option value="year">Year</option></select>
                <button type="button" class="btn btn-outline-secondary btn-sm roadmap-today"><?php esc_html_e(
                    "Today",
                    "projectpress",
                ); ?></button>
            </div>
            <div class="roadmap-workspace">
                <div class="roadmap-list-pane"><?php echo $table; ?></div>
                <div class="roadmap-divider" role="separator" tabindex="0" aria-orientation="vertical" aria-label="<?php esc_attr_e(
                    "Resize roadmap panels",
                    "projectpress",
                ); ?>"></div>
                <div class="roadmap-timeline-pane" tabindex="0" aria-label="<?php esc_attr_e(
                    "Scrollable timeline",
                    "projectpress",
                ); ?>">
                    <div class="roadmap-timeline-content"><div class="roadmap-timeline-header"></div><div class="roadmap-timeline-body"></div><svg class="roadmap-dependency-overlay" aria-hidden="true"></svg></div>
                </div>
            </div>
            <div class="card-footer"><span class="roadmap-feedback" role="status" aria-live="polite"></span></div>
            <?php if ($options["show_chart"]): ?>
                <div class="roadmap-chart-panel border-top p-3">
                    <h6><?php esc_html_e("Project status overview", "projectpress"); ?></h6>
                    <?php
                    $counts = [];
                    $status_labels = [];
                    $status_colours = [];
                    foreach ($items as $item) {
                        $status = $item["status"];
                        $counts[$status] = ($counts[$status] ?? 0) + 1;
                        $status_labels[$status] = $item["status_name"];
                        $status_colours[$status] = $item["status_colour"];
                    }
                    ksort($counts);
                    $chart_labels = [];
                    $chart_colours = [];
                    foreach ($counts as $status => $count) {
                        $chart_labels[] = $status_labels[$status];
                        $chart_colours[] = $status_colours[$status];
                    }
                    echo ChartJSHelper::canvas(
                        $id . "-status-chart",
                        [
                            "type" => "doughnut",
                            "data" => [
                                "labels" => $chart_labels,
                                "datasets" => [
                                    [
                                        "label" => __("Work items", "projectpress"),
                                        "data" => array_values($counts),
                                        "backgroundColor" => $chart_colours,
                                    ],
                                ],
                            ],
                            "options" => [
                                "responsive" => true,
                                "maintainAspectRatio" => false,
                                "plugins" => ["legend" => ["position" => "bottom"]],
                            ],
                        ],
                        ["height" => "190px", "class" => "roadmap-chart"],
                    );
                    ?>
                </div>
            <?php endif; ?>
            <div class="offcanvas offcanvas-end roadmap-editor" tabindex="-1"><div class="offcanvas-header"><h5 class="offcanvas-title"><?php esc_html_e(
                "Edit dates",
                "projectpress",
            ); ?></h5><button type="button" class="btn-close" data-bs-dismiss="offcanvas"></button></div><div class="offcanvas-body"><form class="roadmap-edit-form"><input type="hidden" name="id"><label class="form-label"><?php esc_html_e("Start", "projectpress"); ?></label><input class="form-control mb-3" type="date" name="start" required><label class="form-label"><?php esc_html_e("End", "projectpress"); ?></label><input class="form-control mb-3" type="date" name="end" required><button class="btn btn-primary" type="submit"><?php esc_html_e("Save", "projectpress"); ?></button></form></div></div>
        </section>
        <?php return (string) ob_get_clean();
    }
    public static function normalize_items(array $items): array {
        $out = [];
        $seen = [];
        foreach ($items as $item) {
            if (!is_array($item)) {
                continue;
            }
            $id = sanitize_text_field((string) ($item["id"] ?? ""));
            if (!$id || isset($seen[$id])) {
                continue;
            }
            $seen[$id] = true;
            $start = self::date((string) ($item["start"] ?? ""));
            $end = self::date((string) ($item["end"] ?? ""));
            $out[] = [
                "id" => $id,
                "title" => sanitize_text_field((string) ($item["title"] ?? $id)),
                "status" => sanitize_text_field((string) ($item["status"] ?? "Backlog")),
                "group" => sanitize_text_field((string) ($item["group"] ?? "Ungrouped")),
                "assignee" => sanitize_text_field((string) ($item["assignee"] ?? "")),
                "start" => $start,
                "end" => $end,
                "type" => ($item["type"] ?? "") === "milestone" ? "milestone" : "task",
                "progress" => max(0, min(100, (int) ($item["progress"] ?? 0))),
                "colour" => sanitize_hex_color((string) ($item["colour"] ?? "")) ?: "#6366f1",
                "editable" => array_key_exists("editable", $item) ? (bool) $item["editable"] : true,
                "parent_id" => sanitize_text_field((string) ($item["parent_id"] ?? "")),
            ];
        }
        return $out;
    }
    private static function resolve_status_term(string $value): ?\WP_Term {
        $value = sanitize_key($value);
        $term = get_term_by("slug", $value, "pp_status");
        if ($term instanceof \WP_Term) {
            return $term;
        }
        $term = get_term_by("slug", str_replace("_", "-", $value), "pp_status");
        if ($term instanceof \WP_Term) {
            return $term;
        }
        $terms = get_terms([
            "taxonomy" => "pp_status",
            "hide_empty" => false,
        ]);
        if (is_wp_error($terms) || !is_array($terms)) {
            return null;
        }
        $normalized = strtolower(preg_replace("/[^a-z0-9]+/", "", $value) ?: "");
        foreach ($terms as $term) {
            if (!($term instanceof \WP_Term)) {
                continue;
            }
            foreach ([$term->slug, $term->name] as $candidate) {
                $candidate_normalized = strtolower(preg_replace("/[^a-z0-9]+/", "", $candidate) ?: "");
                if ($normalized !== "" && $normalized === $candidate_normalized) {
                    return $term;
                }
            }
        }
        return null;
    }

    private static function date(string $date): string {
        $date = substr($date, 0, 10);
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
            return "";
        }
        $dt = \DateTimeImmutable::createFromFormat("!Y-m-d", $date, new \DateTimeZone("UTC"));
        return $dt && $dt->format("Y-m-d") === $date ? $date : "";
    }
    public static function register_ajax(string $action, callable $callback, array $options = []): void {
        $action = sanitize_key($action);
        if (!$action || isset(self::$actions[$action])) {
            return;
        }
        self::$actions[$action] = true;
        add_action("wp_ajax_" . $action, static function () use ($callback, $options): void {
            if (
                !check_ajax_referer((string) ($options["nonce_action"] ?? "projectpress_roadmap_save"), "nonce", false)
            ) {
                wp_send_json_error(["message" => __("Invalid nonce.", "projectpress")], 403);
            }
            $capability = (string) ($options["capability"] ?? "edit_posts");
            if ($capability && !current_user_can($capability)) {
                wp_send_json_error(["message" => __("Forbidden.", "projectpress")], 403);
            }
            $id = sanitize_text_field(wp_unslash((string) ($_POST["id"] ?? "")));
            $start = self::date(sanitize_text_field(wp_unslash((string) ($_POST["start"] ?? ""))));
            $end = self::date(sanitize_text_field(wp_unslash((string) ($_POST["end"] ?? ""))));
            if (!$id || !$start || !$end || $end < $start) {
                wp_send_json_error(["message" => __("Invalid date range.", "projectpress")], 400);
            }
            $result = call_user_func($callback, $id, $start, $end, $_POST);
            if (is_wp_error($result)) {
                wp_send_json_error(["message" => $result->get_error_message()], 400);
            }
            if ($result !== true) {
                wp_send_json_error(["message" => __("Save was not confirmed.", "projectpress")], 400);
            }
            wp_send_json_success(["id" => $id, "start" => $start, "end" => $end]);
        });
    }
    public static function register_assets(Assets $assets, string $scope = "page", string $key = "projectpress"): void {
        $bundle = self::asset_bundle();
        if ($scope === "tab") {
            $assets->register_tab($key, $bundle);
        } elseif ($scope === "group") {
            $assets->register_group($key, $bundle);
        } elseif ($scope === "p") {
            $assets->register_project($key, $bundle);
        } else {
            $assets->register_page($key, $bundle);
        }
    }
    public static function asset_bundle(): array {
        return [
            "styles" => [
                [
                    "handle" => "projectpress-admin-datatables",
                    "src" => PROJECTPRESS_ASSETS_URL . "/dist/css/admin.datatables.css",
                    "deps" => ["projectpress-admin-ui"],
                ],
                [
                    "handle" => "projectpress-admin-roadmap",
                    "src" => PROJECTPRESS_ASSETS_URL . "/dist/css/admin.roadmap.css",
                    "deps" => ["projectpress-admin-datatables"],
                ],
            ],
            "scripts" => [
                [
                    "handle" => "projectpress-admin-datatables",
                    "src" => PROJECTPRESS_ASSETS_URL . "/dist/js/admin.datatables.js",
                    "deps" => ["projectpress-admin-ui", "projectpress-bootstrap"],
                    "in_footer" => true,
                ],
                [
                    "handle" => "projectpress-admin-chart",
                    "src" => PROJECTPRESS_ASSETS_URL . "/dist/js/admin.chart.js",
                    "deps" => ["projectpress-admin-ui"],
                    "in_footer" => true,
                ],
                [
                    "handle" => "projectpress-admin-roadmap",
                    "src" => PROJECTPRESS_ASSETS_URL . "/dist/js/admin.roadmap.js",
                    "deps" => ["projectpress-admin-datatables", "projectpress-admin-chart", "projectpress-bootstrap"],
                    "in_footer" => true,
                ],
            ],
        ];
    }
}
