<?php
/**
 * Reports dashboard UI for the ProjectPress plugin.
 *
 * @package ProjectPress\Admin\Manager\Reports
 */
//prettier-ignore
namespace ProjectPress\Admin\Manager\Reports;

use ProjectPress\Includes\Analytics\Analytics;

if (!defined("ABSPATH")) {
    exit();
}

final class ReportsDashboard extends ReportsManager {
    /**
     * Render the reports page content.
     *
     * @return void
     */
    public function render_page_content(): void {
        $this->header();
        $login_summary = Analytics::get_summary(["event" => "user_login"]);
        $signup_summary = Analytics::get_summary(["event" => "user_register"]);
        $view_summary = Analytics::get_summary(["event" => "page_view"]);
        ?>
		<div class="projectpress-reports-panel">
			<div class="row g-4">
				<div class="col-md-6 col-xl-3">
					<div class="card shadow-sm h-100">
						<div class="card-body">
							<h2 class="h6 text-muted"><?php esc_html_e("Logins", "projectpress"); ?></h2>
							<p class="display-6 mb-0"><?php echo esc_html((string) ($login_summary["count"] ?? 0)); ?></p>
						</div>
					</div>
				</div>
				<div class="col-md-6 col-xl-3">
					<div class="card shadow-sm h-100">
						<div class="card-body">
							<h2 class="h6 text-muted"><?php esc_html_e("Registrations", "projectpress"); ?></h2>
							<p class="display-6 mb-0"><?php echo esc_html((string) ($signup_summary["count"] ?? 0)); ?></p>
						</div>
					</div>
				</div>
				<div class="col-md-6 col-xl-3">
					<div class="card shadow-sm h-100">
						<div class="card-body">
							<h2 class="h6 text-muted"><?php esc_html_e("Page views", "projectpress"); ?></h2>
							<p class="display-6 mb-0"><?php echo esc_html((string) ($view_summary["count"] ?? 0)); ?></p>
						</div>
					</div>
				</div>
				<div class="col-md-6 col-xl-3">
					<div class="card shadow-sm h-100">
						<div class="card-body">
							<h2 class="h6 text-muted"><?php esc_html_e("Last activity", "projectpress"); ?></h2>
							<p class="display-6 mb-0">
								<?php echo esc_html(
									$login_summary["last_seen"] ??
										($signup_summary["last_seen"] ?? ($view_summary["last_seen"] ?? __("No activity yet", "projectpress"))),
								); ?>
							</p>
						</div>
					</div>
				</div>
			</div>
		</div>
		<?php $this->footer();
    }
}
