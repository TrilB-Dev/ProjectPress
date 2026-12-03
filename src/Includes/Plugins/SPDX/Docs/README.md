# ProjectPress SPDX

ProjectPress SPDX is an internal ProjectPress extension for Software Bill of Materials support using SPDX.

## Architecture

The plugin follows the same internal-plugin boundary as the bundled GitHub integration. SPDX-specific generation and UI remain inside this plugin rather than being coupled to ProjectPress core.

## Implemented scope

- Registers as `projectpress-spdx`.
- Adds an SPDX 2.3 project SBOM workspace through the ProjectPress workspace extension registry.
- Generates SPDX 2.3 JSON from the existing ProjectPress composition snapshot.
- Supports machine-readable SPDX licence and exception catalogue data with local caching.
- Preserves the last valid catalogue when an update fails.
- Parses and normalises common SPDX licence expressions.
- Previews and imports SPDX 2.3 JSON records into ProjectPress composition storage.
- Serialises exported SPDX 2.3 JSON in deterministic package and relationship order.
- Provides structural validation and relationship-reference findings.
- Compares two in-memory SPDX 2.3 documents.
- Scans Composer/npm manifest payloads without executing project scripts.
- Keeps external tools disabled and reports explicit Microsoft SBOM Tool availability status.
- Provides licence-policy findings with a compliance/legal-advice disclaimer.
- Imports SPDX package, file, extracted-licence and relationship information into existing composition storage.
- Supports upload preview, create/merge/update modes and transaction-style package/mapping rollback.
- Provides JSON/CSV reports and capability-protected export download responses.
- Persists validation runs, findings, comparison runs, policy profiles/findings and audit events.

## Known limitations

- The first production target is SPDX 2.3 JSON.
- SPDX 3.x is not implemented.
- License text and standard-header downloads depend on reachable machine-readable SPDX detail documents and are retained only after successful parsing.
- Import preserves unsupported document properties and imports packages, files, extracted licences and relationships where stable mappings exist.
- External process execution is not implemented.
- WP-CLI commands are deferred because the repository currently has no established CLI provider interface.
- SBOM comparison is package-and-relationship oriented; file/checksum diffs are a later phase.
