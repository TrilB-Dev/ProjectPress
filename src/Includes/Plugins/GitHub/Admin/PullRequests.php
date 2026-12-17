<?php
//prettier-ignore
namespace ProjectPress\Includes\Plugins\GitHub\Admin;

use ProjectPress\Includes\Plugins\GitHub\API\GitHubAPI;

if (!defined("ABSPATH")) {
    exit();
}

final class PullRequests extends GitHubManager {
    public function render(): void {
        [$owner, $repository] = $this->repository_selection();
        if ("" === $owner || "" === $repository) {
            $this->render_repository_required_card("Pull Requests");
            return;
        }
        $result = (new GitHubAPI())->pull_requests($owner, $repository);
        ?>
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-transparent border-bottom py-3">
                <h2 class="h4 mb-0"><?php esc_html_e("Pull Requests", "projectpress"); ?></h2>
            </div>
            <div class="card-body p-4">
                <?php if (is_wp_error($result)) : ?>
                    <div class="alert alert-danger mb-0"><?php echo esc_html($result->get_error_message()); ?></div>
                <?php elseif (empty($result)) : ?>
                    <p class="text-secondary mb-0"><?php esc_html_e("No pull requests were found.", "projectpress"); ?></p>
                <?php else : ?>
                    <div class="table-responsive">
                        <table class="table table-striped align-middle mb-0">
                            <thead><tr><th><?php esc_html_e("Pull Request", "projectpress"); ?></th><th><?php esc_html_e("State", "projectpress"); ?></th><th><?php esc_html_e("Link", "projectpress"); ?></th></tr></thead>
                            <tbody>
                                <?php foreach ($result as $item) : ?>
                                    <tr>
                                        <td>#<?php echo absint($item["number"]); ?> <?php echo esc_html($item["title"]); ?></td>
                                        <td><?php echo esc_html($item["state"]); ?></td>
                                        <td><?php if (!empty($item["html_url"])) : ?><a href="<?php echo esc_url($item["html_url"]); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e("View", "projectpress"); ?></a><?php endif; ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>
        <?php
    }
}
