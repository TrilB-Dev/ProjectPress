<?php
/** ProjectPress workspace content-only view components. No shell, navigation or routing. */
namespace ProjectPress\Admin\Manager\Projects;
if (!defined("ABSPATH")) {
    exit();
}

/**
 * Presentation-only components. Pass arrays from existing repositories/controllers.
 * Never call these with unsanitised HTML; this renderer escapes all text.
 */
final class WorkspaceViews {
    private const PAGES = [
        "tasks" => ["Tasks", "Manage project work", "Add Task", ["List", "Board", "Timeline"]],
        "milestones" => ["Milestones", "Track deliverables and verification", "Add Milestone", ["List", "Timeline"]],
        "discussions" => ["Discussions", "Conversations and decisions", "New Discussion", ["Threads"]],
        "notes" => ["Notes", "Project documentation and knowledge", "Add Note", ["List", "Grid"]],
        "files" => ["Files", "Project assets and documents", "Upload Files", ["List", "Grid"]],
        "team" => ["Team", "Project members and responsibilities", "Add Member", ["List", "Cards"]],
        "issues" => ["Issues & Risks", "Identify and manage uncertainty", "Add Issue", ["Issues", "Risks"]],
        "settings" => [
            "Project Settings",
            "Configure this project",
            "",
            ["General", "Access", "Features", "Notifications", "Advanced"],
        ],
        "costs" => ["Costs & Budget", "Project financial performance", "Add Expense", ["Summary", "Expenses"]],
    ];
    private const COLUMNS = [
        "tasks" => [
            "title" => "Task",
            "milestone" => "Milestone",
            "assignee" => "Assignee",
            "priority" => "Priority",
            "due_date" => "Due Date",
            "progress" => "Progress",
            "status" => "Status",
        ],
        "milestones" => [
            "title" => "Milestone",
            "target_date" => "Target Date",
            "completion" => "Completion",
            "verification" => "Verification",
            "status" => "Status",
        ],
        "files" => [
            "title" => "Name",
            "type" => "Type",
            "size" => "Size",
            "modified" => "Modified",
        ],
        "team" => [
            "title" => "Member",
            "role" => "WordPress Role",
            "project_role" => "Project Role",
            "allocation" => "Allocation",
            "status" => "Status",
        ],
        "issues" => [
            "title" => "Issue",
            "severity" => "Severity",
            "status" => "Status",
            "owner" => "Owner",
            "reported" => "Reported",
            "target" => "Target",
        ],
        "risks" => [
            "title" => "Risk",
            "probability" => "Probability",
            "impact" => "Impact",
            "mitigation" => "Mitigation",
            "owner" => "Owner",
            "status" => "Status",
        ],
        "expenses" => [
            "title" => "Expense",
            "category" => "Category",
            "amount" => "Amount",
            "date" => "Date",
            "status" => "Status",
        ],
    ];

