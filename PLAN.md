Completed
Consolidating core definitions
Completed
Building core table layout
Depends on: Consolidating core definitions
Completed
Connecting defaults and presentation
Depends on: Consolidating core definitions and Building core table layout
Pending
Connecting access and modulesConnecting access and modules
Depends on: Consolidating core definitions and Building core table layout
Pending
Adding grouped advanced settingsAdding grouped advanced settings
Depends on: Connecting defaults and presentation and Connecting access and modules
Pending
Connecting events and diagnosticsConnecting events and diagnostics
Depends on: Connecting defaults and presentation and Connecting access and modules
Pending
Adding safe data lifecycleAdding safe data lifecycle
Depends on: Consolidating core definitions, Building core table layout and Connecting events and diagnostics
Blocked
Validating and documenting settingsValidating and documenting settings
Depends on: Adding grouped advanced settings, Connecting events and diagnostics and Adding safe data lifecycle
ProjectPress core settings setup
Objective
Build a coherent core settings setup using the existing ProjectPress settings, database, admin, permission and asset systems. Replace inconsistent cards and list groups with sectioned two-column settings tables: label, description and tooltip on the left; field on the right.

These pages configure global ProjectPress plugin behaviour and global project policy/defaults, including Phase 9. They do not edit a resolved individual project's preferences or an individual user's preferences. Each project will have its own settings separately.

This plan does not generate the rest of the plugin, redesign separately operated plugin/extension settings, or introduce settings that save successfully without changing behaviour.

Confirmed decisions
Cover all planned features, including Phase 9.

All core default settings are defined and processed through src\Includes\Core\Defaults.php, just like other defaults. Remove src\Includes\Settings\CoreSettings.php; do not retain it as a wrapper, registrar or metadata provider.

Scope these pages to global plugin settings and global project policy/defaults. Individual project settings and personal preferences are separate and are not implemented by this task.

Group related settings into sections rather than creating a page for every advanced domain.

Disabling a module preserves existing records and read access, but blocks creation and editing through both interfaces and REST. It does not erase records or cancel existing access checks.

Global module switches are master availability restrictions across every project. Individual project settings cannot re-enable a globally disabled module.

Preserve data by default. Automatic retention cleanup and uninstall deletion are opt-in.

Access settings manage ProjectPress-specific grants for actual WordPress roles. Unrelated capabilities are preserved; project membership remains a separate permission boundary.

Implement in-app notification settings first. Email delivery and digests are later work.

Separately operated plugin/extension settings are excluded, including plugin activation, third-party configuration and SPDX-specific settings. Global settings of ProjectPress itself are included.

Repository analysis
Existing systems to retain
src\Includes\Settings\Settings.php: public settings facade and group access.

src\Includes\Settings\SettingsManager.php: registered defaults and persistence in the registered settings table.

src\Includes\Core\WP\Database.php: authoritative table registration and installation.

src\Includes\Core\Schema.php: settings and project-settings schemas.

src\Includes\Core\Defaults.php: sole owner and processor of canonical core default settings and other initial data.

src\Includes\Functions\Admin\FunctionsSettings.php: existing browser save handlers.

src\Includes\Functions\Admin\FunctionsSidebar.php: settings navigation.

src\Includes\Core\Capabilities.php and Roles.php: capability and role infrastructure.

ProjectPermissions, ProjectContext, existing services and repositories: domain behaviour and project isolation.

ProjectSettingsRepository: separate project-specific settings storage; preserve it, but do not add individual project editors or personal settings in this global-settings task.

FormFieldHelper: labels, descriptions, accessible tooltip buttons, inputs, switches and selects.

RequestHelper, SanitizationHelper, UrlHelper, PermissionHelper, AlertHelper: request, validation primitives, URLs, checks and feedback.

Existing assets: src\Assets\js\admin.settings.js, admin.ui.js, src\Assets\scss\_settings.scss, asset registration and webpack.

