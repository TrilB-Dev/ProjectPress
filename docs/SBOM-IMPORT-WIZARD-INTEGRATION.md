# SBOM Import Wizard integration checkpoint

Status: foundation only; not yet connected to the admin UI.

## Existing foundation
- Import/RegistryAdapterInterface.php
- Import/NpmRegistryAdapter.php
- Import/PackagistRegistryAdapter.php
- Import/ManifestAnalyser.php
- Import/ImportMatchPlanner.php
- Import/ComponentImportService.php
- Import/ImportJobStore.php
- Import/ImportAjaxController.php

## Integration work
1. Inspect ProjectPress autoload and register these classes using existing conventions.
2. Register ImportAjaxController::register() in the existing admin bootstrap.
3. Enqueue wizard assets on Component Library and project SBOM pages only. Supply admin-ajax URL and `wp_create_nonce('projectpress_sbom_import')`.
4. Use WizardHelper: Source > Analyse > Retrieve > Match > Review > Import > Results, with clickable validated steps and completion indicators.
5. Sources: npm, Packagist, URL, package.json, package-lock.json, composer.json, composer.lock, project dependencies, configured vendor.
6. Existing AJAX actions: `projectpress_sbom_import_create`, `projectpress_sbom_import_get`, `projectpress_sbom_import_analyse`.
7. Still missing: registry search/retrieve AJAX, verified matching, approval, batch commit, project assignments, results UI.
8. Before enabling writes, add canonical package identity and database uniqueness, transaction/concurrency controls, server-side approval binding, audit history and entitlement validation.
9. Replace temporary option-based job storage with dedicated tables for scalable, resumable batches.
10. Test with real npm/Composer manifests, scoped packages, nested dependencies, ambiguous identities, duplicate imports, invalid files and expired jobs.

Do not enable a live Import button or expose a commit endpoint until security, idempotency and entitlement tests pass.
