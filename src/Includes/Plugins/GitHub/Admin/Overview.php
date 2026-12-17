<?php
//prettier-ignore
namespace ProjectPress\Includes\Plugins\GitHub\Admin;

use ProjectPress\Includes\Plugins\GitHub\API\GitHubAPI;
use ProjectPress\Includes\Settings\Settings;

if (!defined("ABSPATH")) {
    exit();
}

final class Overview extends GitHubManager {
    public function render(): void {
        $settings = Settings::get_group("github", []) ?? [];
        $result = (new GitHubAPI())->test_connection();
        ?>
        <div class="row g-4">
            <div class="col-12 col-xl-8">
                <div class="card border-0 shadow-sm h-100">
                    <div class="card-body p-4">
                        <h2 class="h4 mb-3"><?php esc_html_e("Connection Overview", "projectpress"); ?></h2>
                        <?php if (is_wp_error($result)) : ?>
                            <div class="alert alert-danger mb-0"><?php echo esc_html($result->get_error_message()); ?></div>
                        <?php else : ?>
                            <p class="mb-2">
                                <strong><?php esc_html_e("Authenticated account:", "projectpress"); ?></strong>
                                <?php echo esc_html($result["login"]); ?>
                            </p>
                            <p class="text-secondary mb-0"><?php esc_html_e("GitHub connection is active.", "projectpress"); ?></p>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            <div class="col-12 col-xl-4">
                <div class="card border-0 shadow-sm h-100">
                    <div class="card-body p-4">
                        <h2 class="h5 mb-3"><?php esc_html_e("Integration Settings", "projectpress"); ?></h2>
                        <dl class="mb-0">
                            <dt><?php esc_html_e("Sync mode", "projectpress"); ?></dt>
                            <dd><?php echo esc_html(ucwords(str_replace("_", " ", (string) ($settings["github_sync_mode"] ?? "manual")))); ?></dd>
                            <dt><?php esc_html_e("Default owner", "projectpress"); ?></dt>
                            <dd><?php echo esc_html((string) ($settings["github_default_owner"] ?? "")); ?></dd>
                        </dl>
                    </div>
                </div>
            </div>
        </div>
        <?php
    }
}