CronJobs / CronJobHelper: approved scheduling system if later settings require scheduled work.

Findings affecting this work
Seven core renderers exist: General, Projects, Layout, Access, Notifications, Activity and Tools. Only General, Layout and Access currently appear in the core settings sidebar; Plugins is separate.

General/Projects/Layout use stacked card forms; Access/Notifications use list-group rows; Activity/Tools lack consistent left-side labels, descriptions and tooltips.

Project/work defaults are free-text inputs. sanitize_projects() normalizes identifiers without checking allowed values.

Most settings have storage and UI but no observed runtime consumer in the inspected project/API code. Project/work creation uses separate defaults, pagination uses a literal 20, and layout flags are not consumed. Logging flags do have consumers in LoggerHelper.

Access stores manage_options, edit_posts and publish_posts while labelling them as roles. These are capabilities, not role IDs, and the saved access policy is not consumed by ProjectPermissions.

Global capabilities currently allow broad project access in ProjectPermissions; configurable role grants must not accidentally turn ordinary project access into unrestricted access to unrelated private projects.

Both Notifications and Activity define enabled. Flat key lookup is ambiguous across groups. Core consumers must read their owning group; do not change the separate plugin settings contract.

Defaults::default_settings() still contains ModPress identity, permalink and wiki-layout defaults, while the misplaced CoreSettings defines different ProjectPress defaults. The user explicitly confirms Defaults is authoritative: consolidate there, replace all CoreSettings dependencies and delete CoreSettings.

Project validators, models, REST schemas and screens call Defaults::project_statuses(), project_priorities(), project_visibilities() and PROJECT_*_DEFAULT constants, but those definitions were not found in the actual Defaults class. This is a directly related blocker for valid default selectors, not an opportunity for a general domain rewrite.

Settings UI classes currently live under src\Admin\Manager\Settings\, contrary to the authoritative src\Admin\Settings\ responsibility. Move the core coordinator/renderers and update their imports; leave the excluded plugin renderer in place and import it explicitly.

Core settings JavaScript expects projectpress_load_settings_tab, but that handler was not found. A GET REST tab renderer exists instead. Settings configuration is localized only for plugin tabs, and failed loads are silently caught.

Tooltip initialization exists in admin.ui.js for initial document loading. Dynamic rendering must reuse it rather than introduce an independent tooltip system.

Tools duplicates debug controls and hosts persistent uninstall preferences. Core settings should own persistent policy; Tools should retain operational actions and diagnostics, not a competing editor.

Phase 9 repositories, services, workspace sections and API routes exist, but some services accept normalized free-text lifecycle values. A configurable default requires a canonical allowed-value definition before exposing its selector.

Existing settings tests mainly assert constants/default arrays. Behavioural tests are needed for saving, actual consumers and project isolation. The browser example still contains wiki/template assertions.

These are static code findings, not claims of successful WordPress runtime validation. No repository files have been changed. The working tree has pre-existing vendor changes, which are out of scope.

Proposed page map
Page Logical group Existing or missing Main sections
General general Existing Identity; lists; dates/display
Projects projects Existing, absent from sidebar Global project creation defaults; global core module availability
Work & Planning work New Global work creation defaults across tasks, milestones, requirements/backlog, governance, quality and delivery
Layout layout Existing Installation presentation defaults; global dashboard
Access access Existing Global role grants; project access boundaries
Notifications notifications Existing, absent from sidebar In-app events; reminder support
Activity activity Existing, absent from sidebar Recording policy; timeline presentation
Files & Content content New Global WordPress content defaults; attachment restrictions
Reporting reporting New Global reporting defaults; canonical data inclusion
REST API api New Resource availability; write availability
Data & Retention data New Retention; permanent deletion/uninstall policy
Tools / Diagnostics tools Existing, absent from sidebar Persistent diagnostic flags; links/status
This adds five core pages, not a page per Phase 9 entity. Existing Plugins navigation remains unchanged.

