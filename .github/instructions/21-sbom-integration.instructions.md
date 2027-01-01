# ProjectPress SBOM / Software Components: GitHub Copilot implementation instructions

> **Scope:** Implement a reusable global Component Library and project-specific Software Components (SBOM) workspace, matching the approved ProjectPress mock-up. Preserve the repository's existing architecture. Do not implement an unrelated standalone system.
>
> **Important:** This is an implementation specification, not a claim that the repository has been modified. Inspect current `Master` files and adapt to their actual APIs before writing code. Do not invoke or delegate to the GitHub Copilot coding agent unless the repository owner explicitly chooses to do so.

## 0. Inspect first (mandatory)

Read the following and note existing classes, tables, patterns, hooks, permissions, routes, assets and helpers before editing:

- `src/Admin/Manager/Projects/SBOM.php`
- `src/Admin/Manager/Projects/ProjectManager.php`
- `src/Admin/Manager/Projects/ProjectWorkspaceHeader.php`
- `src/Admin/Manager/Projects/Features.php`, `Requirements.php`, `UserStories.php`, `Teams.php`, `TeamWizard.php`, `TaskWizard.php`
- `src/Includes/Project/` (all subdirectories and domain conventions)
- `src/Includes/Plugins/SPDX/` (all files, activation, registration, existing APIs, SPDX model/format handling)
- `src/Includes/Functions/Helpers/` including `DataTablesHelper`, `FormFieldHelper`, `WizardHelper` (if present), classification helpers, modal helpers and permission helpers
- Database schema/migration/version registration, REST/AJAX/admin-post patterns, asset registration, Composer autoloading, tests, i18n and coding conventions.

**Before implementation:** produce a short inventory of reusable functionality and identify naming or schema conflicts. If the repository contains an SBOM implementation, extend it rather than replace it blindly. Do not assume the suggested file paths or APIs already exist.

## 1. Architectural requirements

Two related contexts:

1. **Global Component Library**: one canonical reusable catalogue of libraries, scripts, plugins, frameworks, assets, packages, etc., shared across projects.
2. **Project Software Components**: an assignment of a particular component **version** to a particular project, with project-specific scope, usage and direct/transitive status.

Do **not** duplicate the master component when it is used in multiple projects. Do **not** automatically upgrade historical project assignments when a new version is recorded.

Core SBOM must function without the optional SPDX plugin. SPDX extends the core via documented hooks/adapters; avoid hard dependencies, direct references to optional classes before availability checks, and duplicate licence stores where the plugin already owns one.

## 2. Data model and migrations

Use existing schema conventions, table prefixes, indexes and migration/versioning mechanisms. Suggested logical entities (names are provisional until the existing schema is inspected):

### Components
`id`, `name`, `slug`, `description`, `type`, `category`, `supplier`, `author`, `publisher`, `homepage_url`, `repository_url`, `status`, `created_by`, `created_at`, `updated_at`.

### Component versions
`id`, `component_id`, `version`, `package_manager`, `package_name`, `purl`, `download_url`, `release_date`, `licence_expression`, `copyright_text`, `checksum_algorithm`, `checksum`, `metadata`, `created_at`, `updated_at`.

### Project component assignments
`id`, `project_id`, `component_version_id`, `usage_type`, `scope`, `is_direct`, `notes`, `created_at`, `updated_at`.

### Dependencies
`id`, `source_version_id`, `target_version_id` (nullable if unresolved), `target_identifier`, `relationship_type`, `version_constraint`, `is_optional`, `created_at`.

### Optional files/assets
`id`, `component_version_id`, `path`, `filename`, `media_type`, `checksum_algorithm`, `checksum`, `metadata`.

Constraints:
- Unique stable component identity; unique `(component_id, version)` where appropriate.
- Unique project/version assignment where appropriate; allow distinct scopes only if explicitly supported.
- Foreign-key-like referential validation even if the existing WordPress schema does not use physical foreign keys.
- Index project IDs, component IDs, version IDs, type, status and lookup identifiers.
- Use the existing schema upgrade process; migration must be repeatable and must not destroy existing records.
- Avoid using JSON metadata as a substitute for queryable core fields.

