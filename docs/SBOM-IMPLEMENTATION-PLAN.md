# ProjectPress SBOM implementation plan

Status: Phase 1 foundation started. This document describes planned functionality, not completed functionality.

## Principles
- Global component identity is distinct from version, vendor source, purchase, entitlement and project assignment.
- Free components default to global *availability*, not automatic assignment. Restrictions still apply.
- Paid components default to project-specific eligibility unless an entitlement grants broader reuse.
- Project SBOM records refer to specific versions; never replace a project's resolved version when a newer release appears.
- Supplier means creator; vendor means source of acquisition. One component can have many vendors.
- Preserve existing Composition repositories/services, WizardHelper, FormFieldHelper, permission model and SPDX extension boundaries.

## Workstreams (ordered)
1. Inspect schema, current Composition classes, global/project UI, WizardHelper, existing SPDX plugin and asset pipeline. Document integration contracts and migration rules.
2. Add canonical ecosystem/package identity and vendor sources, with uniqueness guarantees for (ecosystem, canonical name) and (component, version). Support aliases and verified matching; never fuzzy-merge automatically.
3. Add commercial model, restrictions, purchases, subscription periods and entitlements. Enforce eligibility in ComponentService assignment and version-change paths, including direct API actions.
4. Vendor management: public API preferred; optional authenticated API, manifest retrieval, permitted webpage extraction and manual fallback. Credentials never required for public registry lookups.
5. npm and Packagist adapters with normalized package/version metadata, request timeouts, caching, retry/backoff, rate limits, provenance and error handling. Expand to WordPress.org and GitHub, then vendor-specific sources.
6. Import wizard using shared WizardHelper: Source > Analyse > Retrieve > Match > Review > Import > Results. Support registry search, package URL, package.json, package-lock.json, composer.json, composer.lock, project dependencies and configured vendors.
7. Manifest analysis: retain dependency/dev/optional scope, requested constraints and exact locked versions separately. Without a lock file, do not invent installed versions. Require selection/review for unresolved versions.
8. Import jobs: AJAX-driven, persisted, resumable and idempotent; dry-run match/review before committing. Outcomes: existing, new version, new component, review, skipped, failed. Ensure no duplicates and safe partial-failure recovery.
9. Global Library UI, Vendor Management, component details modal, Add/Edit Component wizard, Purchases/Subscriptions/Entitlements UI and project SBOM assignment UI.
10. SPDX hooks and exports; map component identity, versions, licences and relationships without coupling purchase records to SPDX.
11. Tests: permissions/nonces, SSRF-safe URL retrieval, invalid/huge manifests, duplicate imports, version matching, entitlement enforcement, expired subscriptions, partial jobs, vendor failures, accessibility and mobile UI.

## Import adapter contract
- `search(query, page)` returns normalized public search results.
- `fetch(package, version)` returns normalized component data and version metadata.
- Adapters perform read-only public retrieval; they do not write to the database or assign projects.
- Import orchestration must call existing ComponentService/repositories and run entitlement checks before assignment.

## Phase 1 deliverables
- This plan and a read-only adapter interface with npm/Packagist implementations.
- Next: inspect registration/autoload, add tests and integration orchestration before exposing any AJAX endpoints.

## Acceptance criteria
- Importing the same manifest twice creates no duplicate component, version or assignment.
- Public npm and Packagist package metadata can be retrieved without user credentials.
- A project cannot use a paid component without a valid applicable entitlement.
- Version constraints are never presented as installed versions.
- Users review proposed changes before commit; every result is auditable.