Global settings versus individual project settings
Responsibility These global pages Separate individual project settings
Availability and restrictions Installation-wide module availability, REST write availability, upload restrictions, retention policy May narrow permitted behaviour, never bypass a global restriction
Creation defaults Initial project/work states, priority, visibility, type and content publication defaults May supply supported project-specific defaults where permitted
Presentation Installation baseline and global dashboard defaults Project workspace appearance, preferred planning view, report layout and other project preferences
Notifications Global generation policy and supported event availability Project-specific subscriptions/preferences within global policy
Identity, membership and workflow Definitions/defaults and global administrative grants only Actual project values, teams/members, workflow choices and configuration
Storage Existing global settings table via SettingsManager Existing project settings and owning domain storage, never copied into global groups
Do not put project IDs, project-specific role assignments, board columns, active sprints, target environments or personal subscriptions into these global settings forms. Do not implement project-specific overrides merely to support a global field; integrate already established overrides only where their meaning is defined.

Table layout contract
One semantic table per named section, with <tbody>, <tr>, <th scope="row"> and <td>. Section headings sit outside the table.

Left column contains the associated label, a tooltip button alongside it, and a visible description underneath. Tooltip text adds implications or constraints instead of repeating the description.

Right column contains only the control and relevant validation feedback. Units and special warnings remain explicit.

Desktop target: approximately one-third label column and two-thirds field column; consistent widths across sections.

Narrow screens stack each label cell above its field cell without losing labels or forcing horizontal scrolling.

Use existing Bootstrap/WordPress presentation and FormFieldHelper; no second form or settings framework.

Every field has a unique ID, matching label, linked description and linked error where applicable. Extend the existing label helper only if an explicit description ID cannot be supplied cleanly.

Tooltips are keyboard reachable and available on focus. Required information is always visible, not tooltip-only.

View-only users see values but cannot change them; no save action is rendered. Conditional JavaScript must never re-enable permission-disabled controls.

One save action per page. Unchecked switches save false; hidden or unrendered sections retain stored values rather than being cleared.

Invalid values produce field/page errors and no misleading success notice. Database failures preserve the submitted form where practical and surface an error.

Prefer normal server navigation and POST/redirect saving initially: this already fits the sidebar and avoids depending on the missing tab AJAX endpoint. Do not introduce a new AJAX framework. Preserve the existing REST renderer and excluded plugin flows.

Setting inventory
Entries below define the intended label, field, default and effect. Descriptions explain the effect; tooltips explain scope, precedence or limitations. Exact translated copy is authored with the renderer.

Existing defaults are retained unless explicitly identified as a configurable proposal. Future entries are documentation only until their prerequisite behaviour exists.

1. General
   Label / key Field and default Description / tooltip intent Consumer and validation
   Product Name / product_name Text; ProjectPress Installation display name; does not rename the plugin, namespace, routes or capabilities ProjectPress-owned headers/context; non-empty plain text
   Product Description / product_description Textarea; existing description Explain this installation; not a project description ProjectPress dashboard/about context; plain text
   Items Per Page / items_per_page Integer; 20, existing range 1-100 Default administration list size; explicit per-screen selections take precedence Project list/query entry points; reject malformed/out-of-range input
   Date Display Select; inherit WordPress Date presentation; storage timestamps are unchanged Shared ProjectPress display formatting, reuse existing helper if present
   Time Display Select; inherit WordPress Time presentation; does not reinterpret stored dates Same formatting boundary; allowed format choices
   Time Zone Read-only; WordPress site zone Explain the active zone; configure it in WordPress No parallel time-zone setting or duplicate ownership
   Do not restore wiki roots, archive/permalink templates, reading time, TOC or schema-markup switches to General.

