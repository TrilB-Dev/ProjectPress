<?php
/**
 * Project workspace Costs & Budgets page.
 *
 * @package ProjectPress
 * @subpackage Admin/Manager/Projects
 * @since 1.0.0
 */
//prettier-ignore
namespace ProjectPress\Admin\Manager\Projects;

use ProjectPress\Includes\Functions\Helpers\ChartJSHelper;
use ProjectPress\Includes\Functions\Helpers\FormFieldHelper;
use ProjectPress\Includes\Functions\Helpers\DataTablesHelper;
use ProjectPress\Includes\Project\Core\Project;
use ProjectPress\Includes\Project\Core\ProjectPermissions;
use ProjectPress\Includes\Project\Financial\FinancialRepository;
use ProjectPress\Includes\Project\Financial\FinancialService;
use ProjectPress\Includes\Project\Financial\FinancialCurrency;
use WP_Error;

if (!defined("ABSPATH")) {
	exit();
}

final class CostsBudgets {
	/**
	 * The financial service used to manage project costs and budgets.
	 *
	 * @var FinancialService
	 * @since 1.0.0
	 */
	private FinancialService $service;
	/**
	 * The project permissions used to determine access rights for editing costs and budgets.
	 * 
	 * @var ProjectPermissions
	 * @since 1.0.0
	 */
	private ProjectPermissions $permissions;
	/**
	 * Constructs the CostsBudgets instance.
	 *
	 * @param FinancialService|null $service The financial service instance.
	 * @param ProjectPermissions|null $permissions The project permissions instance.
	 * @since 1.0.0
	 */
	public function __construct(?FinancialService $service = null, ?ProjectPermissions $permissions = null) {
		$this->service = $service ?? new FinancialService(new FinancialRepository());
		$this->permissions = $permissions ?? new ProjectPermissions();
	}
	/**
	 * Renders the Costs & Budgets section for the given project.
	 *
	 * @param Project $project The project instance.
	 * @since 1.0.0
	 */
	public function render(Project $project): void {
		$project_id = $project->get_id();
		$financial = $this->service->get_for_project($project_id);
		$expenses = $this->service->get_expenses($project_id);
		$currency = $financial
			? FinancialCurrency::normalize($financial->get_currency(), FinancialCurrency::system())
			: FinancialCurrency::system();
		$budget = $financial ? $financial->get_budget() : null;
		$actual = $financial ? $financial->get_cost() : null;
		$remaining = $financial ? $financial->get_remaining_budget() : null;
		$used = $budget !== null && $budget > 0 && $actual !== null
			? ($actual / $budget) * 100
			: null;
		$can_edit = $this->permissions->can_edit($project);

		$category_totals = [];
		foreach ($expenses as $expense) {
			$data = $expense->to_array();
			$category = (string) ($data["category"] ?? "");
			if ($category === "") {
				$category = __("Uncategorised", "projectpress");
			}
			$category_totals[$category] = ($category_totals[$category] ?? 0) + $expense->get_amount();
		}
		arsort($category_totals);
		?>
		<section class="pp-costs" data-pp-costs>
			<header class="pp-costs-heading d-flex justify-content-between align-items-center flex-wrap gap-3 mb-3">
				<div>
					<h2 class="h4 mb-1"><?php esc_html_e("Costs & Budgets", "projectpress"); ?></h2>
					<p class="text-secondary mb-0"><?php esc_html_e("Manage project budgets, expenditure and financial records.", "projectpress"); ?></p>
				</div>
				<div class="d-flex gap-2">
					<?php if ($can_edit): ?>
						<?php echo FormFieldHelper::button(
							__("Add Expense", "projectpress"),
							[
								"type" => "button",
								"class" => "btn-primary",
								"data-bs-toggle" => "modal",
								"data-bs-target" => "#pp-cost-expense-modal",
							],
						); ?>
					<?php endif; ?>
					<?php echo FormFieldHelper::button(
						__("Export Expenses CSV", "projectpress"),
						[
							"type" => "button",
							"class" => "btn-outline-secondary",
							"data-cost-export" => true,
						],
					); ?>
				</div>
			</header>

			<div class="pp-cost-kpis">
				<?php foreach (
					[
						["Total Budget", $budget],
						["Actual Cost", $actual],
						["Remaining", $remaining],
						["Budget Used", $used === null ? null : number_format_i18n($used, 1) . "%"],
						["Invoiced", $financial ? $financial->get_invoiced_amount() : null],
					] as $index => $metric
				): ?>
					<div class="pp-cost-card">
						<span><?php echo esc_html($metric[0]); ?></span>
						<strong>
							<?php
							if ($metric[1] === null) {
								echo "&mdash;";
							} elseif ($index === 3) {
								echo esc_html((string) $metric[1]);
							} else {
								echo esc_html(self::money((int) $metric[1], $currency));
							}
							?>
						</strong>
						<?php if ($index === 3 && $used !== null): ?>
							<div class="progress mt-2" role="progressbar" aria-valuemin="0" aria-valuemax="100" aria-valuenow="<?php echo esc_attr((string) min(100, max(0, $used))); ?>">
								<div class="progress-bar" style="width:<?php echo esc_attr((string) min(100, max(0, $used))); ?>%"></div>
							</div>
						<?php endif; ?>
					</div>
				<?php endforeach; ?>
			</div>

			<div class="pp-cost-panels">
				<article class="pp-cost-panel">
					<h3><?php esc_html_e("Budget vs Actual", "projectpress"); ?></h3>
					<?php
					if ($financial) {
						self::chart(
							"bar",
							"pp-cost-budget-" . $project_id,
							[__("Budget", "projectpress"), __("Actual", "projectpress")],
							[$budget, $actual],
							$currency,
						);
					} else {
						self::empty();
					}
					?>
				</article>
				<article class="pp-cost-panel">
					<h3><?php esc_html_e("Expense Breakdown", "projectpress"); ?></h3>
					<?php
					if ($category_totals) {
						self::chart(
							"doughnut",
							"pp-cost-categories-" . $project_id,
							array_keys($category_totals),
							array_values($category_totals),
							$currency,
						);
					} else {
						self::empty();
					}
					?>
				</article>
			</div>

			<article class="pp-cost-panel mt-3">
				<div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
					<h3><?php esc_html_e("Expenses", "projectpress"); ?></h3>
				</div>
				<div class="table-responsive" data-cost-table>
					<?php
					$expense_rows = [];
					foreach ($expenses as $expense) {
						$row = $expense->to_array();
						$expense_rows[] = [
							"date" => esc_html((string) ($row["expense_date"] ?? "")),
							"description" => esc_html((string) ($row["description"] ?? "")),
							"category" => esc_html((string) ($row["category"] ?? "")),
							"amount" => esc_html(self::money($expense->get_amount(), $expense->get_currency())),
							"status" => '<span class="badge text-bg-light">' . esc_html(ucwords(str_replace("_", " ", $expense->get_status()))) . "</span>",
						];
					}
					echo DataTablesHelper::table(
						"projectpress-project-cost-expenses-table",
						[
							[
								"field" => "date", 
								"title" => __("Date", "projectpress"), 
								"defaultContent" => ""
							],
							[
								"field" => "description", 
								"title" => __("Description", "projectpress"), 
								"defaultContent" => ""
							],
							[
								"field" => "category", 
								"title" => __("Category", "projectpress"), 
								"defaultContent" => ""
							],
							[
								"field" => "amount", 
								"title" => __("Amount", "projectpress"), 
								"defaultContent" => ""
							],
							[
								"field" => "status", 
								"title" => __("Status", "projectpress"), 
								"escape" => false, 
								"defaultContent" => ""
							],
						],
						$expense_rows,
						[
							"class" => "table table-hover align-middle mb-0",
							"pageLength" => 25,
							"responsive" => true,
							"order" => [[0, "desc"]],
						],
					);
					?>
				</div>
				<?php if (!$expenses) self::empty(); ?>
			</article>
		</section>
		<?php
		if ($can_edit) {
			$this->expense_modal($project_id, $currency);
		}
	}
	/**
	 * Handles the saving of an expense for a project.
	 *
	 * @param int $project_id The ID of the project for which the expense is being saved.
	 * @return void
	 * @since 1.0.0
	 */
	public function handle_expense_save(): void {
		$project_id = isset($_POST["project_id"]) ? absint(wp_unslash($_POST["project_id"])) : 0;
		check_admin_referer("projectpress_cost_expense_save_" . $project_id);
		$project = $project_id
			? \ProjectPress\Includes\Project\ProjectManager::get_instance()->find($project_id)
			: null;
		if (!$project || !$this->permissions->can_edit($project)) {
			wp_die(esc_html__("You cannot edit this project.", "projectpress"));
		}

		$input = [
			"description" => sanitize_textarea_field(wp_unslash($_POST["description"] ?? "")),
			"amount" => sanitize_text_field(wp_unslash($_POST["amount"] ?? "0")),
			"expense_date" => sanitize_text_field(wp_unslash($_POST["expense_date"] ?? "")),
			"category" => sanitize_key(wp_unslash($_POST["category"] ?? "")),
			"currency" => FinancialCurrency::system(),
			"status" => "draft",
		];
		if (
			$input["description"] === ""
			|| !preg_match('/^\d+(?:\.\d{1,2})?$/', $input["amount"])
			|| !preg_match('/^\d{4}-\d{2}-\d{2}$/', $input["expense_date"])
			|| !preg_match('/^[A-Z]{3}$/', $input["currency"])
		) {
			$result = new WP_Error("expense_invalid", __("Please provide valid expense details.", "projectpress"));
		} else {
			$result = $this->service->save_expense($project_id, $input);
		}

		$url = add_query_arg(
			[
				"page" => "projectpress",
				"group" => "project-manager",
				"tab" => "projects",
				"id" => $project_id,
				"p" => "cost",
			],
			admin_url("admin.php"),
		);
		$url = is_wp_error($result)
			? add_query_arg("project_error", rawurlencode($result->get_error_message()), $url)
			: add_query_arg("project_saved", "1", $url);
		wp_safe_redirect($url);
		exit();
	}
	/**
	 * Formats a monetary value from minor units to a human-readable string with currency symbol.
	 *
	 * @param int $minor The amount in minor units (e.g., cents or pence).
	 * @param string $currency The currency code (e.g., GBP, USD, EUR).
	 * @return string The formatted monetary value.
	 * @since 1.0.0
	 */
	private static function money(int $minor, string $currency): string {
		$symbol = ["GBP" => "£", "USD" => "$", "EUR" => "€"][$currency] ?? $currency . " ";
		return ($minor < 0 ? "-" : "") . $symbol . number_format_i18n(abs($minor) / 100, 2);
	}
	/**
	 * Renders a message indicating that no financial data is available.
	 *
	 * @return void
	 * @since 1.0.0
	 */
	private static function empty(): void {
		echo '<p class="text-secondary pp-cost-empty">' . esc_html__("No financial data available yet.", "projectpress") . "</p>";
	}

