---
applyTo: "src/Admin/Manager/Projects/**,src/Includes/Project/**,src/Includes/Functions/Helpers/**,src/Assets/**,assets/**"
---

# ProjectPress: Roadmap, Timeline and Gantt Integration

## Objective
Integrate the supplied `ProjectPress-RoadmapHelper.zip` into ProjectPress as a reusable planning presentation layer for **Roadmap**, **Timeline** and **Gantt** views. Preserve the existing ProjectPress architecture, database ownership, navigation, task hierarchy, milestone model, permission rules and asset pipeline. The GitHub Projects roadmap is a UX reference, not a requirement to integrate with GitHub.

This is an implementation instruction, not authorisation to redesign unrelated screens or invent a new persistence system.

## Repository-specific starting points
Inspect these files and their current callers **before editing**:

- `src/Admin/Manager/Projects/Planning.php`: existing planning screen. It currently gets `$plan = $this->projects->plan($project->get_id())`, then `$plan->planning_items()`, and renders Kanban, a status-grouped roadmap and a simple Gantt list.
- `src/Includes/Project/Planning/RoadMap.php` and `GanttChart.php`: existing domain planning transformations. Keep their responsibilities separate from the new UI helper.
- `src/Admin/Manager/Projects/Tasks.php` and `Milestones.php`: existing task/milestone UX and data access patterns.
- `src/Admin/Manager/Projects/Project.php`, `ProjectManager.php`, `WorkspaceContent.php`, `ProjectWorkspaceHeader.php`: workspace routing and page registration.
- `src/Includes/Functions/Helpers/KanbanHelper.php`, `DataTablesHelper.php`, `ChartJSHelper.php`, `AjaxHelper.php`, `PermissionHelper.php`, `SanitizationHelper.php`: existing helper conventions.
- `src/Includes/Core/WP/Database.php`, `src/Includes/Core/Schema.php`, `src/Includes/Core/Defaults.php`: authoritative database architecture.
- Asset registry, build scripts, Composer autoloading, existing tests, and `.github/instructions/*.instructions.md`.

**Priority:** Follow existing repository instructions when they conflict with the package prototype. Report conflicts rather than silently overriding them.

## Source package
The supplied archive contains:

1. `src/Includes/Functions/Helpers/RoadmapHelper.php`
2. `assets/src/js/admin.roadmap.js`
3. `assets/src/scss/admin.roadmap.scss`
4. `examples/ProjectRoadmapExample.php`
5. `README.md`

Treat the archive as a **prototype**, not production-ready code. Compare its paths with the actual repository asset tree. Do not copy its example fake task data or placeholder save callback into production. Do not assume its `asset_bundle()` dependencies or Ajax lifecycle are correct for this repository.

## Architectural contract

### One canonical planning data source
- Reuse the existing project plan, tasks, child tasks, milestones, statuses, assignments and dates. Never create separate copies of task dates for each view.
- Build a dedicated adapter/service that transforms existing domain objects into a stable, view-independent item DTO. Keep SQL and repository access out of `RoadmapHelper`.
- Suggested DTO: `id`, `entity_type`, `project_id`, `parent_id`, `title`, `start`, `end`, `status`, `group`, `assignee`, `progress`, `colour`, `dependencies`, `editable`.
- Preserve IDs across entity types. Use stable composite keys (`task:123`, `milestone:45`) if IDs can overlap, and resolve them securely server-side.
- Use ISO `Y-m-d` calendar dates. Define inclusive/exclusive end-date semantics consistently in PHP, JS, REST/Ajax and database mappings.
- Do not invent start dates when an item only has a due date. Render unscheduled items in a separate list or show a clear scheduling action. Milestones with one date render as diamonds.
- Respect child-task hierarchy and project boundaries. Parent roll-ups and milestone completion must follow existing business rules; never mutate children automatically without an approved rule.

### Distinct views, shared engine
- **Roadmap:** high-level grouped work, milestones, status, progress, zoom and date markers.
- **Timeline:** chronological work-item scheduling, optionally filtered to a team, phase or assignee.
- **Gantt:** task hierarchy, parent/child expansion, duration bars, progress and dependency indicators; include dependency arrows only when an authoritative dependency model exists.
- All three use the same data adapter and date/pointer interaction utilities, with view-specific configuration and presentation. Avoid three independent persistence implementations.
- Keep the existing Kanban functionality and do not overwrite it.

### Presentation libraries
- Bootstrap 5.3: responsive layout, controls, offcanvas, dropdowns and accessible feedback.
- DataTables: left-side item table and data operations. Synchronise its **display order and visibility** with timeline rows; do not allow DataTables paging, sorting, RowGroup or Responsive expansion to silently misalign the timeline. Either implement a reliable shared row model or deliberately disable conflicting extensions with an explanation.
- Chart.js: auxiliary status/progress/workload charts only, not the editable timeline surface.
- Custom DOM/CSS timeline: bars, handles, markers, header and drag interactions. Use Pointer Events and pointer capture for mouse, pen and touch; support keyboard date adjustments or an accessible date editor.
- Reuse existing asset loading and compiled bundles. Do not introduce duplicate Bootstrap, DataTables or Chart.js instances.