2. Projects
   Label / key Field and default Description / tooltip intent Consumer and validation
   Default Project Status / default_status Select; planning Initial state for new projects; existing records unchanged Validator/service and creation form; canonical status identifiers
   Default Project Priority / default_priority Select; normal Initial priority; not a bulk update Same creation boundary; canonical priorities
   Default Project Visibility / default_visibility Select; private Initial visibility; permission checks still apply Same creation boundary; canonical visibility values
   Default Project Type Repository-backed select; none Optional reusable type for new projects; manage types in Project Manager Classification repository/service; valid term in correct taxonomy
   Global Core Module Availability Individual switches; existing available modules on Installation-wide master restriction; project preferences cannot re-enable a disabled module Workspace/domain/API policy for all projects, scoped through project context
   Group module switches as: work/backlog, planning, governance, quality, delivery, people/time, collaboration, notifications, reporting and composition/SBOM. Only use finer switches where owning runtime boundaries already distinguish the feature.

Mandatory identity, membership and permission mechanisms are not switchable modules. Module disablement preserves readable records and allows authorized retention/permanent-delete lifecycle operations. Relationship writes through other modules must not bypass the disabled-module rule.

Global availability is read from the global settings store; do not copy it into every project's settings. A change takes effect across existing and new projects without rewriting project-owned preferences. If a project has its own module selection, effective availability is the intersection of global availability and the permitted project choice. Globally disabled modules keep existing records readable while blocking creation and editing.

3. Work & Planning
   Move the six existing work defaults out of Projects into this group, preserving saved values through a focused settings-data migration.

Section and labels Fields and starting defaults Description / tooltip intent Required consumers
Tasks: Default Status; Default Priority Selects; todo / normal New task values only; explicit valid input wins TaskService, creation UI, REST arguments
Milestones: Default Status Select; planned New milestone state only MilestoneService and creation paths
Requirements: Default Status; Default Priority Selects; draft / owning domain fallback New requirement values; not workflow editing RequirementService and creation paths
Features: Default Status Select; planned New feature state FeatureService and creation paths
User Stories: Default Status Select; backlog New story state; no duplicated task storage UserStoryService and creation paths
Governance: Initial Risk, Issue, Dependency and Decision States Separate selects; owning domain initial values Initial state per entity, not arbitrary shared strings GovernanceService and API/UI schemas
Quality: Initial Bug State; Severity; Initial Test Case State Selects; open / normal / pending where supported New quality record values; severity is not task priority QualityService and API/UI schemas
Delivery: Initial Sprint, Release, Deployment and Environment States Separate selects; owning domain initial values New delivery record state; no production credentials or provider settings DeliveryService and API/UI schemas
Planning availability Use the global Projects module setting, not a duplicate toggle Canonical work remains authoritative; project board/view preferences are separate Existing Planning workspace and owning API/services
Time Recording availability Use the global Projects module setting, not a duplicate toggle Canonical minutes remain authoritative; personal display/entry preferences are separate Existing TimeSheet workspace and services
Composition: Generic SBOM/Composition availability Use the global Projects module setting, not a duplicate toggle Format-neutral core capability; SPDX is external Existing composition/SBOM services and workspace
Canonical definitions must be supplied centrally and validated by the owning domain. For the advanced states that are currently free text, define documented stable identifiers and translatable labels before enabling selectors; retain current valid initial states. Do not invent workflow transitions, approval systems or environment-specific semantics merely to populate a settings page.

Separate individual project settings candidates: preferred planning view, Kanban columns/transition rules, Gantt scale, project working calendar, story estimation schemes, sprint length, time display and project approval/rounding preferences. They are not controls on these global pages. Any future installation-wide policy for those features needs separate behavioural design; do not assume every project preference needs a global counterpart.

4. Layout
   Label / key Field and default Description / tooltip intent Consumer
   Default Compact Workspace Header / workspace_compact_header Switch; off Installation presentation baseline, not an individual project's preference Shared project workspace header when no established project preference applies
   Default Workspace Activity Display / workspace_show_activity Switch; on Installation presentation baseline; hiding it does not disable recording Workspace activity area when no established project preference applies
   Dashboard Project Summary / dashboard_show_summary Switch; on Show summary panel; does not disable reporting or permissions Existing dashboard summary
   These are global baselines only. Individual projects can have their own supported layout preferences separately; this task does not build those editors. Do not add personal theme, sidebar or planning-view controls here. Layout flags never authorize record access or bypass globally disabled modules.

