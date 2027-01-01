<?php
/**
 * SBOM import integration loaded by Composer's files autoloader.
 * Uses existing WizardHelper and Component Library rather than a parallel page.
 */
if (!defined('ABSPATH')) { return; }

add_action('admin_init', static function (): void {
    \ProjectPress\Includes\Project\Composition\Import\ImportBootstrap::register();
});

$pp_sbom_import_is_library = static function (): bool {
    if (!is_admin()) { return false; }
    $page = sanitize_key((string) wp_unslash($_GET['page'] ?? ''));
    $group = sanitize_key((string) wp_unslash($_GET['group'] ?? ''));
    $tab = sanitize_key((string) wp_unslash($_GET['tab'] ?? ''));
    return $page === 'projectpress' && $group === 'project-manager' && $tab === 'components';
};

add_action('admin_enqueue_scripts', static function () use ($pp_sbom_import_is_library): void {
    if (!$pp_sbom_import_is_library()) { return; }
    if (!current_user_can('manage_options') && !current_user_can('projectpress_projects_edit_others')) { return; }
    wp_enqueue_script(
        'projectpress-admin-component-import',
        PROJECTPRESS_ASSETS_URL . '/js/admin.component-import.js',
        ['projectpress-bootstrap', 'projectpress-admin-wizard'],
        PROJECTPRESS_VERSION,
        true
    );
    wp_add_inline_script(
        'projectpress-admin-component-import',
        'window.ProjectPressSbomImport=' . wp_json_encode([
            'ajaxUrl' => admin_url('admin-ajax.php'),
            'nonce' => wp_create_nonce('projectpress_sbom_import'),
        ]) . ';',
        'before'
    );
});

add_action('admin_footer', static function () use ($pp_sbom_import_is_library): void {
    if (!$pp_sbom_import_is_library()) { return; }
    if (!current_user_can('manage_options') && !current_user_can('projectpress_projects_edit_others')) { return; }
    \ProjectPress\Admin\Manager\Projects\ComponentImportWizard::render();
});
