<?php
/**
 * ProjectPress data and retention tools.
 *
 * @package ProjectPress
 * @subpackage Admin/Manager/Tools
 * @since 1.0.0
 */
//prettier-ignore
namespace ProjectPress\Admin\Manager\Tools;

use ProjectPress\Assets\Assets;

if (!defined("ABSPATH")) {
    exit();
}

final class Data extends ToolsManager {
    /**
     * Constructor.
     * Initialize the data tools manager.
     * 
     * @return void
     * @since 1.0.0
     */
    public function __construct() {
        parent::__construct(false);
    }
    /**
     * Render the page content.
     *
     * @return void
     * @since 1.0.0
     */
    public function render_page_content(): void {
        ?>
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-transparent border-bottom py-3">
                <div class="d-flex align-items-center gap-3">
                    <span class="d-inline-flex align-items-center justify-content-center rounded-3 bg-primary-subtle text-primary p-3">
                        <?php echo \ProjectPress\Includes\Plugins\FontAwesome\Includes\Functions\Helpers\FAHelper::icon("database"); ?>
                    </span>
                    <div>
                        <h2 class="h5 mb-1"><?php esc_html_e("Data & Retention", "projectpress"); ?></h2>
                        <p class="text-secondary mb-0"><?php esc_html_e("Review the current ProjectPress data lifecycle safeguards.", "projectpress"); ?></p>
                    </div>
                </div>
            </div>
            <div class="card-body p-0">
                <table class="form-table table align-middle mb-0" role="presentation">
                    <tbody>
                        <tr>
                            <th scope="row"><?php esc_html_e("Automatic Cleanup", "projectpress"); ?></th>
                            <td><span class="text-secondary"><?php esc_html_e("No automatic retention cleanup is implemented. ProjectPress data is preserved.", "projectpress"); ?></span></td>
                        </tr>
                        <tr>
                            <th scope="row"><?php esc_html_e("Retention Periods", "projectpress"); ?></th>
                            <td><span class="text-secondary"><?php esc_html_e("No retention periods are currently applied.", "projectpress"); ?></span></td>
                        </tr>
                        <tr>
                            <th scope="row"><?php esc_html_e("Uninstall Deletion", "projectpress"); ?></th>
                            <td><span class="text-secondary"><?php esc_html_e("Uninstall deletion is not offered until a verified retention policy consumer exists.", "projectpress"); ?></span></td>
                        </tr>
                        <tr>
                            <th scope="row"><?php esc_html_e("Database Lifecycle", "projectpress"); ?></th>
                            <td><span class="text-secondary"><?php esc_html_e("Tables are created, updated, and repaired through the General tools page.", "projectpress"); ?></span></td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
        <?php
    }
    /**
     * Register the assets for the page.
     *
     * @param Assets $assets The assets manager instance.
     * @return void
     * @since 1.0.0
     */
    public function register_assets(Assets $assets): void {
        $this->register_page_assets($assets, ["projectpress"], "tools");
    }
}