5. Access
   Use actual WordPress role IDs and labels, including custom roles. Do not label capabilities as roles.

Section / field Default Description / tooltip intent Behaviour
Global Project Creation Grants Current actual ProjectPress grants Roles allowed to create projects; creation does not grant access to every project Map through Capabilities/Roles and can_create()
Global Project Management Grants Current actual grants Distinguish own/permitted projects from explicit manage-others grants Existing project capabilities plus project-scoped checks
Team / Classification / Field Management Grants Current actual grants Installation-wide administrative authority Existing specific capabilities
Reporting Grants Current actual grants Report permission is additionally scoped to an accessible project Report service and API checks
Core Settings View/Edit Grants Current actual grants Separate view from edit and per-page authority; prevent privilege escalation Core settings controller/save handlers
Project Access Rules Read-only explanation initially Ownership/team membership and private/public boundaries; global admin exception explicit ProjectPermissions and existing membership storage
WordPress role capability assignments remain the authoritative effective grants; the settings page edits them through the existing capability/role architecture rather than keeping a second mutable effective-grants copy. Only touch the listed ProjectPress-owned capabilities. Validate role IDs and capability allowlists, protect administrative access, and reject partial failures.

Users cannot grant privileges beyond their authority. Access-policy editing that can elevate roles requires trusted administrative authority, not merely an ordinary settings-page edit grant. Preserve current assignments; do not automatically enroll Editors/Authors.

Leave the existing plugin-management setting and its authority untouched and outside the new core form.

6. Notifications
   Label / key Field and default Description / tooltip intent Consumer
   Global In-App Notifications / existing enabled in this group Switch; on Global generation policy; stored notifications remain readable when off NotificationService/event generation
   Global Assignment Notifications / assignment_notifications Switch; on Allow this event globally; individual subscriptions are configured separately Actual assignment lifecycle hooks
   Due Date Notifications / due_date_notifications Switch; on, only editable with working reminder consumer Allow deadline reminders; requires an approved scheduler Existing cron architecture and project-scoped recipient checks
   Milestone Notifications / milestone_notifications Switch; on Notify relevant users about supported milestone events Milestone lifecycle hooks
   Read this group explicitly to avoid the ambiguous flat enabled key. Turning generation off does not erase the inbox, mark notifications read or block authorized inbox management.

Project-specific subscribers, recipient preferences and personal notification choices belong to separate project/user settings. They cannot override a global restriction.

Do not present a due-date switch as working until event timing, duplicate suppression and scheduling are implemented and tested. Reminder intervals, digests, emails, sender identity and delivery channels remain a later stage requiring explicit behavioural decisions. There is no email setting in the initial implementation.

7. Activity
   Label / key Field and default Description / tooltip intent Consumer
   Record Project Activity / existing enabled in this group Switch; on Record supported project lifecycle events; existing records retained Owning lifecycle event recording path
   Recording Coverage Read-only list Explain actual recorded events; no claim of full security audit coverage Actual event handlers
   Retention Link to Data & Retention One owner for cleanup policy No duplicate retention key
   Activity recording is distinct from layout visibility and diagnostic logging. Do not disable mandatory error logging, authorization checks or independently required audit records through this switch.

