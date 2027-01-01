<?php
namespace ProjectPress\Admin\Manager\Projects;

use ProjectPress\Includes\Project\Composition\Import\ImportHistoryRepository;

if (!defined('ABSPATH')) { exit; }

final class ComponentImportHistoryModal {
    public static function render(): void {
        if (!current_user_can('manage_options') && !current_user_can('projectpress_projects_edit_others')) { return; }
        $repository = new ImportHistoryRepository();
        $jobs = $repository->recent(50);
        ?>
        <div class="modal fade" id="projectpress-sbom-import-history" tabindex="-1" aria-labelledby="projectpress-sbom-import-history-title" aria-hidden="true">
          <div class="modal-dialog modal-xl modal-dialog-scrollable"><div class="modal-content">
            <div class="modal-header"><h5 class="modal-title" id="projectpress-sbom-import-history-title"><?php esc_html_e('Component Import History', 'projectpress'); ?></h5><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="<?php esc_attr_e('Close', 'projectpress'); ?>"></button></div>
            <div class="modal-body">
              <div class="table-responsive"><table class="table table-striped table-hover align-middle">
                <thead><tr><th><?php esc_html_e('Job', 'projectpress'); ?></th><th><?php esc_html_e('Source', 'projectpress'); ?></th><th><?php esc_html_e('Project', 'projectpress'); ?></th><th><?php esc_html_e('Status', 'projectpress'); ?></th><th><?php esc_html_e('Started (UTC)', 'projectpress'); ?></th><th><?php esc_html_e('Updated (UTC)', 'projectpress'); ?></th><th><?php esc_html_e('Items', 'projectpress'); ?></th></tr></thead>
                <tbody>
                <?php foreach ($jobs as $job): ?>
                  <tr><td><code><?php echo esc_html((string) $job['job_uuid']); ?></code></td><td><?php echo esc_html((string) $job['source_type']); ?></td><td><?php echo esc_html((string) ($job['project_id'] ?: __('Global', 'projectpress'))); ?></td><td><?php echo esc_html((string) $job['status']); ?></td><td><?php echo esc_html((string) $job['created_at']); ?></td><td><?php echo esc_html((string) $job['updated_at']); ?></td><td>
                  <details><summary><?php esc_html_e('View items', 'projectpress'); ?></summary><div class="table-responsive"><table class="table table-sm"><thead><tr><th><?php esc_html_e('Package', 'projectpress'); ?></th><th><?php esc_html_e('Version', 'projectpress'); ?></th><th><?php esc_html_e('Status', 'projectpress'); ?></th><th><?php esc_html_e('Result', 'projectpress'); ?></th></tr></thead><tbody>
                  <?php foreach ($repository->items((int) $job['id']) as $item): ?><tr><td><?php echo esc_html((string) $item['ecosystem'] . ':' . (string) $item['package_name']); ?></td><td><?php echo esc_html((string) ($item['exact_version'] ?? '')); ?></td><td><?php echo esc_html((string) $item['status']); ?></td><td><?php echo esc_html((string) ($item['result_message'] ?? '')); ?></td></tr><?php endforeach; ?>
                  </tbody></table></div></details></td></tr>
                <?php endforeach; ?>
                <?php if (!$jobs): ?><tr><td colspan="7" class="text-muted text-center"><?php esc_html_e('No persisted import jobs found.', 'projectpress'); ?></td></tr><?php endif; ?>
                </tbody></table></div>
            </div><div class="modal-footer"><button type="button" class="btn btn-secondary" data-bs-dismiss="modal"><?php esc_html_e('Close', 'projectpress'); ?></button></div>
          </div></div>
        </div>
        <script>
        document.addEventListener('DOMContentLoaded', function () {
          var modal = document.getElementById('projectpress-sbom-import-history');
          if (!modal || !window.bootstrap || !window.bootstrap.Modal) return;
          var button = document.createElement('button');
          button.type = 'button'; button.className = 'btn btn-outline-secondary ms-2';
          button.textContent = <?php echo wp_json_encode(__('Import History', 'projectpress')); ?>;
          button.addEventListener('click', function () { window.bootstrap.Modal.getOrCreateInstance(modal).show(); });
          var importButton = document.querySelector('[data-bs-target="#projectpress-component-import-wizard"], [data-bs-target="#projectpress-sbom-import-wizard"]');
          if (importButton && importButton.parentElement) importButton.insertAdjacentElement('afterend', button);
        });
        </script>
        <?php
    }
}
