<?php
/**
 * Dashboard main UI for the ProjectPress plugin.
 *
 * @package ProjectPress\Admin\Manager\Dashboard
 */
namespace ProjectPress\Admin\Manager\Dashboard;

if (!defined("ABSPATH")) {
    exit();
}

final class DashboardMain extends DashboardManager {
    /**
     * Render the dashboard UI content.
     *
     * @return void
     */
    public function render_page_content(): void {
        $general = \ProjectPress\Includes\Settings\Settings::get_group("general", []);
        $this->header(\ProjectPress\Includes\Settings\Settings::get_string("root_name", "ProjectPress"));
        echo '<div class="projectpress-dashboard-panel">';
        echo '<p class="text-secondary">' . esc_html((string) ($general["root_description"] ?? "")) . '</p>';
        if (!empty(\ProjectPress\Includes\Settings\Settings::get_group("layout", [])["dashboard_show_summary"])) {
            $this->render_summary();
        }
        $this->render_cards();
        echo "</div>";
        $this->footer();
    }

    /**
     * Render the key ProjectPress overview metrics for users, groups, and roles.
     *
     * @return void
     */
    protected function render_summary(): void {
        $total_users = 0;
        $user_count = 0;
        $group_count = 0;
        $role_count = 0;
        $cards = [
            [
                "label" => __("Users", "projectpress"),
                "value" => $user_count,
                "url" => admin_url("users.php"),
                "description" => __("Total WordPress users managed by the site.", "projectpress"),
                "icon" => "dashicons-admin-users",
            ],
            [
                "label" => __("Groups", "projectpress"),
                "value" => $group_count,
                "url" => admin_url("admin.php?page=projectpress&group=user-management&tab=user-groups"),
                "description" => __("Configured ProjectPress membership groups.", "projectpress"),
                "icon" => "dashicons-groups",
            ],
            [
                "label" => __("Roles", "projectpress"),
                "value" => $role_count,
                "url" => admin_url("admin.php?page=projectpress&group=user-management&tab=user-roles"),
                "description" => __("Available WordPress roles in the ProjectPress role layer.", "projectpress"),
                "icon" => "dashicons-shield",
            ],
            [
                "label" => __("Max per user", "projectpress"),
                "value" => $max_roles,
                "url" => admin_url("admin.php?page=projectpress&group=settings&tab=access"),
                "description" => __("Maximum linked roles allowed on one account.", "projectpress"),
                "icon" => "dashicons-admin-network",
            ],
        ];
        ?>
		<section class="mb-4" aria-labelledby="projectpress-dashboard-summary">
			<div class="d-flex justify-content-between align-items-center mb-3">
				<h2 id="projectpress-dashboard-summary" class="h5 mb-0"><?php esc_html_e(
        "ProjectPress overview",
        "projectpress",
    ); ?></h2>
				<span class="small text-secondary"><?php esc_html_e("Frontend user management health", "projectpress"); ?></span>
			</div>
			<div class="row g-3">
				<?php foreach ($cards as $card): ?>
					<div class="col-md-6 col-xl-3">
						<a class="projectpress-summary-card h-100 d-flex flex-column gap-1" href="<?php echo esc_url($card["url"] ?? ""); ?>">
							<span class="projectpress-summary-icon dashicons <?php echo esc_attr(
           $card["icon"] ?? "dashicons-admin-generic",
       ); ?>" aria-hidden="true"></span>
							<span class="text-uppercase small fw-semibold text-secondary"><?php echo esc_html(
           $card["label"] ?? __("Metric", "projectpress"),
       ); ?></span>
							<strong class="h4 mb-0"><?php echo esc_html((string) ($card["value"] ?? 0)); ?></strong>
							<span class="small text-secondary"><?php echo esc_html($card["description"] ?? ""); ?></span>
						</a>
					</div>
				<?php endforeach; ?>
			</div>
		</section>
		<?php
    }

    /**
     * Render quick actions for the ProjectPress portal configuration.
     *
     * @return void
     */
    protected function render_cards(): void {
        $cards = [
            [
                "title" => __("User groups", "projectpress"),
                "description" => __(
                    "Create and manage membership groups for access control and portal segmentation.",
                    "projectpress",
                ),
                "icon" => "dashicons-groups",
                "url" => admin_url("admin.php?page=projectpress&group=user-management&tab=user-groups"),
                "priority" => 10,
            ],
            [
                "title" => __("User roles", "projectpress"),
                "description" => __(
                    "Adjust role combinations and ensure users stay within the configured maximum role count.",
                    "projectpress",
                ),
                "icon" => "dashicons-shield",
                "url" => admin_url("admin.php?page=projectpress&group=user-management&tab=user-roles"),
                "priority" => 20,
            ],
            [
                "title" => __("Login", "projectpress"),
                "description" => __(
                    "Review and manage the frontend login experience and authentication flow.",
                    "projectpress",
                ),
                "icon" => "dashicons-admin-network",
                "url" => admin_url("admin.php?page=projectpress&group=user-management&tab=user-login"),
                "priority" => 30,
            ],
            [
                "title" => __("Registration", "projectpress"),
                "description" => __(
                    "Configure the custom ProjectPress registration and activation workflow.",
                    "projectpress",
                ),
                "icon" => "dashicons-plus-alt",
                "url" => admin_url("admin.php?page=projectpress&group=user-management&tab=user-registration"),
                "priority" => 40,
            ],
            [
                "title" => __("Profile", "projectpress"),
                "description" => __(
                    "Review the frontend account profile experience and user details management.",
                    "projectpress",
                ),
                "icon" => "dashicons-id",
                "url" => admin_url("admin.php?page=projectpress&group=user-management&tab=user-profile"),
                "priority" => 50,
            ],
            [
                "title" => __("Access settings", "projectpress"),
                "description" => __(
                    "Update portal-wide security, access restrictions, and default member controls.",
                    "projectpress",
                ),
                "icon" => "dashicons-lock",
                "url" => admin_url("admin.php?page=projectpress&group=settings&tab=access"),
                "priority" => 60,
            ],
        ];

        usort(
            $cards,
            static fn(array $left, array $right): int => (int) ($left["priority"] ?? 100) <=>
                (int) ($right["priority"] ?? 100),
        );
        ?>
		<section aria-labelledby="projectpress-dashboard-cards">
			<div class="d-flex justify-content-between align-items-center mb-3">
				<h2 id="projectpress-dashboard-cards" class="h5 mb-0"><?php esc_html_e("Quick actions", "projectpress"); ?></h2>
				<span class="small text-secondary"><?php esc_html_e("Manage the core access experience", "projectpress"); ?></span>
			</div>
			<div class="row g-3">
				<?php foreach ($cards as $card): ?>
					<div class="col-md-6 col-xl-4">
						<a class="projectpress-summary-card h-100 d-flex flex-column gap-1" href="<?php echo esc_url($card["url"] ?? ""); ?>">
							<span class="projectpress-summary-icon dashicons <?php echo esc_attr(
           $card["icon"] ?? "dashicons-admin-generic",
       ); ?>" aria-hidden="true"></span>
							<span class="fw-semibold text-body"><?php echo esc_html($card["title"] ?? __("Action", "projectpress")); ?></span>
							<span class="small text-secondary"><?php echo esc_html($card["description"] ?? ""); ?></span>
						</a>
					</div>
				<?php endforeach; ?>
			</div>
		</section>
		<?php
    }
}
