# ProjectPress Workspace Views: Integration Notes for GitHub Copilot

These are **content-only** components. Do not regenerate the header, footer, global sidebar, project identity header or grouped workspace navigation.

## Files
- `WorkspaceViews.php`: PHP presenter with 9 sections and multiple view modes.
- `_workspace-views.scss`: scoped Bootstrap-compatible styling.
- `workspace-views.js`: client-side view switching and search.

## PHP integration
- Place PHP class under `src/Admin/Manager/Projects/` with PSR-4 autoloading.
- Call `WorkspaceViews::render($page, $rows, $options)` from the existing section controller's **content** area.
- `$page`: `tasks`, `milestones`, `discussions`, `notes`, `files`, `team`, `issues`, `settings`, `costs`.
- `$rows`: associative arrays mapped from existing ProjectPress repositories, filtered to the current project and checked against permissions.
- `$options`: `view`, `action_url`, `can_edit`, `settings`, `summary`.
- Example (illustrative integration call only):
  ```php
  WorkspaceViews::render('tasks', $task_rows, [
      'can_edit' => $permissions->can_edit($project),
      'action_url' => $create_task_url,
  ]);
  ```
- Never use fabricated sample data in production. Empty states are built in.
- Map `title`, `url`, `status`, `priority`, `milestone`, `assignee`, `due_date`, `progress`, `start_date`, etc. from existing entities. Do not invent values.

## Assets
- Import `_workspace-views.scss` into the existing admin SCSS entry point.
- Enqueue `workspace-views.js` only on ProjectPress project workspace pages, through the existing assets pipeline.
- Existing Bootstrap 5.3 and Font Awesome should remain the only required UI dependencies.

## Integration work still needed
- Map each repository entity to the expected view row shape.
- Wire primary actions, record editing, pagination and mutations to existing PHP services, nonce checks and permissions.
- Kanban is display-only: do **not** imply drag-and-drop status saving works yet.
- Timeline is a progress-track placeholder, **not** a true date-scaled Gantt implementation. Connect a date-based timeline implementation separately.
- Costs summary needs a real financial data provider. No costs are invented.
- Settings views are read-only until connected to validated forms.
- DataTables and Chart.js are not initialised in this package. GitHub Copilot should integrate them with existing ProjectPress assets when appropriate.
- Keep the ProjectPress global shell and navigation unchanged.