## 3. Domain layer

Follow existing ProjectPress namespace and service patterns. Suggested roles, **not mandated new classes**:

- Component / ComponentVersion domain objects
- ComponentRepository / ComponentVersionRepository
- ProjectComponentRepository / DependencyRepository
- ComponentService / SBOMService
- ComponentValidator
- Optional SPDX adapter interface or registry

Operations:
- Create/update/archive component.
- Create/version component without overwriting older versions.
- List/filter components and versions; find by ID, name, package identifier.
- Assign/unassign a version to/from a project.
- Track direct and transitive dependencies without mutating source catalogue records.
- Prevent invalid dependency loops where relevant; deduplicate traversals.
- Calculate per-project counts, licence distribution and dependency summaries from real records.
- Record audit/activity events using existing ProjectPress tracking facilities.
- Validate all input server-side; enforce capabilities and project permissions on each mutation.

No synthetic vulnerability counts or unsupported security claims. Vulnerability panels should be hidden or show 'Not available' until a real provider is integrated.

## 4. Global Component Library UI

Use Bootstrap 5.3, existing ProjectPress admin shell, Font Awesome helper, DataTablesHelper and established asset pipeline.

Page heading: **Component Library**. Description: reusable software components and assets shared between projects.

Toolbar:
- Search
- Filters: type, category/technology, licence, supplier, status
- `Add Component`, `Import` (only when a handler exists), `Export` (only for supported formats)

Table columns:
- Component (name and short description)
- Type
- Latest recorded version (not the version installed in every project)
- Licence
- Supplier
- Number of projects using it
- Status
- Actions: View, Edit, Versions, Assign to Project, Archive (permission-gated)

Support sorting, pagination, empty states, loading/errors and accessible table labels. Use DataTablesHelper rather than introducing a competing table implementation.

## 5. Project Workspace: Management > Software Components

Keep the existing project header and routing conventions:
`page=projectpress&group=project-manager&tab=projects&id={project_id}&p=sbom`

Do not invent a new route if the existing `SBOM.php`/controller already uses a different slug; confirm and document the canonical route.

Page title: **Software Components**, optional **SBOM** badge.

Top summary cards, from real data:
- Total components
- Direct dependencies
- Transitive dependencies
- Unique licences
- Vulnerabilities **only if an actual vulnerability provider exists**

Tabs/sections (phase appropriately): Components, Dependencies, Licences, SPDX (only when enabled), Reports.

Project table columns: component, type, **assigned version**, licence, supplier, usage, status, optional verified vulnerability indicator, actions.

Actions: `Add Existing Component`, `Create Component`, `View`, `Change Version`, `Remove from Project` (with confirmation). Do not delete a shared component when removing its project assignment.

Filters: name, type, licence, status, usage/scope; preserve state when changing views where practical.

Optional charts (component type and licence distribution) should reuse ChartJSHelper. Do not hardcode values from the mock-up.

## 6. Add/Edit Component Wizard

Reuse `WizardHelper` if integrated; otherwise inspect the current Team Wizard and implement using the shared helper pattern rather than bespoke modal markup. Reuse `FormFieldHelper` for field rendering and validation attributes.

Modal sizes, labels, icons, descriptions, fields, tooltips, errors and Bootstrap columns should be configurable using the section array convention (`section_0`, `section_1`, etc.).

Steps:
1. **General**: name, description, type, category, status.
2. **Package**: version, package manager, package name, PURL, download/repository URLs, checksums.
3. **Ownership**: supplier, author, publisher, homepage, source repository.
4. **Licensing**: licence expression/identifier, copyright, attribution.
5. **Dependencies**: existing component-version selector, relationship type, version constraints, optional/direct flags.
6. **Review**: summary, validation errors, duplicate warnings.

Clickable step indicators; completed steps have distinct circular styling. Validate before advancing; preserve input on back/forward navigation. Create mode has Cancel/Previous/Next/Create; edit mode additionally has **Save & Exit**. Save & Exit must persist through existing services and exit, not silently discard or create drafts.

