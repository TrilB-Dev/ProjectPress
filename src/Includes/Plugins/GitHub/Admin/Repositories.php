<?php
//prettier-ignore
namespace ProjectPress\Includes\Plugins\GitHub\Admin;

use ProjectPress\Includes\Plugins\GitHub\API\GitHubAPI;

if (!defined("ABSPATH")) {
    exit();
}

final class Repositories extends GitHubManager {
    public function render(): void {
        $result = (new GitHubAPI())->repositories();
        ?>
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-transparent border-bottom py-3">
                <h2 class="h4 mb-0"><?php esc_html_e("Repositories", "projectpress"); ?></h2>
            </div>
            <div class="card-body p-4">
        <?php
        if (is_wp_error($result)) {
            ?>
            <div class="alert alert-danger mb-0"><?php echo esc_html($result->get_error_message()); ?></div>
            </div>
        </div>
            <?php
            return;
        }
        if (empty($result)) {
            ?>
            <p class="text-secondary mb-0"><?php esc_html_e("No accessible repositories were found.", "projectpress"); ?></p>
            <?php
        } else {
            ?>
            <div class="list-group">
            <?php
            foreach ($result as $repository) {
                $full_name = (string) ($repository["full_name"] ?? "");
                $owner = (string) (is_array($repository["owner"] ?? null) ? ($repository["owner"]["login"] ?? "") : "");
                if ("" === $owner && str_contains($full_name, "/")) {
                    [$owner] = explode("/", $full_name, 2);
                }
                $repository_name = (string) ($repository["name"] ?? "");
                if ("" === $repository_name && str_contains($full_name, "/")) {
                    [, $repository_name] = explode("/", $full_name, 2);
                }
                $url = admin_url("admin.php?page=projectpress-github&tab=issues&owner=" . rawurlencode($owner) . "&repository=" . rawurlencode($repository_name));
                ?>
                <a class="list-group-item list-group-item-action d-flex justify-content-between align-items-center" href="<?php echo esc_url($url); ?>">
                    <span>
                        <strong><?php echo esc_html($full_name); ?></strong>
                        <small class="d-block text-secondary">
                            <?php echo esc_html(!empty($repository["private"]) ? __("Private repository", "projectpress") : __("Public repository", "projectpress")); ?>
                        </small>
                    </span>
                    <span class="dashicons dashicons-arrow-right-alt2"></span>
                </a>
                <?php
            }
            ?>
            </div>
            <?php
        }
        ?>
            </div>
        </div>
        <?php
    }
}
