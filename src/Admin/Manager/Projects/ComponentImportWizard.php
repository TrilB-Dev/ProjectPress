<?php
/** Seven-step SBOM import wizard UI. Preview only until commit workflow is ready. */
namespace ProjectPress\Admin\Manager\Projects;

use ProjectPress\Includes\Functions\Helpers\WizardHelper;

if (!defined('ABSPATH')) { exit; }

final class ComponentImportWizard {
    public static function render(): void {
        $custom = static function (string $message): array {
            return ['type' => 'custom', 'col' => 12, 'render' => static function () use ($message): void {
                echo '<div class="alert alert-info mb-0" role="status">' . esc_html($message) . '</div>';
            }];
        };
        WizardHelper::render([
            'id' => 'projectpress-component-import',
            'title' => __('Import Components', 'projectpress'),
            'description' => __('Import public package metadata from registries or dependency manifests.', 'projectpress'),
            'mode' => 'create', 'size' => 'xl',
            'action' => admin_url('admin-post.php'),
            'nonce_action' => 'projectpress_sbom_import',
            'submit_label' => __('Import Components', 'projectpress'),
            'hidden' => ['action' => 'projectpress_sbom_import_not_enabled'],
            'attributes' => ['data-sbom-import' => '1'],
            'sections' => [
                ['label' => __('Source', 'projectpress'), 'icon' => 'fa-solid fa-box-open', 'description' => __('Choose the source.', 'projectpress'), 'fields' => [
                    ['name' => 'source_type', 'label' => __('Import Source', 'projectpress'), 'type' => 'bootstrap_select', 'col' => 12, 'config' => ['data' => [
                        'registry' => __('Package Registry', 'projectpress'),
                        'manifest' => __('Upload Manifest', 'projectpress'),
                        'url' => __('Package URL', 'projectpress'),
                        'project' => __('Project Dependencies', 'projectpress'),
                        'vendor' => __('Other Vendor', 'projectpress'),
                    ]]],
                    ['name' => 'registry', 'label' => __('Registry', 'projectpress'), 'type' => 'bootstrap_select', 'col' => 6, 'config' => ['data' => ['npm' => 'npmjs', 'packagist' => 'Packagist / Composer']]],
                    ['name' => 'package_query', 'label' => __('Package Search', 'projectpress'), 'type' => 'text', 'col' => 6, 'config' => ['placeholder' => 'bootstrap or monolog/monolog']],
                    ['name' => 'package_url', 'label' => __('Package URL', 'projectpress'), 'type' => 'url', 'col' => 12],
                    $custom(__('Registry search and manifest upload will be connected to AJAX after the import workflow is validated.', 'projectpress')),
                ]],
                ['label' => __('Analyse', 'projectpress'), 'icon' => 'fa-solid fa-list-check', 'description' => __('Inspect dependency declarations.', 'projectpress'), 'fields' => [$custom(__('Dependencies, development dependencies, optional packages and requested constraints will appear here.', 'projectpress'))]],
                ['label' => __('Retrieve', 'projectpress'), 'icon' => 'fa-solid fa-cloud-arrow-down', 'description' => __('Retrieve public package metadata.', 'projectpress'), 'fields' => [$custom(__('Package metadata and exact versions will be retrieved from the selected registry.', 'projectpress'))]],
                ['label' => __('Match', 'projectpress'), 'icon' => 'fa-solid fa-code-compare', 'description' => __('Compare against the global catalogue.', 'projectpress'), 'fields' => [$custom(__('Verified existing components, new versions, new components and ambiguous matches will be shown here.', 'projectpress'))]],
                ['label' => __('Review', 'projectpress'), 'icon' => 'fa-solid fa-clipboard-check', 'description' => __('Approve proposed changes.', 'projectpress'), 'fields' => [$custom(__('Review licensing, usage rights and each proposed action before importing.', 'projectpress'))]],
                ['label' => __('Import', 'projectpress'), 'icon' => 'fa-solid fa-file-import', 'description' => __('Process approved changes.', 'projectpress'), 'fields' => [$custom(__('Batch import and project assignment remain disabled until identity and entitlement checks are complete.', 'projectpress'))]],
                ['label' => __('Results', 'projectpress'), 'icon' => 'fa-solid fa-circle-check', 'description' => __('Review import outcomes.', 'projectpress'), 'fields' => [$custom(__('Created, existing, skipped, failed and review-required records will be summarised here.', 'projectpress'))]],
            ],
        ]);
    }
}
