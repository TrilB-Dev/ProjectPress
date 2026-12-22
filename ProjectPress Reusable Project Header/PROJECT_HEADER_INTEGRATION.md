# ProjectPress reusable workspace header: GitHub Copilot integration

- Add `ProjectWorkspaceHeader.php` to `src/Admin/Manager/Projects/` using the existing PSR-4 autoloader.
- Import `_project-workspace-header.scss` in the existing admin SCSS entry point. Do not modify the global header, footer or sidebar.
- Call `ProjectWorkspaceHeader::render($project, $active_section, $options)` **once** from the shared project workspace controller, immediately before the selected page content.
- Do not render it independently inside Tasks, Milestones, Notes, etc., or the header will duplicate.
- Example:

```php
ProjectWorkspaceHeader::render($project, $section, [
    'progress' => $verified_progress_or_null,
    'verified' => $project_is_verified,
    'can_edit' => $permissions->can_edit($project),
    'edit_url' => $project_settings_url,
]);
```

- The component accepts the existing domain Project object, using `get_id()`, `get_name()`, `get_key()`, `get_description()`, `get_status()`, `get_priority()` and `get_owner_id()`.
- `progress` is optional and must come from a real project progress provider; absent progress is not fabricated. Unverified progress is capped at 99%.
- Navigation URLs use `page=projectpress&group=project-manager&tab=projects&id=ID&p=SECTION`. Verify that each destination is routed by `ProjectManager.php`, and adapt slugs where necessary.
- `projectpress_workspace_header_groups` filter allows additional group links, but do not add links to unimplemented pages.
- Bootstrap 5.3 dropdown JavaScript and Font Awesome are expected from the existing ProjectPress asset pipeline. No new JavaScript file is needed.
- Remove the old project identity/header/nav markup in the shared workspace renderer to prevent duplication.
- Keep the page title and page-specific toolbars in their own page components.