8. Files & Content
   Label Field and default Description / tooltip intent Consumer
   Default Discussion Publication State WordPress-state select; retain current publish default New content state; project access remains separate ContentRepository/service and controller boundary
   Default Note/Document Publication State Separate selects; retain current owning defaults New authored-content lifecycle; no mirrored custom record Existing content/document persistence
   Default Discussion State Select; open Initial conversation state, not WordPress post publication Discussion creation/reply policy
   Attachment Upload Size Optional numeric override; inherit WordPress limit ProjectPress can be stricter, never exceed server/WordPress limits Real upload validation, not attachment linking alone
   Allowed Attachment Types Select from WordPress-approved types; inherit Restrict types; never permit disallowed MIME types WordPress upload boundary
   Attachment Ownership / Access Read-only explanation Detaching is not deleting; project privacy does not automatically secure a public media URL Existing attachment ownership and documented delivery limitation
   Upload controls remain deferred if ProjectPress only links existing attachments. Do not promise protected downloads without a real protected-delivery mechanism. Any later project content visibility override must preserve the project's access boundary.

9. Reporting
   Label Field and default Description / tooltip intent Consumer
   Default Report Sections Multi-select; current available sections Global report presentation baseline from canonical data; project report layouts are configured separately ProjectReportService and Reporting UI
   Time Display Retain canonical/current formatting; no personal control here Project-specific display preferences belong outside this global form Report formatting
   Disabled-Module Data Read-only rule Existing accessible records remain reportable even when new writes are disabled Reporting permission/module policy
   Providers Read-only registered-provider information where available Extension providers remain separately owned Existing report filter/extension registry
   Do not add a progress-percentage formula, weights, saved report tables, schedules or export formats without a separate defined reporting feature. Hiding a section is not authorization; report/API consumers must still check project access.

10. REST API
    Label Field and default Description / tooltip intent Consumer
    Core Resource API Switch; on Enable core project resource operations; does not affect plugin routes or the administrative settings renderer Existing API bootstrap and owning callbacks
    Core API Writes Switch; on Allow supported mutations; authentication and project permissions still required All relevant core mutation callbacks/services
    Supported Resources Read-only list Show actual registered resources and effective module policy Existing routes
    Authentication Read-only WordPress guidance Use established WordPress authentication; no parallel tokens or user identity WordPress REST infrastructure
    Returning explicit WordPress errors is preferable to success-shaped empty responses. Module-off policy also blocks writes when API writes are globally enabled. Disabled API controls must not break core browser settings saves, read-only local diagnostics or unrelated plugin endpoints.

Do not add public API access, custom API keys, CORS configuration or rate-limiting controls without an approved implementation.

11. Data & Retention
    Label Field and default Description / tooltip intent Consumer
    Automatic Cleanup Switch; off Opt in to approved retention cleanup; never delete primary project/work records implicitly Approved scheduled cleanup service
    Activity Retention Optional positive days; unset/keep indefinitely Applies only with cleanup enabled; no arbitrary default period Activity cleanup through repository
    Read Notification Retention Optional positive days; unset/keep indefinitely Only eligible read records; unread records preserved Notification cleanup through repository
    Diagnostic Log Retention Optional positive days; unset/keep indefinitely Diagnostic logs are not project activity Existing log ownership
    Remove ProjectPress Data on Uninstall / existing remove_all_data_on_uninstall Switch; off Explicitly destructive uninstall policy; deactivation is non-destructive Real uninstall lifecycle
    Permanent Project Deletion Read-only explanation/link Existing archive-before-delete and ownership lifecycle remain authoritative ProjectService
    Retention fields are not active until a real scheduler and cleanup implementation exist. Require an explicit positive period for each chosen cleanup category. No deletion on ordinary save, activation, upgrade or deactivation. Do not delete shared WordPress users, unrelated posts/media or separately installed plugins.

Move the core uninstall policy editor from Tools General to this page once the real uninstall consumer is verified or implemented. The third-party-plugin uninstall option is excluded and is not copied here.