## Integration sequence

### Phase 1: Audit and map
1. Read existing `.github/instructions` in numeric order, including database, permissions, assets and validation rules.
2. Trace project workspace navigation and the existing `Planning::render()` call chain.
3. Trace `$plan->planning_items()` and the real task/milestone fields, repository writes and permissions.
4. Document the mapping from actual database/domain fields to the shared DTO; identify missing start dates, end dates, dependencies and hierarchy support.
5. Inspect actual asset paths and bundler before placing files. Confirm namespace and autoload conventions.
6. Produce a short audit with **confirmed**, **missing** and **requires decision** sections. Do not guess absent fields.

### Phase 2: Harden and register helper
1. Add `RoadmapHelper.php` under the existing helpers namespace and match local coding conventions.
2. Move prototype JS/SCSS to the repository's real source asset locations and compile using existing scripts.
3. Ensure multiple roadmap instances can coexist without ID, chart or event conflicts.
4. Register assets at the appropriate project workspace route, only when required.
5. Make empty data, invalid dates, no permissions and failed asset loading safe and readable.
6. Resolve prototype issues before enabling editing: server-side Ajax registration on every relevant request, request-level authorisation, double-submit/race prevention, DataTables row alignment, offcanvas behaviour, date clamping, very large date ranges and JS teardown/reinitialisation.

### Phase 3: Read-only ProjectPress integration
1. Implement the domain-to-DTO adapter using the existing planning service and repository methods.
2. Replace the static Roadmap and Gantt lists in `src/Admin/Manager/Projects/Planning.php` with read-only interactive views. Preserve Kanban and existing page navigation.
3. Offer Roadmap / Timeline / Gantt view selection using the current project workspace routing convention. Confirm exact route keys in the repository; do not invent new URL parameters.
4. Implement grouping, filtering, expand/collapse, Today, Month/Quarter/Year zoom, milestones and progress.
5. Verify each view displays exactly the items the user may see and does not leak cross-project records.

### Phase 4: Editing and persistence
1. Locate and reuse the existing task/milestone update service. Do not write directly from a view helper.
2. Register a single authenticated endpoint through the established Ajax or REST architecture. Avoid registering the endpoint only while rendering a page.
3. Validate nonce, project membership, entity type, item ownership, user capability and per-item edit rights **server-side**. Never accept client-supplied table names, SQL filters, capabilities or project IDs as authoritative.
4. Validate start <= end, valid calendar dates, immutable/completed states, parent/child constraints and any dependency rules.
5. Dragging shifts dates by the same number of days; resizing adjusts only the chosen boundary. Snap to calendar days and preserve inclusive duration.
6. Persist atomically through existing domain/repository APIs, return canonical saved values, then refresh all relevant views and charts.
7. Optimistically preview changes; on failure revert and show the server error. Prevent duplicate concurrent saves for the same item.
8. Record existing audit/activity events if the domain already supports them.

### Phase 5: Gantt-specific enhancement
1. Show nested tasks and subtasks with indentation and expansion; retain stable ordering.
2. Show task durations, percentage complete, milestone diamonds and parent roll-ups.
3. Show dependency links and conflict warnings only after confirming a real dependency model.
4. Do not auto-reschedule dependent tasks without an explicitly approved scheduling policy.
5. Keep scrolling, row heights, filtering and horizontal headers aligned at all zoom levels.

### Phase 6: Verification
- PHP lint and repository PHP coding standards.
- JS lint/build and SCSS compilation through existing scripts.
- WordPress admin load with no missing scripts, duplicate libraries or PHP warnings.
- Empty, single-item, long-duration, missing-date, milestone, parent/child and cross-year cases.
- Drag and left/right resize by mouse, touch and keyboard/date form.
- Search/filter/group/zoom without row desynchronisation.
- Saving and rollback; malformed dates; unauthorised and cross-project edits; nonce failures; concurrent edits.
- Verify database remains unchanged in read-only mode.
- Confirm no unrelated pages or existing Kanban features regress.

## Definition of done
- Roadmap, Timeline and Gantt are accessible through the existing project workspace and show live ProjectPress data.
- Shared date model and persistence; no duplicate planning tables or hard-coded demo data.
- Drag/resize works for authorised editable items; invalid changes are rejected and reverted.
- Tasks, child tasks and milestones display consistently across views.
- Bootstrap 5.3, DataTables and Chart.js are loaded through existing asset infrastructure.
- Tests and build pass, with integration notes and known limitations documented.

## Copilot working rules
- Work in small, verifiable increments and report exactly which files changed.
- Inspect before modifying; reuse helpers and existing domain services.
- Do not introduce new tables, routes, packages or major UI redesigns without evidence and approval.
- If an important data mapping or business rule is unclear, ask before implementation.
- If blocked by an error loop, stop and report the blocker rather than repeatedly retrying.
- Do not claim completion without build/tests and a list of remaining limitations.
