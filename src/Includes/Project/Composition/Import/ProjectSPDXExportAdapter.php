<?php
/** Convert a ProjectPress project component snapshot into an SPDX 2.3 document. */
namespace ProjectPress\Includes\Project\Composition\Import;
use ProjectPress\Includes\Plugins\SPDX\Includes\Domain\Document;
use ProjectPress\Includes\Plugins\SPDX\Includes\Export\ExportService;
use ProjectPress\Includes\Project\Composition\ComponentDependencyRepository;
use WP_Error;
if (!defined('ABSPATH')) { exit; }
final class ProjectSPDXExportAdapter {
    /** @return array{json:string,validation:array}|WP_Error */
    public function export(int $projectId, array $snapshot): array|WP_Error {
        if ($projectId <= 0) { return new WP_Error('spdx_project_invalid', 'A project is required.'); }
        if (!class_exists(Document::class) || !class_exists(ExportService::class)) {
            return new WP_Error('spdx_unavailable', 'The SPDX export plugin is not available.');
        }
        $packages = []; $relationships = []; $describes = []; $versionIds = [];
        foreach (($snapshot['components'] ?? []) as $item) {
            if (!is_array($item)) { continue; }
            $component = $item['component'] ?? [];
            $version = $item['version'] ?? [];
            if (!is_array($component) || !is_array($version)) { continue; }
            $versionId = absint($version['id'] ?? 0);
            $name = sanitize_text_field((string) ($component['name'] ?? ''));
            if (!$versionId || $name === '') { continue; }
            $spdxId = 'SPDXRef-ComponentVersion-' . $versionId;
            if (isset($packages[$spdxId])) { continue; }
            $licence = trim((string) ($version['licence_expression'] ?? ''));
            $packages[$spdxId] = [
                'SPDXID' => $spdxId,
                'name' => $name,
                'versionInfo' => sanitize_text_field((string) ($version['version'] ?? '')),
                'downloadLocation' => !empty($version['download_url']) ? esc_url_raw($version['download_url']) : 'NOASSERTION',
                'filesAnalyzed' => false,
                'licenseConcluded' => 'NOASSERTION',
                'licenseDeclared' => $licence !== '' ? $licence : 'NOASSERTION',
                'copyrightText' => !empty($version['copyright_text']) ? sanitize_textarea_field($version['copyright_text']) : 'NOASSERTION',
            ];
            $versionIds[$versionId] = $spdxId;
            $describes[] = $spdxId;
            $relationships[] = ['spdxElementId' => 'SPDXRef-DOCUMENT', 'relationshipType' => 'DESCRIBES', 'relatedSpdxElement' => $spdxId];
        }
        // Only emit relationships where both component versions belong to this project snapshot.
        // External or unresolved dependencies are not silently invented as SPDX packages.
        $dependencies = new ComponentDependencyRepository();
        $edges = [];
        foreach ($versionIds as $sourceVersionId => $sourceSpdxId) {
            foreach ($dependencies->for_source((int) $sourceVersionId) as $dependency) {
                $targetVersionId = $dependency->get_target_version_id();
                if (!$targetVersionId || !isset($versionIds[$targetVersionId])) { continue; }
                $targetSpdxId = $versionIds[$targetVersionId];
                $key = $sourceSpdxId . '>' . $targetSpdxId;
                if (isset($edges[$key])) { continue; }
                $edges[$key] = true;
                $relationships[] = ['spdxElementId' => $sourceSpdxId, 'relationshipType' => 'DEPENDS_ON', 'relatedSpdxElement' => $targetSpdxId];
            }
        }
        $namespace = trailingslashit(home_url('/')) . 'spdx/project/' . $projectId . '/' . wp_generate_uuid4();
        $document = new Document([
            'spdxVersion' => 'SPDX-2.3', 'dataLicense' => 'CC0-1.0', 'SPDXID' => 'SPDXRef-DOCUMENT',
            'name' => 'ProjectPress Project ' . $projectId,
            'documentNamespace' => esc_url_raw($namespace),
            'creationInfo' => ['creators' => ['Tool: ProjectPress'], 'created' => gmdate('Y-m-d\TH:i:s\Z')],
            'documentDescribes' => $describes,
            'packages' => array_values($packages), 'relationships' => $relationships,
        ]);
        try {
            $result = (new ExportService())->serialize_from_document($document);
            if (empty($result['validation']['valid'])) {
                return new WP_Error('spdx_validation_failed', 'The generated SPDX document failed structural validation.', $result['validation'] ?? []);
            }
            if (empty($result['json']) || !is_string($result['json'])) {
                return new WP_Error('spdx_empty_export', 'The SPDX serializer returned an empty document.');
            }
            return $result;
        } catch (\Throwable $error) {
            return new WP_Error('spdx_export_failed', 'SPDX export failed: ' . $error->getMessage());
        }
    }
}
