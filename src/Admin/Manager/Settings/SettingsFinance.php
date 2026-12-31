<?php
/**
 * Finance settings fields for ProjectPress.
 *
 * @package ProjectPress
 * @subpackage Admin/Settings
 * @since 1.0.0
 */
//prettier-ignore
namespace ProjectPress\Admin\Manager\Settings;

use ProjectPress\Includes\Functions\Helpers\FormFieldHelper;
use ProjectPress\Includes\Functions\Helpers\SanitizationHelper;
use ProjectPress\Includes\Plugins\FontAwesome\Includes\Functions\Helpers\FAHelper;

if (!defined("ABSPATH")) {
    exit();
}

/**
 * Render the ProjectPress Finance settings page.
 *
 * @since 1.0.0
 */
final class SettingsFinance {
    /**
     * Render the Finance settings fields.
     *
     * @param array<string, mixed> $values Current settings.
     * @return void
     * @since 1.0.0
     */
    public function render(array $values): void {
        $can_edit = current_user_can("manage_options") || current_user_can("projectpress_settings_finance_edit");

        $enable_costing = $this->boolean($values["enable_costing"] ?? true);
        $enable_billable_time = $this->boolean($values["enable_billable_time"] ?? true);
        $enable_budgets = $this->boolean($values["enable_budgets"] ?? true);
        $enable_expenses = $this->boolean($values["enable_expenses"] ?? true);
        $enable_taxes = $this->boolean($values["enable_taxes"] ?? false);
        $enable_forecasting = $this->boolean($values["enable_forecasting"] ?? true);
        $enable_profitability = $this->boolean($values["enable_profitability"] ?? true);

        $default_currency = strtoupper(SanitizationHelper::key((string) ($values["default_currency"] ?? "GBP"), "GBP"));
        $currency_position = SanitizationHelper::key((string) ($values["currency_position"] ?? "before"), "before");
        $currency_decimal_places = min(4, absint($values["currency_decimal_places"] ?? 2));
        $currency_decimal_separator = $this->separator((string) ($values["currency_decimal_separator"] ?? "."), ".");
        $currency_thousands_separator = $this->separator(
            (string) ($values["currency_thousands_separator"] ?? ","),
            ",",
        );
        $negative_amount_format = SanitizationHelper::key(
            (string) ($values["negative_amount_format"] ?? "minus"),
            "minus",
        );

        $default_hourly_cost_rate = $this->decimal($values["default_hourly_cost_rate"] ?? "0.00");
        $allow_member_cost_rates = $this->boolean($values["allow_member_cost_rates"] ?? true);
        $allow_project_cost_rate_overrides = $this->boolean($values["allow_project_cost_rate_overrides"] ?? true);
        $allow_task_cost_rate_overrides = $this->boolean($values["allow_task_cost_rate_overrides"] ?? false);
        $overtime_cost_multiplier = $this->decimal($values["overtime_cost_multiplier"] ?? "1.50");
        $default_hourly_billing_rate = $this->decimal($values["default_hourly_billing_rate"] ?? "0.00");
        $allow_member_billing_rates = $this->boolean($values["allow_member_billing_rates"] ?? true);
        $allow_project_billing_rate_overrides = $this->boolean($values["allow_project_billing_rate_overrides"] ?? true);
        $allow_task_billing_rate_overrides = $this->boolean($values["allow_task_billing_rate_overrides"] ?? false);
        $time_billable_by_default = $this->boolean($values["time_billable_by_default"] ?? true);

        $default_budget_type = SanitizationHelper::key((string) ($values["default_budget_type"] ?? "none"), "none");
        $default_budget_amount = $this->decimal($values["default_budget_amount"] ?? "0.00");
        $allow_project_budget_overrides = $this->boolean($values["allow_project_budget_overrides"] ?? true);
        $allow_milestone_budgets = $this->boolean($values["allow_milestone_budgets"] ?? true);
        $allow_task_budgets = $this->boolean($values["allow_task_budgets"] ?? false);
        $budget_warning_threshold = min(100, absint($values["budget_warning_threshold"] ?? 80));
        $budget_critical_threshold = min(100, absint($values["budget_critical_threshold"] ?? 100));
        $allow_budget_overrun = $this->boolean($values["allow_budget_overrun"] ?? true);
        $child_project_budget_treatment = SanitizationHelper::key(
            (string) ($values["child_project_budget_treatment"] ?? "roll_up"),
            "roll_up",
        );

        $minimum_costable_minutes = absint($values["minimum_costable_minutes"] ?? 1);
        $time_rounding_interval = absint($values["time_rounding_interval"] ?? 1);
        $time_rounding_method = SanitizationHelper::key((string) ($values["time_rounding_method"] ?? "exact"), "exact");
        $unapproved_time_treatment = SanitizationHelper::key(
            (string) ($values["unapproved_time_treatment"] ?? "estimated_only"),
            "estimated_only",
        );

        $require_expense_approval = $this->boolean($values["require_expense_approval"] ?? true);
        $allow_expense_attachments = $this->boolean($values["allow_expense_attachments"] ?? true);
        $allow_billable_expenses = $this->boolean($values["allow_billable_expenses"] ?? true);
        $expenses_billable_by_default = $this->boolean($values["expenses_billable_by_default"] ?? false);
        $default_expense_markup = $this->decimal($values["default_expense_markup"] ?? "0.00");

        $tax_name = SanitizationHelper::text((string) ($values["tax_name"] ?? "VAT"), "VAT");
        $default_tax_rate = $this->decimal($values["default_tax_rate"] ?? "0.00");
        $amounts_include_tax = $this->boolean($values["amounts_include_tax"] ?? false);
        $allow_project_tax_overrides = $this->boolean($values["allow_project_tax_overrides"] ?? true);
        $tax_labour = $this->boolean($values["tax_labour"] ?? true);
        $tax_expenses = $this->boolean($values["tax_expenses"] ?? true);

        $forecast_basis = SanitizationHelper::key(
            (string) ($values["forecast_basis"] ?? "planned_work"),
            "planned_work",
        );
        $forecast_include_planned_tasks = $this->boolean($values["forecast_include_planned_tasks"] ?? true);
        $forecast_include_unassigned_work = $this->boolean($values["forecast_include_unassigned_work"] ?? true);
        $forecast_include_proposed_expenses = $this->boolean($values["forecast_include_proposed_expenses"] ?? false);
        $project_owner_finance_visibility = SanitizationHelper::key(
            (string) ($values["project_owner_finance_visibility"] ?? "summary"),
            "summary",
        );
        ?>
		<?php if ($can_edit): ?>
			<form method="post" action="<?php echo esc_url(admin_url("admin-post.php")); ?>" class="projectpress-settings-form">
				<?php echo FormFieldHelper::input(
                    "action", 
                    "projectpress_save_finance_settings", 
                    [
                        "type" => "hidden",
                    ]
                ); ?>
				<?php echo FormFieldHelper::input(
                    "projectpress_tab", 
                    "finance", 
                    [
                        "type" => "hidden",
                    ]
                ); ?>
				<?php wp_nonce_field("projectpress_save_finance_settings"); ?>
		<?php endif; ?>

		<div class="card border-0 shadow-sm">
			<div class="card-header bg-transparent border-bottom py-3">
				<div class="d-flex align-items-center gap-3">
					<span class="d-inline-flex align-items-center justify-content-center rounded-3 bg-primary-subtle text-primary p-3">
						<?php echo FAHelper::icon("coins", ["aria-hidden" => "true"]); ?>
					</span>
					<div>
						<h2 class="h5 mb-1"><?php esc_html_e("Finance", "projectpress"); ?></h2>
						<p class="text-secondary mb-0">
                            <?php esc_html_e(
                                "Configure global currency, costing, billing, budgets, expenses, taxes, and forecasting defaults.",
                                "projectpress",
                            ); ?>
                    </p>
					</div>
				</div>
			</div>
			<div class="card-body p-0">
				<ul class="nav nav-tabs flex-nowrap overflow-x-auto px-3 pt-3" role="tablist" aria-label="<?php esc_attr_e("Finance settings", "projectpress"); ?>">
					<li class="nav-item" role="presentation">
                        <button class="nav-link active" id="finance-features-tab" data-bs-toggle="tab" data-bs-target="#finance-features-pane" type="button" role="tab" aria-controls="finance-features-pane" aria-selected="true">
                            <?php esc_html_e("Features", "projectpress"); ?>
                        </button>
                    </li>
					<li class="nav-item" role="presentation">
                        <button class="nav-link" id="finance-currency-tab" data-bs-toggle="tab" data-bs-target="#finance-currency-pane" type="button" role="tab" aria-controls="finance-currency-pane" aria-selected="false">
                            <?php esc_html_e("Currency", "projectpress"); ?>
                        </button>
                    </li>
					<li class="nav-item" role="presentation">
                        <button class="nav-link" id="finance-cost-rates-tab" data-bs-toggle="tab" data-bs-target="#finance-cost-rates-pane" type="button" role="tab" aria-controls="finance-cost-rates-pane" aria-selected="false">
                            <?php esc_html_e("Cost Rates", "projectpress"); ?>
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link" id="finance-billing-rates-tab" data-bs-toggle="tab" data-bs-target="#finance-billing-rates-pane" type="button" role="tab" aria-controls="finance-billing-rates-pane" aria-selected="false">
                            <?php esc_html_e("Billing Rates", "projectpress"); ?>
                        </button>
                    </li>
					<li class="nav-item" role="presentation">
                        <button class="nav-link" id="finance-budgets-tab" data-bs-toggle="tab" data-bs-target="#finance-budgets-pane" type="button" role="tab" aria-controls="finance-budgets-pane" aria-selected="false">
                            <?php esc_html_e("Budgets", "projectpress"); ?>
                        </button>
                    </li>
					<li class="nav-item" role="presentation">
                        <button class="nav-link" id="finance-time-tab" data-bs-toggle="tab" data-bs-target="#finance-time-pane" type="button" role="tab" aria-controls="finance-time-pane" aria-selected="false">
                            <?php esc_html_e("Time", "projectpress"); ?>
                        </button>
                    </li>
					<li class="nav-item" role="presentation">
                        <button class="nav-link" id="finance-expenses-tab" data-bs-toggle="tab" data-bs-target="#finance-expenses-pane" type="button" role="tab" aria-controls="finance-expenses-pane" aria-selected="false">
                            <?php esc_html_e("Expenses", "projectpress"); ?>
                        </button>
                    </li>
					<li class="nav-item" role="presentation">
                        <button class="nav-link" id="finance-taxes-tab" data-bs-toggle="tab" data-bs-target="#finance-taxes-pane" type="button" role="tab" aria-controls="finance-taxes-pane" aria-selected="false">
                            <?php esc_html_e("Taxes", "projectpress"); ?>
                        </button>
                    </li>
					<li class="nav-item" role="presentation">
                        <button class="nav-link" id="finance-forecasting-tab" data-bs-toggle="tab" data-bs-target="#finance-forecasting-pane" type="button" role="tab" aria-controls="finance-forecasting-pane" aria-selected="false">
                            <?php esc_html_e("Forecasting", "projectpress"); ?>
                        </button>
                    </li>
				</ul>
				<div class="tab-content">
					<div class="tab-pane fade show active" id="finance-features-pane" role="tabpanel" aria-labelledby="finance-features-tab" tabindex="0">
						<table class="form-table table align-middle mb-0" role="presentation">
							<tbody>
                                <tr>
                                    <th colspan="12">
                                        <h2 class="h5 mb-0">
                                            <?php esc_html_e("Features", "projectpress"); ?>
                                        </h2>
                                    </th>
                                </tr>
                                <tr>
                                    <th scope="row">
                                        <?php echo FormFieldHelper::label(
                                            "projectpress-enable-costing", 
                                            __("Project Costing", "projectpress"), 
                                            [
                                                "description" => __("Enable project costing and financial calculations.", "projectpress"),
                                                "tooltip" => __("Makes the Costing area and cost calculations available to projects.", "projectpress"),
                                            ]
                                        ); ?>
                                    </th>
                                    <td>
                                        <?php echo FormFieldHelper::switch(
                                            "projectpress_finance[enable_costing]",
                                            true,
                                            __("Enable project costing and financial calculations", "projectpress"),
                                            [
                                                "id" => "projectpress-enable-costing",
                                                "checked" => $enable_costing,
                                                "disabled" => !$can_edit,
                                            ],
                                        ); ?>
                                    </td>
                                </tr>
                                <tr>
                                    <th scope="row">
                                        <?php echo FormFieldHelper::label(
                                            "projectpress-enable-billable-time", 
                                            __("Billable Time", "projectpress"), 
                                            [
                                                "description" => __("Controls billable-time recording and billing-rate use.", "projectpress"),
                                                "tooltip" => __("Enables billable-time values and associated billing calculations.", "projectpress"),
                                            ]
                                        ); ?>
                                    </th>
                                    <td>
                                        <?php echo FormFieldHelper::switch(
                                            "projectpress_finance[enable_billable_time]",
                                            true,
                                            __("Enable billable time and billing rates", "projectpress"),
                                            [
                                                "id" => "projectpress-enable-billable-time",
                                                "checked" => $enable_billable_time,
                                                "disabled" => !$can_edit,
                                            ],
                                        ); ?>
                                    </td>
                                </tr>
                                <tr>
                                    <th scope="row">
                                        <?php echo FormFieldHelper::label(
                                            "projectpress-enable-budgets", 
                                            __("Project Budgets", "projectpress"), 
                                            [
                                                "description" => __("Controls project, milestone, and task budget features.", "projectpress"),
                                                "tooltip" => __("Makes budget setup and tracking available throughout project work.", "projectpress"),
                                            ]
                                        ); ?>
                                    </th>
                                    <td>
                                        <?php echo FormFieldHelper::switch(
                                            "projectpress_finance[enable_budgets]",
                                            true,
                                            __("Enable project, milestone, and task budgets", "projectpress"),
                                            [
                                                "id" => "projectpress-enable-budgets",
                                                "checked" => $enable_budgets,
                                                "disabled" => !$can_edit,
                                            ],
                                        ); ?>
                                    </td>
                                </tr>
                                <tr>
                                    <th scope="row">
                                        <?php echo FormFieldHelper::label(
                                            "projectpress-enable-expenses", 
                                            __("Project Expenses", "projectpress"), 
                                            [
                                                "description" => __("Controls project expense recording.", "projectpress"),
                                                "tooltip" => __("Allows expenses to be attached to projects and included in costing.", "projectpress"),
                                            ]
                                        ); ?>
                                    </th>
                                    <td>
                                        <?php echo FormFieldHelper::switch(
                                            "projectpress_finance[enable_expenses]",
                                            true,
                                            __("Enable project expense recording", "projectpress"),
                                            [
                                                "id" => "projectpress-enable-expenses",
                                                "checked" => $enable_expenses,
                                                "disabled" => !$can_edit,
                                            ],
                                        ); ?>
                                    </td>
                                </tr>
                                <tr>
                                    <th scope="row">
                                        <?php echo FormFieldHelper::label(
                                            "projectpress-enable-taxes", 
                                            __("Taxes", "projectpress"), 
                                            [
                                                "description" => __("Controls tax calculation features.", "projectpress"),
                                                "tooltip" => __("Enables tax names, rates, and tax-inclusive costing options.", "projectpress"),
                                            ]
                                        ); ?>
                                    </th>
                                    <td>
                                        <?php echo FormFieldHelper::switch(
                                            "projectpress_finance[enable_taxes]",
                                            true,
                                            __("Enable tax calculations for project costing", "projectpress"),
                                            [
                                                "id" => "projectpress-enable-taxes",
                                                "checked" => $enable_taxes,
                                                "disabled" => !$can_edit,
                                            ],
                                        ); ?>
                                    </td>
                                </tr>
                                <tr>
                                    <th scope="row">
                                        <?php echo FormFieldHelper::label(
                                            "projectpress-enable-forecasting", 
                                            __("Financial Forecasting", "projectpress"), 
                                            [
                                                "description" => __("Controls financial forecast features.", "projectpress"),
                                                "tooltip" => __("Enables estimated cost-at-completion reporting and forecast values.", "projectpress"),
                                            ]
                                        ); ?>
                                    </th>
                                    <td>
                                        <?php echo FormFieldHelper::switch(
                                            "projectpress_finance[enable_forecasting]",
                                            true,
                                            __("Enable estimated cost-at-completion forecasts", "projectpress"),
                                            [
                                                "id" => "projectpress-enable-forecasting",
                                                "checked" => $enable_forecasting,
                                                "disabled" => !$can_edit,
                                            ],
                                        ); ?>
                                    </td>
                                </tr>
                                <tr>
                                    <th scope="row">
                                        <?php echo FormFieldHelper::label(
                                            "projectpress-enable-profitability", 
                                            __("Profitability", "projectpress"), 
                                            [
                                                "description" => __("Controls profit and margin calculations.", "projectpress"),
                                                "tooltip" => __("Makes profitability totals and margins available in financial reporting.", "projectpress"),
                                            ]
                                        ); ?>
                                    </th>
                                    <td>
                                        <?php echo FormFieldHelper::switch(
                                            "projectpress_finance[enable_profitability]",
                                            true,
                                            __("Enable profit and margin calculations", "projectpress"),
                                            [
                                                "id" => "projectpress-enable-profitability",
                                                "checked" => $enable_profitability,
                                                "disabled" => !$can_edit,
                                            ],
                                        ); ?>
                                    </td>
                                </tr>
							</tbody>
						</table>
					</div>
					<div class="tab-pane fade" id="finance-currency-pane" role="tabpanel" aria-labelledby="finance-currency-tab" tabindex="0">
						<table class="form-table table align-middle mb-0" role="presentation">
							<tbody>
                                <tr>
                                    <th colspan="2">
                                        <h2 class="h5 mb-0"><?php esc_html_e("Currency Settings", "projectpress"); ?></h2>
                                    </th>
                                </tr>
                                <tr>
                                    <th scope="row">
                                        <?php echo FormFieldHelper::label(
                                            "projectpress-default-currency", 
                                            __("System Currency", "projectpress"), 
                                            [
                                                "description" => __(
                                                    "The currency used internally by ProjectPress for accounting and financial totals.",
                                                    "projectpress",
                                                ),
                                                "tooltip" => __("Client currencies may differ, but internal accounting uses this system currency.", "projectpress"),
                                            ]
                                        ); ?>
                                    </th>
                                    <td>
                                        <?php echo FormFieldHelper::bootstrap_select(
                                            "projectpress_finance[default_currency]",
                                            [
                                                "data" => [
                                                    "" => __("Select a currency", "projectpress")
                                                ],
                                                "selected" => $default_currency,
                                                "id" => "projectpress-default-currency",
                                                "bscd_type" => "currency",
                                                "bscd_currency_format" => "flag-code-symbol",
                                                "live_search" => true,
                                                "bscd_flags" => true,
                                                "bscd_selected" => $default_currency,
                                                "dropup_auto" => true,
                                                "size" => 8,
                                                "width" => "fit",
                                                "class" => "currency-select",
                                                "disabled" => !$can_edit,
                                            ]
                                        ); ?>
                                    </td>
                                </tr>
                                <tr>
                                    <th scope="row">
                                        <?php echo FormFieldHelper::label(
                                            "projectpress-currency-position", 
                                            __("Currency Symbol Position", "projectpress"), 
                                            [
                                                "description" => __("Sets where the currency symbol appears.", "projectpress"),
                                                "tooltip" => __("Controls formatting of displayed monetary values.", "projectpress"),
                                            ]
                                        ); ?>
                                    </th>
                                    <td>
                                        <?php echo FormFieldHelper::select(
                                            "projectpress_finance[currency_position]",
                                            [
                                                "before" => __("Before amount (£100.00)", "projectpress"),
                                                "before_space" => __("Before amount with space (£ 100.00)", "projectpress"),
                                                "after" => __("After amount (100.00£)", "projectpress"),
                                                "after_space" => __("After amount with space (100.00 £)", "projectpress"),
                                            ],
                                            $currency_position,
                                            [
                                                "id" => "projectpress-currency-position",
                                                "class" => "w-100",
                                                "disabled" => !$can_edit,
                                            ],
                                        ); ?>
                                    </td>
                                </tr>
                                <tr>
                                    <th scope="row">
                                        <?php echo FormFieldHelper::label(
                                            "projectpress-currency-decimal-places", 
                                            __("Decimal Places", "projectpress"), 
                                            [
                                                "description" => __("Number of decimal places used in financial values.", "projectpress"),
                                                "tooltip" => __("Choose between zero and four displayed decimal places.", "projectpress"),
                                            ]
                                        ); ?>
                                    </th>
                                    <td>
                                        <?php echo FormFieldHelper::input(
                                            "projectpress_finance[currency_decimal_places]", 
                                            (string) $currency_decimal_places, 
                                            [
                                                "id" => "projectpress-currency-decimal-places",
                                                "type" => "number",
                                                "min" => 0,
                                                "max" => 4,
                                                "step" => 1,
                                                "class" => "w-100",
                                                "disabled" => !$can_edit,
                                            ]
                                        ); ?>
                                    </td>
                                </tr>
                                <tr>
                                    <th scope="row">
                                        <?php echo FormFieldHelper::label(
                                            "projectpress-currency-decimal-separator", 
                                            __("Decimal Separator", "projectpress"), 
                                            [
                                                "description" => __("Character used between whole and decimal values.", "projectpress"),
                                                "tooltip" => __("Choose the decimal separator used in formatted amounts.", "projectpress"),
                                            ]
                                        ); ?>
                                    </th>
                                    <td>
                                        <?php echo FormFieldHelper::select(
                                            "projectpress_finance[currency_decimal_separator]",
                                            [
                                                "." => __("Period (.)", "projectpress"),
                                                "," => __("Comma (,)", "projectpress"),
                                            ],
                                            $currency_decimal_separator,
                                            [
                                                "id" => "projectpress-currency-decimal-separator",
                                                "class" => "w-100",
                                                "disabled" => !$can_edit,
                                            ],
                                        ); ?>
                                    </td>
                                </tr>
                                <tr>
                                    <th scope="row">
                                        <?php echo FormFieldHelper::label(
                                            "projectpress-currency-thousands-separator",
                                            __("Thousands Separator", "projectpress"),
                                            [
                                                "description" => __("Character used to separate thousands.", "projectpress"),
                                                "tooltip" => __("Choose the thousands grouping separator.", "projectpress"),
                                            ],
                                        ); ?>
                                    </th>
                                    <td>
                                        <?php echo FormFieldHelper::select(
                                            "projectpress_finance[currency_thousands_separator]",
                                            [
                                                "," => __("Comma (,)", "projectpress"),
                                                "." => __("Period (.)", "projectpress"),
                                                " " => __("Space", "projectpress"),
                                                "" => __("None", "projectpress"),
                                            ],
                                            $currency_thousands_separator,
                                            [
                                                "id" => "projectpress-currency-thousands-separator",
                                                "class" => "w-100",
                                                "disabled" => !$can_edit,
                                            ],
                                        ); ?>
                                    </td>
                                </tr>
                                <tr>
                                    <th scope="row">
                                        <?php echo FormFieldHelper::label(
                                            "projectpress-negative-amount-format", 
                                            __("Negative Amount Format", "projectpress"), 
                                            [
                                                "description" => __("Format used for negative financial amounts.", "projectpress"),
                                                "tooltip" => __("Choose whether negatives use a minus sign or parentheses.", "projectpress"),
                                            ]
                                        ); ?>
                                    </th>
                                    <td>
                                        <?php echo FormFieldHelper::select(
                                            "projectpress_finance[negative_amount_format]",
                                            [
                                                "minus" => __("Minus sign (-£100.00)", "projectpress"),
                                                "parentheses" => __("Parentheses (£100.00)", "projectpress"),
                                            ],
                                            $negative_amount_format,
                                            [
                                                "id" => "projectpress-negative-amount-format",
                                                "class" => "w-100",
                                                "disabled" => !$can_edit,
                                            ],
                                        ); ?>
                                    </td>
                                </tr>
							</tbody>
						</table>
					</div>
					<div class="tab-pane fade" id="finance-cost-rates-pane" role="tabpanel" aria-labelledby="finance-cost-rates-tab" tabindex="0">
						<table class="form-table table align-middle mb-0" role="presentation">
							<tbody>
                                <tr>
                                    <th colspan="2">
                                        <h2 class="h5 mb-0"><?php esc_html_e("Cost Rates", "projectpress"); ?></h2>
                                    </th>
                                </tr>
                                <tr>
                                    <th scope="row">
                                        <?php echo FormFieldHelper::label(
                                            "projectpress-default-hourly-cost-rate",
                                            __("Default Hourly Cost Rate", "projectpress"),
                                            [
                                                "description" => __("Internal hourly cost used when no more specific rate exists.", "projectpress"),
                                                "tooltip" => __("This is the fallback internal cost for billable work.", "projectpress"),
                                            ],
                                        ); ?>
                                    </th>
                                    <td>
                                        <?php echo FormFieldHelper::input(
                                            "projectpress_finance[default_hourly_cost_rate]", 
                                            $default_hourly_cost_rate, 
                                            [
                                                "id" => "projectpress-default-hourly-cost-rate",
                                                "type" => "number",
                                                "min" => 0,
                                                "step" => 0.01,
                                                "class" => "w-100",
                                                "disabled" => !$can_edit,
                                            ]
                                        ); ?>
                                    </td>
                                </tr>
                                <tr>
                                    <th scope="row">
                                        <?php echo FormFieldHelper::label(
                                            "projectpress-allow-member-cost-rates", 
                                            __("Member Cost Rates", "projectpress"), 
                                            [
                                                "description" => __("Allows cost rates to be set for individual members.", "projectpress"),
                                                "tooltip" => __("Member cost rates override the global default for that member.", "projectpress"),
                                            ]
                                        ); ?>
                                    </th>
                                    <td>
                                        <?php echo FormFieldHelper::switch(
                                            "projectpress_finance[allow_member_cost_rates]",
                                            true,
                                            __("Allow individual member cost rates", "projectpress"),
                                            [
                                                "id" => "projectpress-allow-member-cost-rates",
                                                "checked" => $allow_member_cost_rates,
                                                "disabled" => !$can_edit,
                                            ],
                                        ); ?>
                                    </td>
                                </tr>
                                <tr>
                                    <th scope="row">
                                        <?php echo FormFieldHelper::label(
                                            "projectpress-allow-project-cost-overrides",
                                            __("Project Cost-rate Overrides", "projectpress"),
                                            [
                                                "description" => __("Allows project-specific cost rates.", "projectpress"),
                                                "tooltip" => __("Project overrides take precedence over the global cost rate.", "projectpress"),
                                            ],
                                        ); ?>
                                    </th>
                                    <td>
                                        <?php echo FormFieldHelper::switch(
                                            "projectpress_finance[allow_project_cost_rate_overrides]",
                                            true,
                                            __("Allow projects to override the default cost rate", "projectpress"),
                                            [
                                                "id" => "projectpress-allow-project-cost-overrides",
                                                "checked" => $allow_project_cost_rate_overrides,
                                                "disabled" => !$can_edit,
                                            ],
                                        ); ?>
                                    </td>
                                </tr>
                                <tr>
                                    <th scope="row">
                                        <?php echo FormFieldHelper::label(
                                            "projectpress-allow-task-cost-overrides",
                                            __("Task Cost-rate Overrides", "projectpress"),
                                            [
                                                "description" => __("Allows task-specific cost rates.", "projectpress"),
                                                "tooltip" => __("Task overrides take precedence over project and member rates.", "projectpress"),
                                            ],
                                        ); ?>
                                    </th>
                                    <td>
                                        <?php echo FormFieldHelper::switch(
                                            "projectpress_finance[allow_task_cost_rate_overrides]",
                                            true,
                                            __("Allow tasks to override the applicable cost rate", "projectpress"),
                                            [
                                                "id" => "projectpress-allow-task-cost-overrides",
                                                "checked" => $allow_task_cost_rate_overrides,
                                                "disabled" => !$can_edit,
                                            ],
                                        ); ?>
                                    </td>
                                </tr>
                                <tr>
                                    <th scope="row">
                                        <?php echo FormFieldHelper::label(
                                            "projectpress-overtime-cost-multiplier",
                                            __("Overtime Cost Multiplier", "projectpress"),
                                            [
                                                "description" => __("Multiplier applied to overtime cost values.", "projectpress"),
                                                "tooltip" => __("Use 1.50 for time-and-a-half, for example.", "projectpress"),
                                            ],
                                        ); ?>
                                    </th>
                                    <td>
                                        <?php echo FormFieldHelper::input(
                                            "projectpress_finance[overtime_cost_multiplier]", 
                                            $overtime_cost_multiplier, 
                                            [
                                                "id" => "projectpress-overtime-cost-multiplier",
                                                "type" => "number",
                                                "min" => 1,
                                                "max" => 10,
                                                "step" => 0.01,
                                                "class" => "w-100",
                                                "disabled" => !$can_edit,
                                            ]
                                        ); ?>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                    <div class="tab-pane fade" id="finance-billing-rates-pane" role="tabpanel" aria-labelledby="finance-billing-rates-tab" tabindex="0">
						<table class="form-table table align-middle mb-0" role="presentation">
							<tbody>
                                <tr>
                                    <th colspan="2">
                                        <h2 class="h5 mb-0"><?php esc_html_e("Billing Rates", "projectpress"); ?></h2>
                                    </th>
                                </tr>
                                <tr>
                                    <th scope="row">
                                        <?php echo FormFieldHelper::label(
                                            "projectpress-default-hourly-billing-rate",
                                            __("Default Hourly Billing Rate", "projectpress"),
                                            [
                                                "description" => __("Hourly amount charged when no more specific billing rate exists.", "projectpress"),
                                                "tooltip" => __("This is the fallback billable hourly rate.", "projectpress"),
                                            ],
                                        ); ?>
                                    </th>
                                    <td>
                                        <?php echo FormFieldHelper::input(
                                            "projectpress_finance[default_hourly_billing_rate]", 
                                            $default_hourly_billing_rate, 
                                            [
                                                "id" => "projectpress-default-hourly-billing-rate",
                                                "type" => "number",
                                                "min" => 0,
                                                "step" => 0.01,
                                                "class" => "w-100",
                                                "disabled" => !$can_edit,
                                            ]
                                        ); ?>
                                    </td>
                                </tr>
                                <tr>
                                    <th scope="row">
                                        <?php echo FormFieldHelper::label(
                                            "projectpress-allow-member-billing-rates",
                                            __("Member Billing Rates", "projectpress"),
                                            [
                                                "description" => __("Allows billing rates to be set for individual members.", "projectpress"),
                                                "tooltip" => __("Member billing rates override the global default.", "projectpress"),
                                            ],
                                        ); ?>
                                    </th>
                                    <td>
                                        <?php echo FormFieldHelper::switch(
                                            "projectpress_finance[allow_member_billing_rates]",
                                            true,
                                            __("Allow individual member billing rates", "projectpress"),
                                            [
                                                "id" => "projectpress-allow-member-billing-rates",
                                                "checked" => $allow_member_billing_rates,
                                                "disabled" => !$can_edit,
                                            ],
                                        ); ?>
                                    </td>
                                </tr>
                                <tr>
                                    <th scope="row">
                                        <?php echo FormFieldHelper::label(
                                            "projectpress-allow-project-billing-overrides",
                                            __("Project Billing-rate Overrides", "projectpress"),
                                            [
                                                "description" => __("Allows project-specific billing rates.", "projectpress"),
                                                "tooltip" => __("Project overrides take precedence over the global billing rate.", "projectpress"),
                                            ],
                                        ); ?>
                                    </th>
                                    <td>
                                        <?php echo FormFieldHelper::switch(
                                            "projectpress_finance[allow_project_billing_rate_overrides]",
                                            true,
                                            __("Allow projects to override the default billing rate", "projectpress"),
                                            [
                                                "id" => "projectpress-allow-project-billing-overrides",
                                                "checked" => $allow_project_billing_rate_overrides,
                                                "disabled" => !$can_edit,
                                            ],
                                        ); ?>
                                    </td>
                                </tr>
                                <tr>
                                    <th scope="row">
                                        <?php echo FormFieldHelper::label(
                                            "projectpress-allow-task-billing-overrides",
                                            __("Task Billing-rate Overrides", "projectpress"),
                                            [
                                                "description" => __("Allows task-specific billing rates.", "projectpress"),
                                                "tooltip" => __("Task overrides take precedence over project and member rates.", "projectpress"),
                                            ],
                                        ); ?>
                                    </th>
                                    <td>
                                        <?php echo FormFieldHelper::switch(
                                            "projectpress_finance[allow_task_billing_rate_overrides]",
                                            true,
                                            __("Allow tasks to override the applicable billing rate", "projectpress"),
                                            [
                                                "id" => "projectpress-allow-task-billing-overrides",
                                                "checked" => $allow_task_billing_rate_overrides,
                                                "disabled" => !$can_edit,
                                            ],
                                        ); ?>
                                    </td>
                                </tr>
                                <tr>
                                    <th scope="row">
                                        <?php echo FormFieldHelper::label(
                                            "projectpress-time-billable-default", 
                                            __("Default Billable Status", "projectpress"), 
                                            [
                                                "description" => __("Sets the default billable state for new time entries.", "projectpress"),
                                                "tooltip" => __("Users can still change this on individual time entries.", "projectpress"),
                                            ]
                                        ); ?>
                                    </th>
                                    <td>
                                        <?php echo FormFieldHelper::switch(
                                            "projectpress_finance[time_billable_by_default]",
                                            true,
                                            __("Mark new time entries as billable by default", "projectpress"),
                                            [
                                                "id" => "projectpress-time-billable-default",
                                                "checked" => $time_billable_by_default,
                                                "disabled" => !$can_edit,
                                            ],
                                        ); ?>
                                    </td>
                                </tr>
							</tbody>
						</table>
					</div>
					<div class="tab-pane fade" id="finance-budgets-pane" role="tabpanel" aria-labelledby="finance-budgets-tab" tabindex="0">
						<table class="form-table table align-middle mb-0" role="presentation">
							<tbody>
                                <tr>
                                    <th colspan="12">
                                        <h2 class="h5 mb-0">
                                            <?php echo __("Budgets", "projectpress"); ?>
                                        </h2>
                                    </th>
                                </tr>
                                <tr>
                                    <th scope="row">
                                        <?php echo FormFieldHelper::label(
                                            "projectpress-default-budget-type", 
                                            __("Default Budget Type", "projectpress"), 
                                            [
                                                "description" => __("Sets the default budget model for new projects.", "projectpress"),
                                                "tooltip" => __("Projects may override this when project overrides are enabled.", "projectpress"),
                                            ]
                                        ); ?>
                                    </th>
                                    <td>
                                        <?php echo FormFieldHelper::select(
                                            "projectpress_finance[default_budget_type]",
                                            [
                                                "none" => __("No budget", "projectpress"),
                                                "fixed" => __("Fixed amount", "projectpress"),
                                                "hours" => __("Time budget", "projectpress"),
                                                "cost" => __("Cost budget", "projectpress"),
                                                "recurring" => __("Recurring budget", "projectpress"),
                                            ],
                                            $default_budget_type,
                                            [
                                                "id" => "projectpress-default-budget-type",
                                                "class" => "w-100",
                                                "disabled" => !$can_edit,
                                            ],
                                        ); ?>
                                    </td>
                                </tr>
                                <tr>
                                    <th scope="row">
                                        <?php echo FormFieldHelper::label(
                                            "projectpress-default-budget-amount", 
                                            __("Default Budget Amount", "projectpress"), 
                                            [
                                                "description" => __("Default amount used for newly created budgets.", "projectpress"),
                                                "tooltip" => __("The meaning of this value depends on the selected budget type.", "projectpress"),
                                            ]
                                        ); ?>
                                    </th>
                                    <td>
                                        <?php echo FormFieldHelper::input(
                                            "projectpress_finance[default_budget_amount]", 
                                            $default_budget_amount, 
                                            [
                                                "id" => "projectpress-default-budget-amount",
                                                "type" => "number",
                                                "min" => 0,
                                                "step" => 0.01,
                                                "class" => "w-100",
                                                "disabled" => !$can_edit,
                                            ]
                                        ); ?>
                                    </td>
                                </tr>
                                <tr>
                                    <th scope="row">
                                        <?php echo FormFieldHelper::label(
                                            "projectpress-allow-project-budget-overrides",
                                            __("Project Budget Overrides", "projectpress"),
                                            [
                                                "description" => __("Allows project budget settings to be changed.", "projectpress"),
                                                "tooltip" => __("Overrides remain subject to project permissions.", "projectpress"),
                                            ],
                                        ); ?>
                                    </th>
                                    <td>
                                        <?php echo FormFieldHelper::switch(
                                            "projectpress_finance[allow_project_budget_overrides]",
                                            true,
                                            __("Allow authorised users to change project budget defaults", "projectpress"),
                                            [
                                                "id" => "projectpress-allow-project-budget-overrides",
                                                "checked" => $allow_project_budget_overrides,
                                                "disabled" => !$can_edit,
                                            ],
                                        ); ?>
                                    </td>
                                </tr>
                                <tr>
                                    <th scope="row">
                                        <?php echo FormFieldHelper::label(
                                            "projectpress-allow-milestone-budgets", 
                                            __("Milestone Budgets", "projectpress"), 
                                            [
                                                "description" => __("Enables milestone-level budgets.", "projectpress"),
                                                "tooltip" => __("Milestone budgets contribute to project financial planning.", "projectpress"),
                                            ]
                                        ); ?>
                                    </th>
                                    <td>
                                        <?php echo FormFieldHelper::switch(
                                            "projectpress_finance[allow_milestone_budgets]",
                                            true,
                                            __("Allow budgets to be assigned to milestones", "projectpress"),
                                            [
                                                "id" => "projectpress-allow-milestone-budgets",
                                                "checked" => $allow_milestone_budgets,
                                                "disabled" => !$can_edit,
                                            ],
                                        ); ?>
                                    </td>
                                </tr>
                                <tr>
                                    <th scope="row">
                                        <?php echo FormFieldHelper::label(
                                            "projectpress-allow-task-budgets", 
                                            __("Task Budgets", "projectpress"), 
                                            [
                                                "description" => __("Enables task-level budgets.", "projectpress"),
                                                "tooltip" => __("Task budgets provide the most detailed budget allocation.", "projectpress"),
                                            ]
                                        ); ?>
                                    </th>
                                    <td>
                                        <?php echo FormFieldHelper::switch(
                                            "projectpress_finance[allow_task_budgets]",
                                            true,
                                            __("Allow budgets to be assigned to tasks", "projectpress"),
                                            [
                                                "id" => "projectpress-allow-task-budgets",
                                                "checked" => $allow_task_budgets,
                                                "disabled" => !$can_edit,
                                            ],
                                        ); ?>
                                    </td>
                                </tr>
                                <tr>
                                    <th scope="row">
                                        <?php echo FormFieldHelper::label(
                                            "projectpress-budget-warning-threshold",
                                            __("Budget Warning Threshold", "projectpress"),
                                            [
                                                "description" => __("Percentage of budget consumption that triggers a warning.", "projectpress"),
                                                "tooltip" => __("A warning is shown when consumption reaches this percentage.", "projectpress"),
                                            ],
                                        ); ?>
                                    </th>
                                    <td>
                                        <?php echo FormFieldHelper::input(
                                            "projectpress_finance[budget_warning_threshold]",
                                            (string) $budget_warning_threshold,
                                            [
                                                "id" => "projectpress-budget-warning-threshold",
                                                "type" => "number",
                                                "min" => 0,
                                                "max" => 100,
                                                "step" => 1,
                                                "class" => "w-100",
                                                "disabled" => !$can_edit,
                                            ],
                                        ); ?>
                                    </td>
                                </tr>
                                <tr>
                                    <th scope="row">
                                        <?php echo FormFieldHelper::label(
                                            "projectpress-budget-critical-threshold",
                                            __("Budget Critical Threshold", "projectpress"),
                                            [
                                                "description" => __("Percentage of budget consumption that triggers a critical state.", "projectpress"),
                                                "tooltip" => __("A critical state is shown when consumption reaches this percentage.", "projectpress"),
                                            ],
                                        ); ?>
                                    </th>
                                    <td>
                                        <?php echo FormFieldHelper::input(
                                            "projectpress_finance[budget_critical_threshold]",
                                            (string) $budget_critical_threshold,
                                            [
                                                "id" => "projectpress-budget-critical-threshold",
                                                "type" => "number",
                                                "min" => 0,
                                                "max" => 100,
                                                "step" => 1,
                                                "class" => "w-100",
                                                "disabled" => !$can_edit,
                                            ],
                                        ); ?>
                                    </td>
                                </tr>
                                <tr>
                                    <th scope="row">
                                        <?php echo FormFieldHelper::label(
                                            "projectpress-allow-budget-overrun", 
                                            __("Budget Overruns", "projectpress"), 
                                            [
                                                "description" => __("Allows additional work beyond the approved budget.", "projectpress"),
                                                "tooltip" => __("When disabled, additional costs or time may be rejected or flagged.", "projectpress"),
                                            ]
                                        ); ?>
                                    </th>
                                    <td>
                                        <?php echo FormFieldHelper::switch(
                                            "projectpress_finance[allow_budget_overrun]",
                                            true,
                                            __("Permit costs and time to be recorded after the budget is exceeded", "projectpress"),
                                            [
                                                "id" => "projectpress-allow-budget-overrun",
                                                "checked" => $allow_budget_overrun,
                                                "disabled" => !$can_edit,
                                            ],
                                        ); ?>
                                    </td>
                                </tr>
                                <tr>
                                    <th scope="row">
                                        <?php echo FormFieldHelper::label(
                                            "projectpress-child-project-budget-treatment",
                                            __("Child-project Budget Treatment", "projectpress"),
                                            [
                                                "description" => __("Controls how child-project budgets relate to a parent.", "projectpress"),
                                                "tooltip" => __("Choose independent, included, or roll-up budget behaviour.", "projectpress"),
                                            ],
                                        ); ?>
                                    </th>
                                    <td>
                                        <?php echo FormFieldHelper::select(
                                            "projectpress_finance[child_project_budget_treatment]",
                                            [
                                                "independent" => __("Independent budgets", "projectpress"),
                                                "included_parent" => __("Included within the parent budget", "projectpress"),
                                                "roll_up" => __("Separate budgets with totals rolled up to the parent", "projectpress"),
                                            ],
                                            $child_project_budget_treatment,
                                            [
                                                "id" => "projectpress-child-project-budget-treatment",
                                                "class" => "w-100",
                                                "disabled" => !$can_edit,
                                            ],
                                        ); ?>
                                    </td>
                                </tr>
							</tbody>
						</table>
					</div>
					<div class="tab-pane fade" id="finance-time-pane" role="tabpanel" aria-labelledby="finance-time-tab" tabindex="0">
						<table class="form-table table align-middle mb-0" role="presentation">
							<tbody>
                                <tr>
                                    <th colspan="12">
                                        <h2 class="h5 mb-0">
                                            <?php echo __("Time Settings", "projectpress"); ?>
                                        </h2>
                                    </th>
                                </tr>
                                <tr>
                                    <th scope="row">
                                        <?php echo FormFieldHelper::label(
                                            "projectpress-minimum-costable-minutes",
                                            __("Minimum Costable Duration", "projectpress"),
                                            [
                                                "description" => __("Minimum number of minutes required for costing.", "projectpress"),
                                                "tooltip" => __("Time entries below this duration may not contribute to costing.", "projectpress"),
                                            ],
                                        ); ?>
                                    </th>
                                    <td>
                                        <?php echo FormFieldHelper::input(
                                            "projectpress_finance[minimum_costable_minutes]",
                                            (string) $minimum_costable_minutes,
                                            [
                                                "id" => "projectpress-minimum-costable-minutes",
                                                "type" => "number",
                                                "min" => 0,
                                                "max" => 1440,
                                                "step" => 1,
                                                "class" => "w-100",
                                                "disabled" => !$can_edit,
                                            ],
                                        ); ?>
                                    </td>
                                </tr>
                                <tr>
                                    <th scope="row">
                                        <?php echo FormFieldHelper::label(
                                            "projectpress-time-rounding-interval", 
                                            __("Time Rounding Interval", "projectpress"), 
                                            [
                                                "description" => __("Interval used for time rounding.", "projectpress"),
                                                "tooltip" => __("Recorded time is rounded according to this interval.", "projectpress"),
                                            ]
                                        ); ?>
                                    </th>
                                    <td>
                                        <?php echo FormFieldHelper::select(
                                            "projectpress_finance[time_rounding_interval]",
                                            [
                                                1 => __("1 minute", "projectpress"),
                                                5 => __("5 minutes", "projectpress"),
                                                6 => __("6 minutes", "projectpress"),
                                                10 => __("10 minutes", "projectpress"),
                                                15 => __("15 minutes", "projectpress"),
                                                30 => __("30 minutes", "projectpress"),
                                                60 => __("60 minutes", "projectpress"),
                                            ],
                                            $time_rounding_interval,
                                            [
                                                "id" => "projectpress-time-rounding-interval",
                                                "class" => "w-100",
                                                "disabled" => !$can_edit,
                                            ],
                                        ); ?>
                                    </td>
                                </tr>
                                <tr>
                                    <th scope="row">
                                        <?php echo FormFieldHelper::label(
                                            "projectpress-time-rounding-method", 
                                            __("Time Rounding Method", "projectpress"), 
                                            [
                                                "description" => __("Method used to round time entries.", "projectpress"),
                                                "tooltip" => __("Choose exact, nearest, up, or down rounding.", "projectpress"),
                                            ]
                                        ); ?>
                                    </th>
                                    <td>
                                        <?php echo FormFieldHelper::select(
                                            "projectpress_finance[time_rounding_method]",
                                            [
                                                "exact" => __("Do not round", "projectpress"),
                                                "nearest" => __("Round to the nearest interval", "projectpress"),
                                                "up" => __("Always round up", "projectpress"),
                                                "down" => __("Always round down", "projectpress"),
                                            ],
                                            $time_rounding_method,
                                            [
                                                "id" => "projectpress-time-rounding-method",
                                                "class" => "w-100",
                                                "disabled" => !$can_edit,
                                            ],
                                        ); ?>
                                    </td>
                                </tr>
                                <tr>
                                    <th scope="row">
                                        <?php echo FormFieldHelper::label(
                                            "projectpress-unapproved-time-treatment",
                                            __("Unapproved Time Treatment", "projectpress"),
                                            [
                                                "description" => __("Controls how unapproved time affects financial totals.", "projectpress"),
                                                "tooltip" => __("Choose whether unapproved time is excluded or estimated.", "projectpress"),
                                            ],
                                        ); ?>
                                    </th>
                                    <td>
                                        <?php echo FormFieldHelper::select(
                                            "projectpress_finance[unapproved_time_treatment]",
                                            [
                                                "exclude" => __("Exclude from all financial totals", "projectpress"),
                                                "estimated_only" => __("Include in estimates only", "projectpress"),
                                                "include_actual" => __("Include in actual costs", "projectpress"),
                                            ],
                                            $unapproved_time_treatment,
                                            [
                                                "id" => "projectpress-unapproved-time-treatment",
                                                "class" => "w-100",
                                                "disabled" => !$can_edit,
                                            ],
                                        ); ?>
                                    </td>
                                </tr>
							</tbody>
						</table>
					</div>
					<div class="tab-pane fade" id="finance-expenses-pane" role="tabpanel" aria-labelledby="finance-expenses-tab" tabindex="0">
						<table class="form-table table align-middle mb-0" role="presentation">
							<tbody>
                                <tr>
                                    <th colspan="12">
                                        <h2 class="h5 mb-0">
                                            <?php echo __("Expenses", "projectpress"); ?>
                                        </h2>
                                    </th>
                                </tr>
                                <tr>
                                    <th scope="row">
                                        <?php echo FormFieldHelper::label(
                                            "projectpress-require-expense-approval", 
                                            __("Expense Approval", "projectpress"), 
                                            [
                                                "description" => __("Requires approval before expenses become actual costs.", "projectpress"),
                                                "tooltip" => __("Approval prevents unreviewed expenses from affecting totals.", "projectpress"),
                                            ]
                                        ); ?>
                                    </th>
                                    <td>
                                        <?php echo FormFieldHelper::switch(
                                            "projectpress_finance[require_expense_approval]",
                                            true,
                                            __("Require approval before expenses become actual costs", "projectpress"),
                                            [
                                                "id" => "projectpress-require-expense-approval",
                                                "checked" => $require_expense_approval,
                                                "disabled" => !$can_edit,
                                            ],
                                        ); ?>
                                    </td>
                                </tr>
                                <tr>
                                    <th scope="row">
                                        <?php echo FormFieldHelper::label(
                                            "projectpress-allow-expense-attachments", 
                                            __("Expense Attachments", "projectpress"), 
                                            [
                                                "description" => __("Allows receipts and supporting files.", "projectpress"),
                                                "tooltip" => __("Attachments provide supporting evidence for expenses.", "projectpress"),
                                            ]
                                        ); ?>
                                    </th>
                                    <td>
                                        <?php echo FormFieldHelper::switch(
                                            "projectpress_finance[allow_expense_attachments]",
                                            true,
                                            __("Allow receipts and supporting files on expenses", "projectpress"),
                                            [
                                                "id" => "projectpress-allow-expense-attachments",
                                                "checked" => $allow_expense_attachments,
                                                "disabled" => !$can_edit,
                                            ],
                                        ); ?>
                                    </td>
                                </tr>
                                <tr>
                                    <th scope="row">
                                        <?php echo FormFieldHelper::label(
                                            "projectpress-allow-billable-expenses", 
                                            __("Billable Expenses", "projectpress"), 
                                            [
                                                "description" => __("Allows expenses to be marked as billable.", "projectpress"),
                                                "tooltip" => __("Billable expenses can be included in customer totals.", "projectpress"),
                                            ]
                                        ); ?>
                                    </th>
                                    <td>
                                        <?php echo FormFieldHelper::switch(
                                            "projectpress_finance[allow_billable_expenses]",
                                            true,
                                            __("Allow expenses to be marked as billable", "projectpress"),
                                            [
                                                "id" => "projectpress-allow-billable-expenses",
                                                "checked" => $allow_billable_expenses,
                                                "disabled" => !$can_edit,
                                            ],
                                        ); ?>
                                    </td>
                                </tr>
                                <tr>
                                    <th scope="row">
                                        <?php echo FormFieldHelper::label(
                                            "projectpress-expenses-billable-default",
                                            __("Default Expense Status", "projectpress"),
                                            [
                                                "description" => __("Sets the default billable state for new expenses.", "projectpress"),
                                                "tooltip" => __("Users can change this for individual expenses.", "projectpress"),
                                            ],
                                        ); ?>
                                    </th>
                                    <td>
                                        <?php echo FormFieldHelper::switch(
                                            "projectpress_finance[expenses_billable_by_default]",
                                            true,
                                            __("Mark new expenses as billable by default", "projectpress"),
                                            [
                                                "id" => "projectpress-expenses-billable-default",
                                                "checked" => $expenses_billable_by_default,
                                                "disabled" => !$can_edit,
                                            ],
                                        ); ?>
                                    </td>
                                </tr>
                                <tr>
                                    <th scope="row">
                                        <?php echo FormFieldHelper::label(
                                            "projectpress-default-expense-markup", 
                                            __("Default Expense Markup", "projectpress"), 
                                            [
                                                "description" => __("Percentage added to the billable value of an expense.", "projectpress"),
                                                "tooltip" => __("Markup is applied when calculating the billable expense value.", "projectpress"),
                                            ]
                                        ); ?>
                                    </th>
                                    <td>
                                        <?php echo FormFieldHelper::input(
                                            "projectpress_finance[default_expense_markup]", 
                                            $default_expense_markup, 
                                            [
                                                "id" => "projectpress-default-expense-markup",
                                                "type" => "number",
                                                "min" => 0,
                                                "max" => 1000,
                                                "step" => 0.01,
                                                "class" => "w-100",
                                                "disabled" => !$can_edit,
                                            ]
                                        ); ?>
                                    </td>
                                </tr>
							</tbody>
						</table>
					</div>
					<div class="tab-pane fade" id="finance-taxes-pane" role="tabpanel" aria-labelledby="finance-taxes-tab" tabindex="0">
						<table class="form-table table align-middle mb-0" role="presentation">
							<tbody>
                                <tr>
                                    <th colspan="12">
                                        <h2 class="h5 mb-0">
                                            <?php echo __("Taxes", "projectpress"); ?>
                                        </h2>
                                    </th>
                                </tr>
                                <tr>
                                    <th scope="row">
                                        <?php echo FormFieldHelper::label(
                                            "projectpress-tax-name", 
                                            __("Tax Name", "projectpress"), 
                                            [
                                                "description" => __("Display name for tax, such as VAT, GST, or Sales Tax.", "projectpress"),
                                                "tooltip" => __("This name is shown wherever tax is identified.", "projectpress"),
                                            ]
                                        ); ?>
                                    </th>
                                    <td>
                                        <?php echo FormFieldHelper::text_input(
                                            "projectpress_finance[tax_name]", 
                                            $tax_name, 
                                            [
                                                "id" => "projectpress-tax-name",
                                                "class" => "w-100",
                                                "disabled" => !$can_edit,
                                            ]
                                        ); ?>
                                    </td>
                                </tr>
                                <tr>
                                    <th scope="row">
                                        <?php echo FormFieldHelper::label(
                                            "projectpress-default-tax-rate", 
                                            __("Default Tax Rate", "projectpress"), 
                                            [
                                                "description" => __("Default percentage used for tax calculations.", "projectpress"),
                                                "tooltip" => __("Projects may override this rate where enabled.", "projectpress"),
                                            ]
                                        ); ?>
                                    </th>
                                    <td>
                                        <?php echo FormFieldHelper::input(
                                            "projectpress_finance[default_tax_rate]", 
                                            $default_tax_rate, 
                                            [
                                                "id" => "projectpress-default-tax-rate",
                                                "type" => "number",
                                                "min" => 0,
                                                "max" => 100,
                                                "step" => 0.01,
                                                "class" => "w-100",
                                                "disabled" => !$can_edit,
                                            ]
                                        ); ?>
                                    </td>
                                </tr>
                                <tr>
                                    <th scope="row">
                                        <?php echo FormFieldHelper::label(
                                            "projectpress-amounts-include-tax", 
                                            __("Tax-inclusive Amounts", "projectpress"), 
                                            [
                                                "description" => __("Treats entered amounts as tax-inclusive.", "projectpress"),
                                                "tooltip" => __("Changes whether calculations extract or add tax.", "projectpress"),
                                            ]
                                        ); ?>
                                    </th>
                                    <td>
                                        <?php echo FormFieldHelper::switch(
                                            "projectpress_finance[amounts_include_tax]",
                                            true,
                                            __("Treat entered financial amounts as including tax", "projectpress"),
                                            [
                                                "id" => "projectpress-amounts-include-tax",
                                                "checked" => $amounts_include_tax,
                                                "disabled" => !$can_edit,
                                            ],
                                        ); ?>
                                    </td>
                                </tr>
                                <tr>
                                    <th scope="row">
                                        <?php echo FormFieldHelper::label(
                                            "projectpress-allow-project-tax-overrides",
                                            __("Project Tax Overrides", "projectpress"),
                                            [
                                                "description" => __("Allows project-specific tax settings.", "projectpress"),
                                                "tooltip" => __("Project overrides take precedence over global tax settings.", "projectpress"),
                                            ],
                                        ); ?>
                                    </th>
                                    <td>
                                        <?php echo FormFieldHelper::switch(
                                            "projectpress_finance[allow_project_tax_overrides]",
                                            true,
                                            __("Allow projects to override the default tax settings", "projectpress"),
                                            [
                                                "id" => "projectpress-allow-project-tax-overrides",
                                                "checked" => $allow_project_tax_overrides,
                                                "disabled" => !$can_edit,
                                            ],
                                        ); ?>
                                    </td>
                                </tr>
                                <tr>
                                    <th scope="row">
                                        <?php echo FormFieldHelper::label(
                                            "projectpress-tax-labour", 
                                            __("Tax on Labour", "projectpress"), 
                                            [
                                                "description" => __("Applies tax to billable labour.", "projectpress"),
                                                "tooltip" => __("Controls whether labour is included in taxable amounts.", "projectpress"),
                                            ]
                                        ); ?>
                                    </th>
                                    <td>
                                        <?php echo FormFieldHelper::switch(
                                            "projectpress_finance[tax_labour]",
                                            true,
                                            __("Apply tax to billable labour", "projectpress"),
                                            [
                                                "id" => "projectpress-tax-labour",
                                                "checked" => $tax_labour,
                                                "disabled" => !$can_edit,
                                            ],
                                        ); ?>
                                    </td>
                                </tr>
                                <tr>
                                    <th scope="row">
                                        <?php echo FormFieldHelper::label(
                                            "projectpress-tax-expenses", 
                                            __("Tax on Expenses", "projectpress"), 
                                            [
                                                "description" => __("Applies tax to billable expenses.", "projectpress"),
                                                "tooltip" => __("Controls whether expenses are included in taxable amounts.", "projectpress"),
                                            ]
                                        ); ?>
                                    </th>
                                    <td>
                                        <?php echo FormFieldHelper::switch(
                                            "projectpress_finance[tax_expenses]",
                                            true,
                                            __("Apply tax to billable expenses", "projectpress"),
                                            [
                                                "id" => "projectpress-tax-expenses",
                                                "checked" => $tax_expenses,
                                                "disabled" => !$can_edit,
                                            ],
                                        ); ?>
                                    </td>
                                </tr>
							</tbody>
						</table>
					</div>
					<div class="tab-pane fade" id="finance-forecasting-pane" role="tabpanel" aria-labelledby="finance-forecasting-tab" tabindex="0">
						<table class="form-table table align-middle mb-0" role="presentation">
							<tbody>
                                <tr>
                                    <th colspan="12">
                                        <h2 class="h5 mb-0">
                                            <?php echo __("Forecasting Settings", "projectpress"); ?>
                                        </h2>
                                    </th>
                                </tr>
                                <tr>
                                    <th scope="row">
                                        <?php echo FormFieldHelper::label(
                                            "projectpress-forecast-basis", 
                                            __("Forecast Basis", "projectpress"), 
                                            [
                                                "description" => __("Basis used for financial forecasts.", "projectpress"),
                                                "tooltip" => __("Choose planned work, project velocity, or manual forecasting.", "projectpress"),
                                            ]
                                        ); ?>
                                    </th>
                                    <td>
                                        <?php echo FormFieldHelper::select(
                                            "projectpress_finance[forecast_basis]",
                                            [
                                                "planned_work" => __("Planned work", "projectpress"),
                                                "current_velocity" => __("Current project velocity", "projectpress"),
                                                "manual" => __("Manual forecast", "projectpress"),
                                            ],
                                            $forecast_basis,
                                            [
                                                "id" => "projectpress-forecast-basis",
                                                "class" => "w-100",
                                                "disabled" => !$can_edit,
                                            ],
                                        ); ?>
                                    </td>
                                </tr>
                                <tr>
                                    <th scope="row">
                                        <?php echo FormFieldHelper::label(
                                            "projectpress-forecast-planned-tasks", 
                                            __("Planned Tasks", "projectpress"), [
                                                "description" => __("Includes planned tasks in forecasts.", "projectpress"),
                                                "tooltip" => __("Planned task totals contribute to forecast calculations.", "projectpress"),
                                            ]
                                        ); ?>
                                    </th>
                                    <td>
                                        <?php echo FormFieldHelper::switch(
                                            "projectpress_finance[forecast_include_planned_tasks]",
                                            true,
                                            __("Include planned tasks in financial forecasts", "projectpress"),
                                            [
                                                "id" => "projectpress-forecast-planned-tasks",
                                                "checked" => $forecast_include_planned_tasks,
                                                "disabled" => !$can_edit,
                                            ],
                                        ); ?>
                                    </td>
                                </tr>
                                <tr>
                                    <th scope="row">
                                        <?php echo FormFieldHelper::label(
                                            "projectpress-forecast-unassigned-work", 
                                            __("Unassigned Work", "projectpress"), [
                                                "description" => __("Includes unassigned work in forecasts.", "projectpress"),
                                                "tooltip" => __("Unassigned work can still contribute to estimated totals.", "projectpress"),
                                            ]
                                        ); ?>
                                    </th>
                                    <td>
                                        <?php echo FormFieldHelper::switch(
                                            "projectpress_finance[forecast_include_unassigned_work]",
                                            true,
                                            __("Include unassigned work in financial forecasts", "projectpress"),
                                            [
                                                "id" => "projectpress-forecast-unassigned-work",
                                                "checked" => $forecast_include_unassigned_work,
                                                "disabled" => !$can_edit,
                                            ],
                                        ); ?>
                                    </td>
                                </tr>
                                <tr>
                                    <th scope="row">
                                        <?php echo FormFieldHelper::label(
                                            "projectpress-forecast-proposed-expenses", 
                                            __("Proposed Expenses", "projectpress"), [
                                                "description" => __("Includes proposed expenses in forecasts.", "projectpress"),
                                                "tooltip" => __("Proposed expenses contribute before approval.", "projectpress"),
                                            ]
                                        ); ?>
                                    </th>
                                    <td>
                                        <?php echo FormFieldHelper::switch(
                                            "projectpress_finance[forecast_include_proposed_expenses]",
                                            true,
                                            __("Include proposed expenses in financial forecasts", "projectpress"),
                                            [
                                                "id" => "projectpress-forecast-proposed-expenses",
                                                "checked" => $forecast_include_proposed_expenses,
                                                "disabled" => !$can_edit,
                                            ],
                                        ); ?>
                                    </td>
                                </tr>
                                <tr>
                                    <th scope="row">
                                        <?php echo FormFieldHelper::label(
                                            "projectpress-project-owner-finance-visibility",
                                            __("Project-owner Finance Visibility", "projectpress"),
                                            [
                                                "description" => __("Sets the default financial detail available to project owners.", "projectpress"),
                                                "tooltip" => __("Access permissions still apply to financial information.", "projectpress"),
                                            ],
                                        ); ?>
                                    </th>
                                    <td>
                                        <?php echo FormFieldHelper::select(
                                            "projectpress_finance[project_owner_finance_visibility]",
                                            [
                                                "none" => __("No financial information", "projectpress"),
                                                "summary" => __("Budget and summary totals", "projectpress"),
                                                "full" => __("Full financial details", "projectpress"),
                                            ],
                                            $project_owner_finance_visibility,
                                            [
                                                "id" => "projectpress-project-owner-finance-visibility",
                                                "class" => "w-100",
                                                "disabled" => !$can_edit,
                                            ],
                                        ); ?>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>

		<?php if ($can_edit): ?>
			<div class="projectpress-settings-actions d-flex justify-content-end mt-4 pt-3 border-top">
				<?php echo FormFieldHelper::button( 
                    FAHelper::icon("floppy-disk") . __("Save Finance Settings", "projectpress"),
                    [
                        "type" => "submit",
                        "name" => "submit",
                        "class" => "btn-primary",
                        "raw" => true,
                    ],
                ); ?>
			</div>
			</form>
		<?php endif; ?>
		<?php
    }
    /**
     * Converts a mixed value to a boolean.
     *
     * @param mixed $value The value to convert.
     * @return bool The converted boolean value.
     * @since 1.0.0
     */
    private function boolean(mixed $value): bool {
        return in_array($value, [true, 1, true], true);
    }
    /**
     * Converts a mixed value to a decimal string.
     *
     * @param mixed $value The value to convert.
     * @return string The converted decimal string.
     * @since 1.0.0
     */
    private function decimal(mixed $value): string {
        $value = is_scalar($value) ? (string) $value : "0";
        $value = str_replace(",", ".", $value);
        return (string) max(0, (float) $value);
    }
    /**
     * Validates and returns a separator character.
     *
     * @param string $value The separator value to validate.
     * @param string $default The default separator to use if the value is invalid.
     * @return string The validated separator character.
     * @since 1.0.0
     */
    private function separator(string $value, string $default): string {
        return in_array($value, [".", ",", " ", ""], true) ? $value : $default;
    }
}