12. Tools / Diagnostics
    Label / key Field and default Description / tooltip intent Consumer
    Debug Logging / debug_logging Switch; off ProjectPress diagnostics; WordPress debugging may independently enable output LoggerHelper
    Console Logging / console_logging Switch; off Browser diagnostics; avoid sensitive data Existing LoggerHelper/frontend output path
    Environment / Database Status Read-only Actual version, registered schema and scheduling status, no credentials Existing approved diagnostics
    Operational Tools Links Import, export, reset, repair remain deliberate actions, not settings Existing Tools screens
    Only one editable owner for diagnostic flags. Tools Debug may show their state and link here; do not maintain a second save path. Database repair/reset redesign and unrelated tool bugs are outside this settings task.

Architecture and persistence decisions
Move only core settings UI classes to src\Admin\Settings\; retain the existing base Manager and asset registration. Update Admin.php and direct references/tests. The plugin renderer remains excluded.

Define and process all canonical core default settings through Defaults::default_settings() and the existing Defaults installation path. Remove CoreSettings.php entirely and replace all its imports/calls in the settings facade/storage manager, admin coordinator and tests. Do not introduce a replacement core-settings class or preserve CoreSettings as a wrapper.

Keep SettingsManager responsible for persistence and generic group registration, not ownership of core defaults. Its default reads consume Defaults directly without recursive registration/installation calls. Defaults uses the established registration/persistence entry points. Preserve extension registration and do not overwrite stored values during default processing.

Restore the missing project definition methods/constants in Defaults and reconcile only settings-related ModPress leftovers. Audit existing readers before removing any obsolete key.

Extend current settings registration/saving, not a parallel schema, repository, table or generic framework. A small shared table view within the core settings UI is acceptable only if it eliminates actual duplicated markup. Page/field presentation metadata belongs to the existing UI, not a new default-settings authority.

Use group-qualified settings reads. Keep existing flat facade behaviour for excluded plugin callers.

Select options and validation share canonical/domain definitions and repository-backed classification values. Settings select global defaults; they do not own classification CRUD, individual project configuration or editable workflow definitions.

Default resolution for creation: valid explicit input, then an applicable already-established project-owned default if supported, then global default, then canonical fallback. Existing persisted entity values do not change when defaults change. Global restrictions take precedence over local preferences and explicit input.

Existing valid stored values are preserved when registering/installing defaults. Invalid stored values produce an administrative warning and safe canonical fallback; never silently accept a corrupt lifecycle value.

Validate whole-page submissions before persistence, merge only permitted global fields, preserve unrelated/extension values and handle save failures explicitly.

Moving work defaults requires a focused global settings-data migration preserving configured values and idempotence. Do not delete third-party or setup groups. Keep migration coordination in the established database/activation workflow; do not invent another upgrade runner.

No new table or SQL schema alteration is anticipated. Use the existing global settings store. Do not write new per-project settings rows as part of global saves. Database version currently follows PROJECTPRESS_VERSION; use that mechanism if a data migration requires a version change, and document it. Any actual SQL change must go through Schema/Database.

Lifecycle consumers and extension hooks remain in owning project services, not form renderers. Cover every supported UI/REST mutation path, including indirect relationship writes. Do not implement personal/project settings screens in this task.

Persisted controls are only added together with tested consumers. Later candidates may be described in documentation, not stored as decorative switches.

Implementation todos
A. Consolidating core definitions and ownership
Consolidate all core defaults and their processing in Defaults, replace every CoreSettings dependency and remove CoreSettings.php. Restore missing canonical project definitions, map existing stored global settings and define the work-group migration. Preserve setup/plugin settings and user choices. Establish group-qualified reads and explicit invalid-value errors.

B. Building the core table-layout shell
Move core UI classes to the authoritative directory, reuse form helpers, convert existing pages to semantic two-column sections and add complete sidebar/capability registration. Use dependable server navigation and scoped assets; maintain read-only permissions and accessible tooltips.

C. Connecting existing defaults and presentation
Wire global General, Projects, work defaults and Layout baselines into actual creation/display consumers. Replace free-text default inputs with validated selectors. Avoid overwriting explicit input, established project preferences or existing records. Validate project creation through both UI and REST. Do not create project-specific preference editors.

