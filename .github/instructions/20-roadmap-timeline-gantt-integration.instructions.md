---
applyTo: "src/Admin/Manager/Projects/**,src/Includes/Project/**,src/Includes/Functions/Helpers/**,src/Includes/Core/**,src/Assets/**,webpack.config.js,package.json,composer.json,Test/**"
---

# ProjectPress: Complete Roadmap, Timeline and Gantt Integration

## Mission
Finish the existing ProjectPress Roadmap, Timeline and Gantt functionality using Bootstrap 5.3, DataTables, Chart.js and the current ProjectPress domain architecture. Implement the missing Gantt dependency arrows, advanced DataTables integration, reliable drag/resize persistence, asset registration, schema upgrade and automated tests. **Make actual code changes and test them. Do not stop after an audit or produce only a plan.**

This file supersedes earlier instructions for this feature, but all general `.github/instructions/*.instructions.md` remain authoritative. Follow repository rules on architecture, naming, database ownership, security, assets and tests. Do not invoke a cloud coding agent or create a Copilot-agent PR as part of this work; work in the current checkout.

## Current state: do not rebuild what already exists
The latest supplied ProjectPress files confirm:

- `src/Includes/Project/Work/Task.php` exposes `get_start_date()`, `get_due_date()`, `get_parent_task_id()` and `get_milestone_id()`.
- `TaskService.php` validates `start_date` and `due_date`, including their range, and uses the existing permission-checked update path.
- `TaskDependency.php`, `TaskDependencyRepository.php`, `TaskDependencyService.php` exist. The service handles same-project links, FS/SS/FF/SF types, duplicate prevention and cycle checks.
- `ProjectPlan.php` exposes `dependencies()`; `ProjectPlanService.php` loads dependency records.
- `src/Includes/Project/Planning/PlanningItemAdapter.php` returns `['items' => ..., 'dependencies' => ...]` with composite IDs such as `task:123` and `milestone:45`.
- `RoadMap.php` and `GanttChart.php` now exist as basic grouping/sorting transformations. They are **not** interactive UI renderers.
- `src/Admin/Manager/Projects/Planning.php` currently renders Kanban and simple roadmap/Gantt sections from `$this->projects->plan($project->get_id())`.
- A prototype `RoadmapHelper.php` and `admin.roadmap.js`/`.scss` have been supplied previously; these are starting points, not proven production integrations.

**Verify all these facts against the CURRENT checkout before editing.** The checkout may have moved on since the supplied snapshots. Do not overwrite newer work with earlier uploaded files. Do not duplicate classes, schemas, helpers or Ajax endpoints.

## Files to inspect first
1. All `.github/instructions/*.instructions.md`, especially database, storage, permissions, assets and validation rules.
2. `src/Includes/Core/Schema.php`, `src/Includes/Core/WP/Database.php`, `src/Includes/Core/Defaults.php`, `src/Plugin.php` and the existing schema-version/upgrade trigger.
3. `src/Includes/Project/Core/ProjectPlan.php`, `ProjectPlanService.php`, `ProjectPermissions.php`.
4. `src/Includes/Project/Work/Task.php`, `TaskRepository.php`, `TaskService.php`, `Milestone.php`, `MilestoneService.php`, `TaskDependency.php`, `TaskDependencyRepository.php`, `TaskDependencyService.php`.
5. `src/Includes/Project/Planning/PlanningItemAdapter.php`, `RoadMap.php`, `GanttChart.php`.
6. `src/Includes/Functions/Helpers/RoadmapHelper.php`, `DataTablesHelper.php`, `ChartJSHelper.php`, `AjaxHelper.php`, `KanbanHelper.php` and relevant security/sanitisation helpers.
7. `src/Admin/Manager/Projects/Planning.php`, `Tasks.php`, `Milestones.php`, `ProjectManager.php`, `ProjectWorkspaceHeader.php`, `WorkspaceContent.php`.
8. Actual `src/Assets` source/dist directories, asset registry, `webpack.config.js`, `package.json`, `composer.json`, `Test/` and existing JS/PHP tests.