Do not invent a generic persistence endpoint: retain domain-specific save handlers, nonces, permission checks and error redirects.

## 7. View Component modal

Read-only modal with tabs:
- Overview: identity, description, supplier, homepage, repository, package identifiers, licence.
- Versions: recorded versions and checksums.
- Dependencies: linked versions and relationship types.
- Projects: projects using this component and their selected versions (permission-filtered).
- SPDX: optional plugin metadata/export.
- Activity: existing audit trail where available.

Actions: Edit Component, Assign to Project, Export SPDX (only if available), Close. Modal content must not leak data from projects the viewer cannot access.

## 8. SPDX integration contract

Inspect `src/Includes/Plugins/SPDX` first. Reuse its licence identifier lists, parsing, validation, import/export, registration and hooks if present. Do not reimplement SPDX in core.

If extension points are missing, propose and document stable hooks such as:

- `projectpress_sbom_component_fields`
- `projectpress_sbom_component_wizard_sections`
- `projectpress_sbom_component_saved`
- `projectpress_sbom_project_component_added`
- `projectpress_sbom_export_formats`
- `projectpress_sbom_component_view_tabs`

These are **proposed hook names**, not confirmed existing APIs. Provide consistent callback argument contracts, versioned documentation and tests. An adapter should translate the internal component/version/dependency model to the SPDX plugin's supported model. Do not claim SPDX compliance without schema-validating actual exports.

Treat import as untrusted data: size limits, MIME/format validation, safe parsing, duplicate detection, explicit review before persistence and transactional/rollback strategy appropriate to the existing storage layer.

## 9. Assets, routes, security

- Register JS/SCSS through existing asset groups and page selectors; no duplicate Bootstrap, DataTables, Chart.js or Font Awesome bundles.
- Match existing `ProjectManager.php` global and project routing; add navigation in the correct global manager and Management dropdown only after routes work.
- Use WordPress nonces, capability checks, output escaping, input sanitisation and prepared SQL through existing repositories.
- Protect destructive actions and project membership visibility.
- Translate visible strings with `projectpress` text domain.
- Avoid N+1 queries in project counts and list views.
- Ensure mobile layout, keyboard navigation, focus management and accessible modal labels.

## 10. Implementation sequence

1. **Inventory and design review**: inspect code, report reusable helpers and conflicts.
2. **Schema/domain**: migrations, repositories, services, validators and tests.
3. **Global library**: filterable table, component view modal.
4. **Wizard**: add/edit with versioning and dependency selection.
5. **Project integration**: version-specific assignment and project table.
6. **SPDX extension**: optional adapter, hook registration, import/export and validation.
7. **Reports/charts**: only real metrics.
8. **Regression**: test all existing project pages and handlers.

Complete one phase at a time. Do not add placeholder buttons that imply a working feature. Keep existing classes and service methods intact unless a reviewed refactor is necessary.

## 11. Acceptance criteria

- A single component can be used by several projects with independent assigned versions.
- Adding a new version never rewrites older project assignments.
- All CRUD, assignments and dependency changes use existing permission/nonce/service patterns.
- List filters, sorting, pagination and modals work on real data.
- Wizard supports create/edit, clickable steps, validation, completed-step styling and Save & Exit.
- Global and project pages use the current ProjectPress shell, helpers and routing.
- Core functions with SPDX disabled; SPDX UI/actions appear only when supported.
- SPDX export/import, if implemented, passes actual format/schema validation.
- Empty states and error states are clear; no fabricated security or component metrics.
- Existing ProjectPress features and navigation remain functional.

## 12. Deliverables and reporting

For each phase, report:
- Files created/modified with exact paths.
- Schema migrations and upgrade version.
- Reused helpers and service methods.
- New hooks and documented callback contracts.
- Tests run and their results, plus anything not tested.
- Outstanding issues and decisions requiring owner approval.

**Do not state that code has been implemented, committed, tested or merged unless it actually has.**
