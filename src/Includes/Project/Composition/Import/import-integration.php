<?php
/** SBOM import integration loaded by Composer's files autoloader. */
if (!defined('ABSPATH')) { return; }
\ProjectPress\Includes\Project\Composition\Import\SBOMTables::register();
\ProjectPress\Includes\Project\Composition\Import\SPDXPluginIntegration::register();
add_action('admin_init', static function (): void {
    \ProjectPress\Includes\Project\Composition\Import\ImportBootstrap::register();
});
$pp_sbom_import_is_library = static function (): bool {
    if (!is_admin()) { return false; }
    return sanitize_key((string) wp_unslash($_GET['page'] ?? '')) === 'projectpress'
        && sanitize_key((string) wp_unslash($_GET['group'] ?? '')) === 'project-manager'
        && sanitize_key((string) wp_unslash($_GET['tab'] ?? '')) === 'components';
};
add_action('admin_enqueue_scripts', static function () use ($pp_sbom_import_is_library): void {
    if (!$pp_sbom_import_is_library()) { return; }
    if (!current_user_can('manage_options') && !current_user_can('projectpress_projects_edit_others')) { return; }
    wp_enqueue_script('projectpress-admin-component-import', PROJECTPRESS_ASSETS_URL . '/js/admin.component-import.js', ['projectpress-bootstrap', 'projectpress-admin-wizard'], PROJECTPRESS_VERSION, true);
    wp_add_inline_script('projectpress-admin-component-import', 'window.ProjectPressSbomImport=' . wp_json_encode([
        'ajaxUrl' => admin_url('admin-ajax.php'), 'nonce' => wp_create_nonce('projectpress_sbom_import'),
    ]) . ';', 'before');
    wp_enqueue_script('projectpress-admin-component-manifest', PROJECTPRESS_ASSETS_URL . '/js/admin.component-manifest.js', ['projectpress-admin-component-import'], PROJECTPRESS_VERSION, true);
    wp_enqueue_script('projectpress-admin-component-manifest-retry', PROJECTPRESS_ASSETS_URL . '/js/admin.component-manifest-retry.js', ['projectpress-admin-component-manifest'], PROJECTPRESS_VERSION, true);
    wp_enqueue_script('projectpress-admin-component-manifest-results', PROJECTPRESS_ASSETS_URL . '/js/admin.component-manifest-results.js', ['projectpress-admin-component-manifest'], PROJECTPRESS_VERSION, true);
    wp_enqueue_script('projectpress-admin-import-history-filters', PROJECTPRESS_ASSETS_URL . '/js/admin.component-import-history-filters.js', ['projectpress-admin-component-import'], PROJECTPRESS_VERSION, true);
    wp_enqueue_script('projectpress-admin-import-history-retry', PROJECTPRESS_ASSETS_URL . '/js/admin.component-import-history-retry.js', ['projectpress-admin-component-manifest-retry'], PROJECTPRESS_VERSION, true);
    if (current_user_can('manage_options')) {
        wp_enqueue_script('projectpress-admin-component-entitlements', PROJECTPRESS_ASSETS_URL . '/js/admin.component-entitlements.js', ['projectpress-admin-component-import', 'projectpress-bootstrap'], PROJECTPRESS_VERSION, true);
        wp_enqueue_script('projectpress-admin-commercial-views', PROJECTPRESS_ASSETS_URL . '/js/admin.component-commercial-views.js', ['projectpress-admin-component-entitlements'], PROJECTPRESS_VERSION, true);
        wp_enqueue_script('projectpress-admin-vendor-test', PROJECTPRESS_ASSETS_URL . '/js/admin.component-vendor-test.js', ['projectpress-admin-component-import'], PROJECTPRESS_VERSION, true);
        wp_enqueue_script('projectpress-admin-spdx-export', PROJECTPRESS_ASSETS_URL . '/js/admin.component-spdx-export.js', ['projectpress-admin-component-import', 'projectpress-bootstrap'], PROJECTPRESS_VERSION, true);
    }
});
add_action('admin_footer', static function () use ($pp_sbom_import_is_library): void {
    if (!$pp_sbom_import_is_library()) { return; }
    if (!current_user_can('manage_options') && !current_user_can('projectpress_projects_edit_others')) { return; }
    \ProjectPress\Admin\Manager\Projects\ComponentImportWizard::render();
    \ProjectPress\Admin\Manager\Projects\ComponentImportHistoryModal::render();
    if (current_user_can('manage_options')) {
        \ProjectPress\Admin\Manager\Projects\ComponentVendorModal::render();
        \ProjectPress\Admin\Manager\Projects\ComponentIdentityMigrationModal::render();
    }
    ?>
    <script>
    document.addEventListener('DOMContentLoaded', function () {
        if (document.querySelector('[data-projectpress-import-history-launch]')) return;
        var modal = document.getElementById('projectpress-sbom-import-history');
        if (!modal) return;
        var button = document.createElement('button');
        button.type = 'button'; button.className = 'btn btn-outline-secondary ms-2';
        button.setAttribute('data-projectpress-import-history-launch', '1');
        button.textContent = <?php echo wp_json_encode(__('Import History', 'projectpress')); ?>;
        button.addEventListener('click', function () {
            if (window.bootstrap && window.bootstrap.Modal) window.bootstrap.Modal.getOrCreateInstance(modal).show();
        });
        var heading = document.querySelector('h1, .page-title, .component-library-header');
        if (heading) heading.insertAdjacentElement('afterend', button);
    });
    </script>
    <?php
});