	/**
	 * Renders a chart for financial data.
	 *
	 * @param string $type The type of chart (e.g., bar, line, pie).
	 * @param string $id The HTML ID for the chart canvas.
	 * @param array $labels The labels for the chart.
	 * @param array $values The values for the chart.
	 * @param string $currency The currency code (e.g., GBP, USD, EUR).
	 * @since 1.0.0
	 */
	private static function chart(string $type, string $id, array $labels, array $values, string $currency): void {
		$chart = ChartJSHelper::create(
			$type,
			$labels,
			[[
				"label" => __("Amount", "projectpress"),
				"data" => array_values(array_map(static fn($value) => round((float) $value / 100, 2), $values)),
				"backgroundColor" => [
					"#1461c2", 
					"#22a979", 
					"#f2b34d", 
					"#8b67d5", 
					"#e16a78"
				],
			]],
			[
				"responsive" => true, 
				"maintainAspectRatio" => false
			],
			$type === "bar",
		);
		echo ChartJSHelper::canvas(
			$id, 
			$chart, 
			[
				"height" => "260px", 
				"class" => "pp-cost-chart"
			]
		);
	}
	/**
	 * Renders the expense modal for adding a new expense to a project.
	 *
	 * @param int $project_id The ID of the project.
	 * @param string $currency The currency code (e.g., GBP, USD, EUR).
	 * @return void
	 * @since 1.0.0
	 */
	private function expense_modal(int $project_id, string $currency): void {
		?>
		<div class="modal fade projectpress-cost-modal" id="pp-cost-expense-modal" tabindex="-1" aria-labelledby="pp-cost-expense-title" aria-hidden="true">
			<div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
				<div class="modal-content">
					<form class="d-flex flex-column overflow-hidden" method="post" action="<?php echo esc_url(admin_url("admin-post.php")); ?>">
						<div class="modal-header">
							<h2 class="modal-title fs-5" id="pp-cost-expense-title"><?php esc_html_e("Add Expense", "projectpress"); ?></h2>
							<button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="<?php esc_attr_e("Close", "projectpress"); ?>"></button>
						</div>
						<div class="modal-body flex-grow-1 overflow-y-auto">
							<?php echo FormFieldHelper::input(
								"action", 
								"projectpress_cost_expense_save", 
								[
									"type" => "hidden"
								]
							); ?>
							<?php echo FormFieldHelper::input(
								"project_id", 
								(string) $project_id, 
								[
									"type" => "hidden"
								]
							); ?>
							<?php wp_nonce_field("projectpress_cost_expense_save_" . $project_id); ?>
							<?php echo FormFieldHelper::label(
								"pp-cost-description", 
								__("Description", "projectpress")
							); ?>
							<?php echo FormFieldHelper::textarea(
								"description", 
								"", 
								[
									"id" => "pp-cost-description", 
									"required" => true, 
									"rows" => 2, 
									"class" => "w-100 mb-3"
								]
							); ?>
							<div class="row g-3">
								<div class="col-sm-6">
									<?php echo FormFieldHelper::label(
										"pp-cost-amount", 
										sprintf(__("Amount (%s)", "projectpress"), $currency)
									); ?>
									<?php echo FormFieldHelper::input(
										"amount", 
										"", 
										[
											"id" => "pp-cost-amount", 
											"type" => "number", 
											"min" => "0", 
											"step" => "0.01", 
											"required" => true, 
											"class" => "w-100"
										]
									); ?>
								</div>
								<div class="col-sm-6">
									<?php echo FormFieldHelper::label(
										"pp-cost-date", 
										__("Expense Date", "projectpress")
									); ?>
									<?php echo FormFieldHelper::input(
										"expense_date", 
										"", 
										[
											"id" => "pp-cost-date", 
											"type" => "date", 
											"required" => true, 
											"class" => "w-100"
										]
									); ?>
								</div>
								<div class="col-sm-6">
									<?php echo FormFieldHelper::label(
										"pp-cost-category", 
										__("Category", "projectpress")
									); ?>
									<?php echo FormFieldHelper::text_input(
										"category", 
										"", 
										[
											"id" => "pp-cost-category", 
											"placeholder" => __("e.g. development", "projectpress"), 
											"class" => "w-100"
										]
									); ?>
								</div>
								<div class="col-sm-6">
									<?php echo FormFieldHelper::label(
										"pp-cost-currency", 
										__("Accounting Currency", "projectpress")
									); ?>
									<?php echo FormFieldHelper::text_input(
										"currency", 
										$currency, 
										[
											"id" => "pp-cost-currency", 
											"maxlength" => 3, 
											"required" => true, 
											"class" => "w-100",
											"disabled" => true,
										]
									); ?>
								</div>
							</div>
						</div>
						<div class="modal-footer">
							<?php echo FormFieldHelper::button(
								__("Cancel", "projectpress"), 
								[
									"type" => "button", 
									"class" => "btn-outline-secondary", 
									"data-bs-dismiss" => "modal"
								]
							); ?>
							<?php echo FormFieldHelper::button(
								__("Save Expense", "projectpress"), 
								[
									"type" => "submit", 
									"class" => "btn-primary"
								]
							); ?>
						</div>
					</form>
				</div>
			</div>
		</div>
		<?php
	}
}
