<?php
/**
 * GitHub plugin admin manager.
 *
 * @package ProjectPress\Includes\Plugins\GitHub\Admin
 */

namespace ProjectPress\Includes\Plugins\GitHub\Admin;

use ProjectPress\Admin\Manager\Manager;
use ProjectPress\Assets\Assets;

if (!defined("ABSPATH")) {
    exit;
}

class GitHubManager extends Manager {
    private array $tabs = [
        "overview" => "Overview",
        "repositories" => "Repositories",
        "issues" => "Issues",
        "milestones" => "Milestones",
        "pull-requests" => "Pull Requests",
        "actions" => "GitHub Actions",
        "releases" => "Releases",
    ];

    public function render(): void {
        $tab = sanitize_key(wp_unslash($_GET["tab"] ?? "overview"));
        if (!array_key_exists($tab, $this->tabs)) {
            $tab = "overview";
        }
        if (!current_user_can("manage_options") && !current_user_can("projectpress_admin_view")) {
            wp_die(esc_html__("You do not have permission to view GitHub integration.", "projectpress"));
        }

        $this->header();
        ?>
        <div class="projectpress-github-panel">
        <?php
        $this->render_tabs($tab);
        $this->render_tab_content($tab);
        ?>
        </div>
        <?php
        $this->footer();
    }

    public function register_assets(Assets $assets): void {
        $assets->register_group("github", [
            "styles" => [],
            "scripts" => [
                [
                    "handle" => "projectpress-github-plugin-admin",
                    "src" => PROJECTPRESS_PLUGINS_URL . "/GitHub/Assets/dist/js/admin.plugins.github.js",
                    "deps" => ["projectpress-bootstrap", "projectpress-admin-ui"],
                    "in_footer" => true,
                ],
            ],
        ]);
    }

    protected function render_tabs(string $active): void {
        ?>
        <nav class="nav nav-tabs flex-nowrap overflow-auto mb-4" aria-label="<?php esc_attr_e("GitHub sections", "projectpress"); ?>">
        <?php
        foreach ($this->tabs as $tab => $label) {
            $url = admin_url("admin.php?page=projectpress-github&tab=" . rawurlencode($tab));
            ?>
            <a class="nav-link <?php echo $tab === $active ? "active" : ""; ?>" href="<?php echo esc_url($url); ?>">
                <?php echo esc_html__($label, "projectpress"); ?>
            </a>
            <?php
        }
        ?>
        </nav>
        <?php
    }

    private function render_tab_content(string $tab): void {
        $settings = \ProjectPress\Includes\Settings\Settings::get_group("github", []) ?? [];
        if (empty($settings["github_integration_enabled"])) {
            ?>
            <div class="card border-0 shadow-sm">
                <div class="card-body p-4">
                    <h2 class="h5 mb-2"><?php esc_html_e("GitHub integration is disabled", "projectpress"); ?></h2>
                    <p class="text-secondary mb-3"><?php esc_html_e("Enable GitHub integration in ProjectPress plugin settings before connecting repositories.", "projectpress"); ?></p>
                    <a class="btn btn-primary" href="<?php echo esc_url(admin_url("admin.php?page=projectpress&group=settings&tab=plugins")); ?>">
                        <?php esc_html_e("Open Plugin Settings", "projectpress"); ?>
                    </a>
                </div>
            </div>
            <?php
            return;
        }

        switch ($tab) {
            case "overview":
                (new Overview())->render();
                break;
            case "repositories":
                (new Repositories())->render();
                break;
            case "issues":
                (new Issues())->render();
                break;
            case "milestones":
                (new Milestones())->render();
                break;
            case "pull-requests":
                (new PullRequests())->render();
                break;
            case "actions":
                (new Actions())->render();
                break;
            case "releases":
                (new Releases())->render();
                break;
        }
    }

    protected function repository_selection(): array {
        $settings = \ProjectPress\Includes\Settings\Settings::get_group("github", []) ?? [];
        $owner = sanitize_text_field(wp_unslash($_GET["owner"] ?? (string) ($settings["github_default_owner"] ?? "")));
        $repository = sanitize_text_field(wp_unslash($_GET["repository"] ?? ""));
        return [$owner, $repository];
    }

    protected function render_repository_required_card(string $tab_label): void {
        ?>
        <div class="card border-0 shadow-sm">
            <div class="card-body p-4">
                <h2 class="h5 mb-2"><?php echo esc_html($tab_label); ?></h2>
                <p class="text-secondary mb-0"><?php esc_html_e("Select a repository from the Repositories tab before viewing this information.", "projectpress"); ?></p>
            </div>
        </div>
        <?php
    }

}