## Phase 1: Verify and finish the core safely
- Check whether `tasks.start_date` and `task_dependencies` are registered in `Schema.php` and physically applied by the existing upgrade mechanism. If not, update **only** the authoritative `Schema.php` / `Database.php` / `Defaults.php` workflow and version/migration as required. Do not create a second installer or execute ad-hoc SQL from a controller.
- Preserve nullable start dates; never invent dates from `created_at`. Use task `start_date` and `due_date` as the canonical scheduled interval; milestones use `target_date` as a point.
- Check the dependency table's real columns and DBHelper table registration. Retain the general project `dependencies` table for its existing purpose; do not confuse it with task-to-task scheduling links.
- Review `TaskDependencyService` for cross-project validation, self-links, duplicates, cycle prevention, and concurrent inserts. Add missing validation/tests. Do not automatically reschedule successors unless a scheduling policy is explicitly approved.
- Preserve current ProjectPlan constructor compatibility and project access checks. Ensure dependency records are returned only for the authorised project.
- Treat all user-supplied identifiers as untrusted; resolve project and task membership server-side.

## Phase 2: Canonical planning data adapter
- Use `PlanningItemAdapter::from_plan($plan)` as the sole normalisation boundary for all three views. Keep SQL and repository access out of `RoadmapHelper`.
- Define and document one stable DTO: `id`, `entity_type`, `entity_id`, `project_id`, `parent_id`, `title`, `start`, `end`, `status`, `group`, `assignee`, `progress`, `colour`, `scheduled`, `editable`.
- Define dependency DTO: `from`, `to`, `type` (FS/SS/FF/SF), `lag_minutes`.
- Use ISO `Y-m-d` calendar dates in the browser, with an **inclusive** end date. Avoid local-time DST shifts in pixel/date calculations.
- Preserve unscheduled tasks in the item list and allow authorised users to assign dates using an accessible editor.
- Preserve parent/child task hierarchy. Detect missing parents and cyclic hierarchy defensively; never recurse indefinitely.
- Progress should come from an authoritative model if one exists. If it does not, label status-derived percentages as estimates; do not invent persisted progress.
- Do not silently drop requirements, features or user stories from a view that is intended to include them. Define their display/scheduling behaviour based on real fields; show unscheduled entries where appropriate.

## Phase 3: Full RoadmapHelper and UI integration
- Keep a single reusable `RoadmapHelper` and shared JS date/timeline engine, configured by `roadmap`, `timeline` or `gantt` view mode. Avoid three duplicate implementations.
- Roadmap: groupable work items, milestone diamonds, status/assignee filters, Today marker, date markers, Month/Quarter/Year zoom, drag and resize.
- Timeline: chronological item view using the same dates and editing pipeline.
- Gantt: nested task rows, expandable subtasks, duration bars, progress and task dependencies.
- Render with Bootstrap 5.3. Use Chart.js for auxiliary status/progress/workload charts, **not** as the interactive timeline surface.
- Use real ProjectPress data. No hard-coded example tasks in production.
- Wire the planning workspace to existing `p=planning` navigation and project ID routing. Do not invent unrelated route parameters or break Kanban.
- Register assets through the existing `Assets` registry, using actual `src/Assets` paths and build pipeline. Ensure required Bootstrap, DataTables and Chart.js dependencies are loaded once and in the correct order.
- Support multiple helper instances on a page, repeat initialisation safely and destroy old Chart.js/DataTables instances/listeners when re-rendering.

## Phase 4: Advanced DataTables, correctly synchronised
**Do not replace DataTables with a plain HTML table or disable all its features as a permanent shortcut.**

- Use the installed DataTables version and existing `DataTablesHelper` conventions.
- Maintain a single row-ID keyed view model that drives both the DataTables list and the right-hand timeline.
- On DataTables `draw`, `search`, `order`, page changes and relevant extension events, obtain the actual displayed row IDs and re-render timeline tracks in the same order.
- Keep the left/right row heights identical, including wrapping, responsive rows and expanded hierarchy. Use a shared row-height strategy and measure after draws/resizes.
- Support search, column sorting, status/assignee filters, column visibility and sensible grouping. Use existing DataTables extensions only when installed.
- Pagination must operate on the **same visible subset** in both panes; if hierarchy makes paging ambiguous, implement an explicit, tested parent/child policy and document it.
- Preserve task hierarchy in Gantt mode even when sorting/filtering; make parent inclusion and orphan handling deterministic.
- Avoid mutating the underlying task order when users merely sort the table.
- Verify 0 rows, one row, 100+ rows, expanded groups, horizontal scrolling, resize and zoom.

