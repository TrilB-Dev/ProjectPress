<?php
/** Seven-step SBOM import wizard; AJAX controls attach to WizardHelper panels. */
namespace ProjectPress\Admin\Manager\Projects;
use ProjectPress\Includes\Functions\Helpers\WizardHelper;
if (!defined('ABSPATH')) { exit; }
final class ComponentImportWizard {
    public static function render(): void {
        $notice = static function (string $message): array {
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
                        'registry' => __('Package Registry', 'projectpress'), 'manifest' => __('Upload Manifest', 'projectpress'),
                        'url' => __('Package URL', 'projectpress'), 'project' => __('Project Dependencies', 'projectpress'),
                        'vendor' => __('Other Vendor', 'projectpress'),
                    ]]],
                    ['name' => 'registry', 'label' => __('Registry', 'projectpress'), 'type' => 'bootstrap_select', 'col' => 6, 'config' => ['data' => ['npm' => 'npmjs', 'packagist' => 'Packagist / Composer']]],
                    ['name' => 'package_query', 'label' => __('Package Search', 'projectpress'), 'type' => 'text', 'col' => 6, 'config' => ['placeholder' => 'bootstrap or monolog/monolog']],
                    ['name' => 'package_url', 'label' => __('Package URL', 'projectpress'), 'type' => 'url', 'col' => 12],
                    $notice(__('For multi-package imports, choose a package.json, package-lock.json, composer.json or composer.lock manifest below.', 'projectpress')),
                ]],
                ['label' => __('Analyse', 'projectpress'), 'icon' => 'fa-solid fa-list-check', 'description' => __('Inspect dependency declarations.', 'projectpress'), 'fields' => [$notice(__('After uploading, package counts and unresolved constraints appear below.', 'projectpress'))]],
                ['label' => __('Retrieve', 'projectpress'), 'icon' => 'fa-solid fa-cloud-arrow-down', 'description' => __('Retrieve public package metadata.', 'projectpress'), 'fields' => [$notice(__('Approved exact versions are fetched from public registries during processing.', 'projectpress'))]],
                ['label' => __('Match', 'projectpress'), 'icon' => 'fa-solid fa-code-compare', 'description' => __('Compare against the global catalogue.', 'projectpress'), 'fields' => [$notice(__('Canonical identity and version checks run server-side before creating records.', 'projectpress'))]],
                ['label' => __('Review', 'projectpress'), 'icon' => 'fa-solid fa-clipboard-check', 'description' => __('Approve proposed changes.', 'projectpress'), 'fields' => [$notice(__('Review all packages and exact versions. Approval does not grant project entitlements.', 'projectpress'))]],
                ['label' => __('Import', 'projectpress'), 'icon' => 'fa-solid fa-file-import', 'description' => __('Process approved changes.', 'projectpress'), 'fields' => [$notice(__('Approved packages are processed in resumable AJAX batches. No packages are installed.', 'projectpress'))]],
                ['label' => __('Results', 'projectpress'), 'icon' => 'fa-solid fa-circle-check', 'description' => __('Review import outcomes.', 'projectpress'), 'fields' => [$notice(__('Completed, existing, failed and unresolved items are reported separately.', 'projectpress'))]],
            ],
        ]);
    }
}