D. Connecting access and module policy
Implement global role grants using existing capability infrastructure, preserve unrelated grants, and resolve project access using authoritative teams/members. Implement global master module availability and disabled-module write policy across services/UI/REST without hiding readable records. Local settings cannot override global disablement; do not duplicate the global policy in project rows.

E. Adding grouped advanced, content, report and API settings
Add global Work & Planning defaults and Files & Content, Reporting and REST API policy/default pages, one end-to-end slice at a time. Canonicalize only the advanced values required by those controls. Leave personal/project controls and unsupported future controls outside this task and clearly documented.

F. Connecting communication, activity and diagnostics
Implement in-app event consumers and actual activity recording policy. Use existing notification/activity persistence. Consolidate editable logging settings without changing plugin settings. Defer email/digest and undefined reminder timing.

G. Adding safe data-lifecycle settings
Add Data & Retention with preservation defaults. Verify/implement the core uninstall consumer and relocate only its policy editor. Implement optional cleanup only after eligibility and period rules are explicit, using approved scheduling and repositories.

H. Validating and documenting the setup
Review every changed file, run focused checks, verify clean install and settings-data upgrades, and update Docs\SETTINGS.md and directly related helper/domain documentation. Record every created/moved/modified/removed file, default/key migration, helper impact and unresolved limitation.

Each slice must remain syntactically valid, internally consistent and usable before the next slice. This plan is not authorization to generate unrelated Phase 9 features.

Validation and acceptance
PHP syntax: php -l <affected-file> for changed PHP files.

Focused PHPUnit: php vendor\bin\phpunit --configuration phpunit.xml.dist --filter "<relevant-settings-and-consumer-tests>".

Focused coding standards: php vendor\bin\phpcs --standard=phpcs.xml.dist <changed-PHP-paths>.

Frontend: npm run build; targeted Prettier check for changed JS/SCSS. Rebuild via webpack only; never hand-edit dist files or retain unrelated regenerated changes.

Escalate to composer test:unit and broader checks after integration, not on every small change.

Save tests cover invalid enums/types/ranges, absent switches, unrendered fields, unrelated values, denied permissions/nonces, persistence errors and successful reload.

Consumer tests prove changed settings affect actual creation, pagination, layout, event generation, report presentation and REST availability.

Permission tests prove private-project isolation, multiple/custom roles, own-vs-others grants, protected administrative access and unchanged unrelated capabilities.

Module tests prove existing records remain readable, creation/edits and indirect writes are denied in UI/REST, and authorized cleanup/permanent deletion remains possible.

Global-scope tests prove master restrictions affect all projects, local settings cannot re-enable disabled modules, global saves do not rewrite project-owned settings, and project/personal values do not enter global forms or storage.

Defaults tests prove Defaults is the only core default-settings authority, no CoreSettings dependencies remain, generic settings persistence and extension registrations still work, and repeated default processing preserves configured values.

Install/upgrade tests prove repeated defaults/migration execution is safe, configured values survive, plugins/setup remain untouched and no schema manager is introduced.

Visual/accessibility checks: every core page, desktop two-column layout, narrow-screen stacking, keyboard tooltips, linked labels/errors and read-only state. Verify unrelated WordPress pages and plugin pages are unchanged.

Use the in-app Browser preview where feasible. A static local mock can check layout, not WordPress behaviour. Sandbox/browser/runtime limitations must be reported; do not claim unrun WordPress/browser checks passed.

Boundaries and remaining decisions
No runtime tests/builds were run during this planning-only review.

Specific reminder timing, email/digest delivery, work calendars, rounding/approval, workflow editing and destructive retention periods are deliberately not assumed. Confirm them before implementing those later features.

Individual project settings and personal preferences are a separate future task. This plan defines global policies and baselines only; no parallel global copy of per-project values is introduced.

No repository implementation changes, schema changes, helper changes or commits have been made in this planning turn.