## Phase 5: Gantt dependency arrows and scheduling conflicts
- Draw dependency connectors for the existing `task_dependencies` records using a dedicated overlay (SVG paths over the timeline is appropriate). The overlay is a UI element, not a generated background image.
- Resolve connector endpoints from the actual DOM positions of visible task bars, accounting for scroll, zoom, row height, left-pane width and filtered/paged rows.
- Handle FS, SS, FF and SF endpoint selection correctly. Use different styling or tooltips for type and lag; do not treat `lag_minutes` as calendar days without an approved working-calendar rule.
- Hide connectors when either endpoint is not visible; redraw after search, sort, page, collapse, zoom, resize and successful edits.
- Provide accessible textual dependency information in the task details panel as an alternative to arrows.
- Identify scheduling violations without silently changing other tasks. Show a warning for inconsistent dates; preserve the original dates until the user explicitly edits them.
- Test chained dependencies, shared predecessors, missing/unscheduled tasks, multiple links, cycles rejected by the service, and filtered endpoints.

## Phase 6: Secure drag/resize persistence
- Drag shifts both start and due dates by the same number of whole calendar days; left/right resize changes only one boundary; milestone date edits change only `target_date`.
- Use Pointer Events with pointer capture and a keyboard-accessible date editor. Do not trigger save on a click without movement.
- Use one authenticated, nonce-checked Ajax/REST endpoint registered during normal plugin bootstrap, including requests that do not render the planning page.
- Parse composite IDs securely, look up the entity in its repository and verify project membership and `ProjectPermissions` before invoking `TaskService::update()` or `MilestoneService::update()`.
- Validate exact date formats, `start <= end`, hierarchy/dependency constraints and editable state. Use canonical server-returned values.
- Prevent concurrent saves for the same item, show pending state, roll back failed changes and refresh all affected views/charts on success.
- Reuse the existing activity/audit mechanisms if present. Never accept client-supplied capabilities or table names as authoritative.

## Phase 7: Tests and completion
- Add PHPUnit tests for DTO mapping, nullable dates, milestone dates, hierarchy, dependency validation, permission checks and update paths.
- Add JS tests or Playwright coverage for DataTables/timeline alignment, sort/search/paging, drag/resize, dependency arrows, zoom, collapse, keyboard editing and rollback.
- Verify schema migration on both clean install and existing database; no duplicate table registration or destructive migration.
- Run `composer lint`, `composer test`, `npm run build` and applicable browser tests using the repository's real scripts. Report any unavailable tool or failing test truthfully.
- Check WordPress admin for console errors, missing assets, XSS, nonce failures, cross-project leakage and existing Kanban regressions.
- Update relevant documentation with API, assets, setup, test instructions and known limitations.

## Working behaviour and delivery
1. Start with a concise inspection report: confirmed implementation, conflicts, missing pieces and files to modify.
2. Then **implement** in small verified stages. Do not stop after describing what could be done.
3. When an ambiguity materially affects data integrity (e.g. automatic successor rescheduling), ask a focused question rather than guessing. Default to **no automatic rescheduling**.
4. Follow existing helpers under `src/Includes/Functions/Helpers/` and established domain services. Do not duplicate existing logic.
5. While ProjectPress is under development, do not add backward-compatibility shims solely for hypothetical legacy versions; preserve existing live data and explicit interfaces.
6. If blocked in an error loop for about two minutes, stop and report the error, attempted steps and a distinct remedy.
7. At each stage report changed files, tests run, results and remaining blockers. Never claim a repository modification or successful test that did not occur.

## Definition of done
- Roadmap, Timeline and Gantt use the same canonical planning data and work in the existing project workspace.
- Gantt displays correct dependency arrows and conflict indicators from the real dependency records.
- DataTables sorting, searching, filtering, grouping and paging remain synchronised with timeline rows.
- Drag/resize and date editing persist securely and roll back on failure.
- Task hierarchy, milestones, unscheduled items and permission boundaries are preserved.
- Schema upgrades, asset builds and relevant automated tests pass, with no Kanban regression.