    /**
     * @param string $page One of the PAGES keys.
     * @param array $rows Repository-backed associative rows. Never sample data.
     * @param array $options 'view', 'action_url', 'filters', 'summary', 'can_edit'.
     */
    public static function render(string $page, array $rows = [], array $options = []): void {
        if (!isset(self::PAGES[$page])) {
            return;
        }
        [$title, $description, $action, $views] = self::PAGES[$page];
        $view = sanitize_key((string) ($options["view"] ?? $views[0]));
        $allowed = array_map("sanitize_key", $views);
        if (!in_array($view, $allowed, true)) {
            $view = $allowed[0];
        }
        $id = "ppw-" . sanitize_html_class($page);
        $can_edit = !empty($options["can_edit"]);
        $action_url = (string) ($options["action_url"] ?? "");
        ?>
        <section class="ppw-page" id="<?php echo esc_attr(
            $id,
        ); ?>" data-ppw-page="<?php echo esc_attr($page); ?>" data-ppw-default-view="<?php echo esc_attr($view); ?>">
            <div class="ppw-heading">
                <div><h2><?php echo esc_html($title); ?></h2><p><?php echo esc_html($description); ?></p></div>
                <?php if ($action && $can_edit && $action_url): ?><a class="btn btn-primary" href="<?php echo esc_url(
    $action_url,
); ?>"><i class="fa-solid fa-plus" aria-hidden="true"></i> <?php echo esc_html($action); ?></a><?php endif; ?>
            </div>
            <div class="ppw-toolbar">
                <div class="ppw-view-switch" role="group" aria-label="<?php esc_attr_e(
                    "Display view",
                    "projectpress",
                ); ?>">
                    <?php foreach ($views as $label):
                        $slug = sanitize_key($label); ?>
                        <button type="button" class="ppw-view-button <?php echo $slug === $view
                            ? "is-active"
                            : ""; ?>" data-ppw-switch="<?php echo esc_attr(
    $slug,
); ?>" aria-pressed="<?php echo $slug === $view ? "true" : "false"; ?>"><?php echo esc_html($label); ?></button>
                    <?php
                    endforeach; ?>
                </div>
                <?php if (
                    "settings" !== $page
                ): ?><label class="ppw-search"><span class="screen-reader-text"><?php esc_html_e(
    "Search records",
    "projectpress",
); ?></span><input class="form-control" type="search" data-ppw-search placeholder="<?php esc_attr_e(
    "Search…",
    "projectpress",
); ?>"></label><?php endif; ?>
            </div>
            <?php foreach ($allowed as $tab): ?>
                <div class="ppw-panel" data-ppw-panel="<?php echo esc_attr($tab); ?>" <?php echo $tab !== $view
    ? "hidden"
    : ""; ?>>
                    <?php self::render_panel($page, $tab, $rows, $options); ?>
                </div>
            <?php endforeach; ?>
        </section>
        <?php
    }

    private static function render_panel(string $page, string $view, array $rows, array $options): void {
        if ($page === "settings") {
            self::settings($view, $options);
            return;
        }
        if ($page === "costs" && $view === "summary") {
            self::costs($options);
            return;
        }
        if ($page === "tasks" && $view === "board") {
            self::board($rows);
            return;
        }
        if (($page === "tasks" || $page === "milestones") && $view === "timeline") {
            self::timeline($rows);
            return;
        }
        if (in_array($page, ["notes", "files", "team"], true) && ($view === "grid" || $view === "cards")) {
            self::cards($rows);
            return;
        }
        if ($page === "discussions") {
            self::threads($rows);
            return;
        }
        $kind = $page === "issues" && $view === "risks" ? "risks" : ($page === "costs" ? "expenses" : $page);
        self::table($kind, $rows);
    }

    private static function table(string $kind, array $rows): void {
        $columns = self::COLUMNS[$kind] ?? []; ?>
        <div class="ppw-table-wrap table-responsive">
            <table class="table table-hover align-middle ppw-table" data-ppw-table>
                <thead>
                    <tr>
                        <?php foreach ($columns as $label): ?>
                            <th scope="col">
                                <?php echo esc_html($label); ?>
                            </th>
                        <?php endforeach; ?>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($rows as $row):
                        if (!is_array($row)) {
                            continue;
                        } ?>
                    <tr data-ppw-record>
                        <?php foreach ($columns as $field => $label): ?>
                            <td data-label="<?php echo esc_attr($label); ?>">
                                <?php if ($field === "title" && !empty($row["url"])): ?>
                                    <a class="fw-semibold" href="<?php echo esc_url((string) $row["url"]); ?>">
                                        <?php echo esc_html((string) ($row[$field] ?? "")); ?>
                                    </a>
                                <?php elseif (
                                    in_array($field, ["status", "priority", "severity", "verification"], true)
                                ): ?>
                                    <span class="ppw-badge"><?php echo esc_html(
                                        (string) ($row[$field] ?? "—"),
                                    ); ?></span>
                                <?php else: ?>
                                    <?php echo esc_html((string) ($row[$field] ?? "—")); ?>
                                <?php endif; ?>
                            </td>
                        <?php endforeach; ?>
                    </tr>
                    <?php
                    endforeach; ?>
                </tbody>
            </table>
        <?php if (!$rows):
            self::empty_state();
        endif; ?></div>
        <?php
    }

    private static function board(array $rows): void {
        $statuses = ["To Do", "In Progress", "In Review", "Done"]; ?><div class="ppw-board">
            <?php foreach ($statuses as $status): ?><div class="ppw-board-column"><h3><?php echo esc_html(
    $status,
); ?></h3>
                <?php foreach ($rows as $row):
                    if (!is_array($row) || sanitize_key((string) ($row["status"] ?? "")) !== sanitize_key($status)) {
                        continue;
                    } ?>
                    <article class="ppw-task-card" data-ppw-record><strong><?php echo esc_html(
                        (string) ($row["title"] ?? ""),
                    ); ?></strong><small><?php echo esc_html(
    (string) ($row["milestone"] ?? ""),
); ?></small><div class="ppw-task-meta"><span><?php echo esc_html(
    (string) ($row["priority"] ?? ""),
); ?></span><span><?php echo esc_html((string) ($row["due_date"] ?? "")); ?></span></div></article>
                <?php
                endforeach; ?></div><?php endforeach; ?>
        </div><?php
    }

    private static function timeline(array $rows): void {
        ?><div class="ppw-timeline"><div class="ppw-timeline-header"><strong><?php esc_html_e(
    "Task / Milestone",
    "projectpress",
); ?></strong><span><?php esc_html_e("Start", "projectpress"); ?></span><span><?php esc_html_e("End", "projectpress"); ?></span></div>
        <?php foreach ($rows as $row):
            if (!is_array($row)) {
                continue;
            } ?><div class="ppw-timeline-row" data-ppw-record><strong><?php echo esc_html(
    (string) ($row["title"] ?? ""),
); ?></strong><time><?php echo esc_html((string) ($row["start_date"] ?? "—")); ?></time><time><?php echo esc_html(
    (string) ($row["due_date"] ?? ($row["target_date"] ?? "—")),
); ?></time><div class="ppw-timeline-track"><span class="ppw-timeline-bar" style="--ppw-progress:<?php echo esc_attr(
    (string) max(0, min(100, (float) ($row["progress"] ?? 0))),
); ?>%"></span></div></div><?php
        endforeach; ?>
        <?php if (!$rows):
            self::empty_state();
        endif; ?></div><?php
    }

    private static function cards(array $rows): void {
        ?><div class="ppw-cards"><?php
foreach ($rows as $row):
    if (!is_array($row)) {
        continue;
    } ?><article class="ppw-record-card" data-ppw-record>
            <div class="ppw-record-icon"><i class="fa-regular fa-file-lines" aria-hidden="true"></i></div><div><h3><?php if (
                !empty($row["url"])
            ): ?><a href="<?php echo esc_url((string) $row["url"]); ?>"><?php echo esc_html(
    (string) ($row["title"] ?? "Untitled"),
); ?></a><?php else:echo esc_html((string) ($row["title"] ?? "Untitled"));endif; ?></h3><p><?php echo esc_html(
    (string) ($row["description"] ?? ($row["detail"] ?? "")),
); ?></p><small><?php echo esc_html((string) ($row["modified"] ?? ($row["role"] ?? ""))); ?></small></div>
        </article><?php
endforeach;
if (!$rows):
    self::empty_state();
endif;?></div><?php
    }

    private static function threads(array $rows): void {
        ?><div class="ppw-threads"><?php
foreach ($rows as $row):
    if (!is_array($row)) {
        continue;
    } ?><article class="ppw-thread" data-ppw-record><i class="fa-regular fa-comments" aria-hidden="true"></i><div><h3><?php if (
    !empty($row["url"])
): ?><a href="<?php echo esc_url((string) $row["url"]); ?>"><?php echo esc_html(
    (string) ($row["title"] ?? ""),
); ?></a><?php else:echo esc_html((string) ($row["title"] ?? ""));endif; ?></h3><p><?php echo esc_html(
    (string) ($row["description"] ?? ""),
); ?></p></div><span><?php echo esc_html((string) ($row["replies"] ?? "0")); ?> replies</span><time><?php echo esc_html(
     (string) ($row["updated"] ?? ""),
 ); ?></time></article><?php
endforeach;
if (!$rows):
    self::empty_state();
endif;?></div><?php
    }

    private static function settings(string $view, array $options): void {
        $fields =
            $options["settings"][$view] ??
            []; ?><div class="ppw-settings-card"><h3><?php echo esc_html(ucfirst($view)); ?></h3><?php
foreach ($fields as $label => $value): ?><div class="ppw-setting-row"><strong><?php echo esc_html(
    (string) $label,
); ?></strong><span><?php echo esc_html((string) $value); ?></span></div><?php endforeach;
if (!$fields):
    self::empty_state();
endif;?></div><?php
    }

    private static function costs(array $options): void {
        $summary =
            $options["summary"] ??
            []; ?><div class="ppw-cost-grid"><?php foreach (["budget" => "Allocated Budget", "spent" => "Actual Expenditure", "remaining" => "Remaining Budget", "variance" => "Budget Variance"] as $key => $label): ?><div class="ppw-cost-card"><h3><?php echo esc_html($label); ?></h3><strong><?php echo isset($summary[$key]) ? esc_html((string) $summary[$key]) : "—"; ?></strong></div><?php endforeach; ?></div>
        <div class="ppw-chart-placeholder"><?php esc_html_e(
            "Budget and cost charts will appear when financial data is connected.",
            "projectpress",
        ); ?></div><?php
    }

    private static function empty_state(): void {
        ?><p class="ppw-empty"><?php esc_html_e("No records to display yet.", "projectpress"); ?></p><?php
    }
}
