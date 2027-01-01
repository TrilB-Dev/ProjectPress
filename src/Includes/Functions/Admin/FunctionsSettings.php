<?php
/**
 * Global settings validation and browser save handling.
 *
 * @package ProjectPress
 * @subpackage Includes\Functions\Admin
 */
namespace ProjectPress\Includes\Functions\Admin;

use ProjectPress\Includes\Core\Defaults;
use ProjectPress\Includes\Core\Roles;
use ProjectPress\Includes\Functions\Helpers\PermissionHelper;
use ProjectPress\Includes\Functions\Helpers\SanitizationHelper;
use ProjectPress\Includes\Functions\Helpers\UrlHelper;
use ProjectPress\Includes\Functions\Helpers\DBHelper;
use ProjectPress\Includes\Project\Core\ProjectClassificationRepository;
use ProjectPress\Includes\Project\Collaboration\ContentRepository;
use ProjectPress\Includes\Project\Requirements\RequirementService;
use ProjectPress\Includes\Project\Work\FeatureService;
use ProjectPress\Includes\Project\Work\MilestoneService;
use ProjectPress\Includes\Project\Work\TaskService;
use ProjectPress\Includes\Project\Work\UserStoryService;
use ProjectPress\Includes\Settings\Settings;
use WP_Error;

if (!defined("ABSPATH")) {
    exit();
}

final class FunctionsSettings {
    public function register_settings(): void {}

    /**
     * Get allowed values for a specific settings group.
     *
     * @param string $group The settings group.
     * @return array<string, array<string, string>> Allowed values for the group.
     * @throws WP_Error If the group is not recognized.
     * @since 1.0.0
     */
    public static function allowed_values(string $group): array {
        if ("projects" === $group) {
            return [
                "default_status" => ProjectClassificationRepository::value_choices("pp_status", "project"),
                "default_priority" => ProjectClassificationRepository::value_choices("pp_priority", "project"),
                "default_visibility" => FunctionsProjects::project_visibility_labels(),
                "project_default_owner_policy" => [
                    "creator" => __("Project creator", "projectpress"),
                    "selected_user" => __("Selected user", "projectpress"),
                ],
                "project_key_generation_mode" => [
                    "automatic" => __("Automatic", "projectpress"),
                    "automatic_with_manual_override" => __("Automatic with authorised manual entry", "projectpress"),
                ],
                "project_slug_generation" => [
                    "from_name" => __("Generate from project name", "projectpress"),
                    "from_name_with_manual_override" => __(
                        "Generate from name with authorised manual entry",
                        "projectpress",
                    ),
                ],
                "frontend_landing_destination" => [
                    "projects" => __("Project directory", "projectpress"),
                    "dashboard" => __("Project dashboard", "projectpress"),
                ],
                "backend_landing_destination" => [
                    "projects" => __("Project list", "projectpress"),
                    "dashboard" => __("Project dashboard", "projectpress"),
                ],
                "project_default_workspace_tab" => [
                    "overview" => __("Overview", "projectpress"),
                    "details" => __("Details", "projectpress"),
                    "members" => __("Members", "projectpress"),
                    "tasks" => __("Tasks", "projectpress"),
                    "milestones" => __("Milestones", "projectpress"),
                    "planning" => __("Planning", "projectpress"),
                ],
                "project_list_order_by" => [
                    "id" => __("Project ID", "projectpress"),
                    "project_name" => __("Project name", "projectpress"),
                    "status" => __("Status", "projectpress"),
                    "priority" => __("Priority", "projectpress"),
                    "start_date" => __("Start date", "projectpress"),
                    "target_end_date" => __("Target end date", "projectpress"),
                    "created_at" => __("Created date", "projectpress"),
                    "updated_at" => __("Last updated", "projectpress"),
                ],
                "project_list_order" => [
                    "ASC" => __("Ascending", "projectpress"),
                    "DESC" => __("Descending", "projectpress"),
                ],
                "project_week_start" => [
                    "inherit" => __("Inherit WordPress setting", "projectpress"),
                    "0" => __("Sunday", "projectpress"),
                    "1" => __("Monday", "projectpress"),
                    "2" => __("Tuesday", "projectpress"),
                    "3" => __("Wednesday", "projectpress"),
                    "4" => __("Thursday", "projectpress"),
                    "5" => __("Friday", "projectpress"),
                    "6" => __("Saturday", "projectpress"),
                ],
                "project_date_format" => [
                    "inherit" => __("Inherit WordPress setting", "projectpress"),
                    "F j, Y" => __("F j, Y", "projectpress"),
                    "l, js F, Y" => __("l, js F, Y", "projectpress"),
                    "Y-m-d" => __("Y-m-d", "projectpress"),
                    "m/d/Y" => __("m/d/Y", "projectpress"),
                    "d/m/Y" => __("d/m/Y", "projectpress"),
                    "d.m.Y" => __("d.m.Y", "projectpress"),
                    "custom" => __("Custom", "projectpress"),
                ],
                "project_time_format" => [
                    "inherit" => __("Inherit WordPress setting", "projectpress"),
                    "g:i a" => __("g:i a", "projectpress"),
                    "H:i" => __("H:i", "projectpress"),
                    "custom" => __("Custom", "projectpress"),
                ],
            ];
        }
        if ("content" === $group) {
            return array_fill_keys(
                array_keys(Settings::get_group("content", []) ?? []),
                ContentRepository::publication_states(),
            );
        }
        if ("finance" === $group) {
            return [
                "currency_position" => [
                    "before" => __("Before amount", "projectpress"),
                    "before_space" => __("Before amount with space", "projectpress"),
                    "after" => __("After amount", "projectpress"),
                    "after_space" => __("After amount with space", "projectpress"),
                ],
                "negative_amount_format" => [
                    "minus" => __("Minus sign", "projectpress"),
                    "parentheses" => __("Parentheses", "projectpress"),
                ],
                "default_budget_type" => [
                    "none" => __("No budget", "projectpress"),
                    "fixed" => __("Fixed amount", "projectpress"),
                    "hours" => __("Time budget", "projectpress"),
                    "cost" => __("Cost budget", "projectpress"),
                    "recurring" => __("Recurring budget", "projectpress"),
                ],
                "child_project_budget_treatment" => [
                    "independent" => __("Independent budgets", "projectpress"),
                    "included_parent" => __("Included within the parent budget", "projectpress"),
                    "roll_up" => __("Separate budgets with totals rolled up to the parent", "projectpress"),
                ],
                "time_rounding_method" => [
                    "exact" => __("Do not round", "projectpress"),
                    "nearest" => __("Nearest interval", "projectpress"),
                    "up" => __("Round up", "projectpress"),
                    "down" => __("Round down", "projectpress"),
                ],
                "unapproved_time_treatment" => [
                    "exclude" => __("Exclude from all financial totals", "projectpress"),
                    "estimated_only" => __("Include in estimates only", "projectpress"),
                    "include_actual" => __("Include in actual costs", "projectpress"),
                ],
                "forecast_basis" => [
                    "planned_work" => __("Planned work", "projectpress"),
                    "current_velocity" => __("Current project velocity", "projectpress"),
                    "manual" => __("Manual forecast", "projectpress"),
                ],
                "project_owner_finance_visibility" => [
                    "none" => __("None", "projectpress"),
                    "summary" => __("Summary", "projectpress"),
                    "full" => __("Full", "projectpress"),
                ],
            ];
        }
        if ("work" !== $group) {
            return [];
        }
        $labels = [
            "todo" => __("To Do", "projectpress"),
            "in_progress" => __("In Progress", "projectpress"),
            "blocked" => __("Blocked", "projectpress"),
            "done" => __("Done", "projectpress"),
            "planned" => __("Planned", "projectpress"),
            "active" => __("Active", "projectpress"),
            "completed" => __("Completed", "projectpress"),
            "cancelled" => __("Cancelled", "projectpress"),
            "draft" => __("Draft", "projectpress"),
            "approved" => __("Approved", "projectpress"),
            "rejected" => __("Rejected", "projectpress"),
            "backlog" => __("Backlog", "projectpress"),
            "ready" => __("Ready", "projectpress"),
        ];
        $output = ["default_task_priority" => ProjectClassificationRepository::value_choices("pp_priority")];
        foreach (
            [
                "default_task_status" => TaskService::statuses(),
                "default_milestone_status" => MilestoneService::statuses(),
                "default_requirement_status" => RequirementService::statuses(),
                "default_feature_status" => FeatureService::statuses(),
                "default_story_status" => UserStoryService::statuses(),
            ]
            as $key => $values
        ) {
            $output[$key] = array_intersect_key($labels, array_flip($values));
        }
        return $output;
    }

    /**
     * Validate only editable global fields; unrendered preferences remain untouched.
     *
     * @param string $group Owning group.
     * @param mixed  $input Submitted values.
     * @return array|WP_Error Validated values or an explicit error.
     * @since 1.0.0
     */
    public function sanitize_group(string $group, $input) {
        if (!is_array($input)) {
            return new WP_Error(
                "projectpress_settings_invalid",
                __("Settings must be submitted as an array.", "projectpress"),
            );
        }
        $fields = [
            "general" => [
                "root_name",
                "root_description",
                "client_account_numbers_enabled",
                "client_account_number_format",
                "client_account_number_prefix",
                "client_account_number_start",
                "client_account_number_length",
                "client_account_number_next",
                "client_account_number_manual",
            ],
            "projects" => [
                "default_status",
                "default_priority",
                "default_visibility",
                "project_default_type_id",
                "project_default_owner_policy",
                "project_default_owner_id",
                "project_default_team_id",
                "project_key_generation_mode",
                "project_key_prefix",
                "project_slug_generation",
                "frontend_landing_destination",
                "backend_landing_destination",
                "project_default_workspace_tab",
                "frontend_projects_per_page",
                "backend_projects_per_page",
                "project_list_order_by",
                "project_list_order",
                "project_list_include_archived",
                "project_date_format",
                "project_date_format_custom",
                "project_time_format",
                "project_time_format_custom",
                "project_week_start",
                "project_working_days",
                "project_working_hours_per_day",
                "project_allow_calendar_overrides",
            ],
            "work" => array_keys(Settings::get_group("work", []) ?? []),
            "finance" => [
                "enable_costing",
                "enable_billable_time",
                "enable_budgets",
                "enable_expenses",
                "enable_taxes",
                "enable_forecasting",
                "enable_profitability",
                "default_currency",
                "currency_position",
                "currency_decimal_places",
                "currency_decimal_separator",
                "currency_thousands_separator",
                "negative_amount_format",
                "default_hourly_cost_rate",
                "allow_member_cost_rates",
                "allow_project_cost_rate_overrides",
                "allow_task_cost_rate_overrides",
                "overtime_cost_multiplier",
                "default_hourly_billing_rate",
                "allow_member_billing_rates",
                "allow_project_billing_rate_overrides",
                "allow_task_billing_rate_overrides",
                "time_billable_by_default",
                "default_budget_type",
                "default_budget_amount",
                "allow_project_budget_overrides",
                "allow_milestone_budgets",
                "allow_task_budgets",
                "budget_warning_threshold",
                "budget_critical_threshold",
                "allow_budget_overrun",
                "child_project_budget_treatment",
                "minimum_costable_minutes",
                "time_rounding_interval",
                "time_rounding_method",
                "unapproved_time_treatment",
                "require_expense_approval",
                "allow_expense_attachments",
                "allow_billable_expenses",
                "expenses_billable_by_default",
                "default_expense_markup",
                "tax_name",
                "default_tax_rate",
                "amounts_include_tax",
                "allow_project_tax_overrides",
                "tax_labour",
                "tax_expenses",
                "forecast_basis",
                "forecast_include_planned_tasks",
                "forecast_include_unassigned_work",
                "forecast_include_proposed_expenses",
                "project_owner_finance_visibility",
            ],
            "layout" => ["workspace_compact_header", "workspace_show_activity", "dashboard_show_summary"],
            "notifications" => ["enabled"],
            "activity" => ["enabled"],
            "content" => array_keys(Settings::get_group("content", []) ?? []),
            "reporting" => ["show_totals", "show_status_breakdown"],
            "api" => ["resources_enabled", "writes_enabled"],
        ];
        if (!isset($fields[$group])) {
            return new WP_Error(
                "projectpress_settings_group_invalid",
                __("This settings group cannot be saved.", "projectpress"),
            );
        }
        $output = [];
        $choices = self::allowed_values($group);
        $defaults = Settings::get_group($group, []) ?? [];
        $account_fields_submitted =
            "general" === $group &&
            count(
                array_intersect(
                    [
                        "client_account_numbers_enabled",
                        "client_account_number_format",
                        "client_account_number_prefix",
                        "client_account_number_start",
                        "client_account_number_length",
                        "client_account_number_next",
                        "client_account_number_manual",
                    ],
                    array_keys($input),
                ),
            ) > 0;
        if ($account_fields_submitted) {
            $enabled = in_array(
                $input["client_account_numbers_enabled"] ?? $defaults["client_account_numbers_enabled"],
                [true, 1, "1"],
                true,
            );
            $format = trim(
                (string) ($input["client_account_number_format"] ?? $defaults["client_account_number_format"]),
            );
            $prefix = SanitizationHelper::text(
                (string) ($input["client_account_number_prefix"] ?? $defaults["client_account_number_prefix"]),
            );
            $start = absint($input["client_account_number_start"] ?? $defaults["client_account_number_start"]);
            $length = absint($input["client_account_number_length"] ?? $defaults["client_account_number_length"]);
            $next = absint($input["client_account_number_next"] ?? $defaults["client_account_number_next"]);
            $manual = in_array(
                $input["client_account_number_manual"] ?? $defaults["client_account_number_manual"],
                [true, 1, "1"],
                true,
            );

            if ($enabled) {
                if ("" === $format || false === strpos($format, "{number}")) {
                    return new WP_Error(
                        "projectpress_client_account_format_invalid",
                        __("Client account number format must contain {number}.", "projectpress"),
                    );
                }
                preg_match_all("/\{([^}]+)\}/", $format, $placeholders);
                $allowed_placeholders = ["prefix", "number", "year", "year_short", "month", "day"];
                foreach ($placeholders[1] ?? [] as $placeholder) {
                    if (!in_array($placeholder, $allowed_placeholders, true)) {
                        return new WP_Error(
                            "projectpress_client_account_format_invalid",
                            __("Client account number format contains an unsupported placeholder.", "projectpress"),
                        );
                    }
                }
                if ($start < 1 || $length < 1 || $length > 12) {
                    return new WP_Error(
                        "projectpress_client_account_sequence_invalid",
                        __("Starting number and number length are invalid.", "projectpress"),
                    );
                }
            }
        }
        foreach ($fields[$group] as $key) {
            $value = $input[$key] ?? null;
            if (
                "general" === $group &&
                in_array($key, ["client_account_numbers_enabled", "client_account_number_manual"], true)
            ) {
                $value = array_key_exists($key, $input) ? $input[$key] : $defaults[$key];
                $output[$key] = in_array($value, [true, false, 1, 0, "1", "0"], true)
                    ? in_array($value, [true, 1, "1"], true)
                    : (bool) $defaults[$key];
            } elseif ("general" === $group && "client_account_number_format" === $key) {
                $output[$key] = trim((string) ($value ?? $defaults[$key]));
            } elseif ("general" === $group && "client_account_number_prefix" === $key) {
                $output[$key] = SanitizationHelper::text((string) ($value ?? $defaults[$key]));
            } elseif (
                "general" === $group &&
                in_array(
                    $key,
                    ["client_account_number_start", "client_account_number_length", "client_account_number_next"],
                    true,
                )
            ) {
                $number = absint($value ?? $defaults[$key]);
                if ("client_account_number_length" === $key && $number < 1) {
                    return $this->invalid_field($key);
                }
                if ("client_account_number_start" === $key && $number < 1) {
                    return $this->invalid_field($key);
                }
                if ("client_account_number_next" === $key && $number < 1) {
                    $number = 1;
                }
                $output[$key] = $number;
            } elseif (
                "projects" === $group &&
                in_array($key, ["project_list_include_archived", "project_allow_calendar_overrides"], true)
            ) {
                $value = array_key_exists($key, $input) ? $input[$key] : false;
                $output[$key] = in_array($value, [true, 1, "1"], true);
            } elseif (
                "projects" === $group &&
                in_array(
                    $key,
                    [
                        "project_default_type_id",
                        "project_default_owner_id",
                        "project_default_team_id",
                        "frontend_projects_per_page",
                        "backend_projects_per_page",
                        "project_working_hours_per_day",
                    ],
                    true,
                )
            ) {
                $output[$key] = absint($value ?? $defaults[$key]);
            } elseif ("projects" === $group && "project_working_days" === $key) {
                $output[$key] = is_array($value)
                    ? array_values(array_unique(array_map("intval", $value)))
                    : $defaults[$key];
            } elseif (
                "projects" === $group &&
                in_array(
                    $key,
                    [
                        "project_date_format",
                        "project_date_format_custom",
                        "project_time_format",
                        "project_time_format_custom",
                        "project_key_prefix",
                    ],
                    true,
                )
            ) {
                $sanitized = SanitizationHelper::text((string) ($value ?? $defaults[$key]));
                if (
                    in_array($key, ["project_date_format", "project_time_format"], true) &&
                    isset($choices[$key]) &&
                    !array_key_exists($sanitized, $choices[$key])
                ) {
                    return $this->invalid_field($key);
                }
                $output[$key] = $sanitized;
            } elseif (
                "finance" === $group &&
                in_array(
                    $key,
                    [
                        "enable_costing",
                        "enable_billable_time",
                        "enable_budgets",
                        "enable_expenses",
                        "enable_taxes",
                        "enable_forecasting",
                        "enable_profitability",
                        "allow_member_cost_rates",
                        "allow_project_cost_rate_overrides",
                        "allow_task_cost_rate_overrides",
                        "allow_member_billing_rates",
                        "allow_project_billing_rate_overrides",
                        "allow_task_billing_rate_overrides",
                        "time_billable_by_default",
                        "allow_project_budget_overrides",
                        "allow_milestone_budgets",
                        "allow_task_budgets",
                        "allow_budget_overrun",
                        "require_expense_approval",
                        "allow_expense_attachments",
                        "allow_billable_expenses",
                        "expenses_billable_by_default",
                        "amounts_include_tax",
                        "allow_project_tax_overrides",
                        "tax_labour",
                        "tax_expenses",
                        "forecast_include_planned_tasks",
                        "forecast_include_unassigned_work",
                        "forecast_include_proposed_expenses",
                    ],
                    true,
                )
            ) {
                $value = array_key_exists($key, $input) ? $input[$key] : false;
                $output[$key] = in_array($value, [true, 1, "1"], true);
            } elseif (
                "finance" === $group &&
                in_array(
                    $key,
                    [
                        "currency_decimal_places",
                        "budget_warning_threshold",
                        "budget_critical_threshold",
                        "minimum_costable_minutes",
                        "time_rounding_interval",
                    ],
                    true,
                )
            ) {
                $output[$key] = absint($value ?? $defaults[$key]);
            } elseif (
                "finance" === $group &&
                in_array(
                    $key,
                    [
                        "default_hourly_cost_rate",
                        "overtime_cost_multiplier",
                        "default_hourly_billing_rate",
                        "default_budget_amount",
                        "default_expense_markup",
                        "default_tax_rate",
                    ],
                    true,
                )
            ) {
                $decimal = str_replace(",", ".", (string) ($value ?? $defaults[$key]));
                $output[$key] = is_numeric($decimal) ? number_format((float) $decimal, 2, ".", "") : "0.00";
            } elseif (
                "finance" === $group &&
                in_array(
                    $key,
                    ["currency_decimal_separator", "currency_thousands_separator", "tax_name", "default_currency"],
                    true,
                )
            ) {
                $output[$key] = array_key_exists($key, $input)
                    ? SanitizationHelper::text((string) $input[$key], (string) $defaults[$key])
                    : $defaults[$key];
            } elseif (is_bool($defaults[$key])) {
                $value = array_key_exists($key, $input) ? $input[$key] : false;
                if (!in_array($value, [true, false, 1, 0, "1", "0"], true)) {
                    return $this->invalid_field($key);
                }
                $output[$key] = in_array($value, [true, 1, "1"], true);
            } elseif (isset($choices[$key])) {
                if ("finance" === $group && !array_key_exists($key, $input)) {
                    $output[$key] = $defaults[$key];
                } elseif (!is_string($value) || !array_key_exists($value, $choices[$key])) {
                    return $this->invalid_field($key);
                } else {
                    $output[$key] = $value;
                }
            } elseif (is_string($value)) {
                $output[$key] =
                    $key === "root_description"
                        ? SanitizationHelper::textarea($value)
                        : SanitizationHelper::text($value);
            }
        }
        return $output;
    }
    /**
     * Handle invalid field error.
     *
     * @param string $key The field key.
     * @return WP_Error The error object.
     * @since 1.0.0
     */
    private function invalid_field(string $key): WP_Error {
        return new WP_Error(
            "projectpress_settings_value_invalid",
            sprintf(__("Invalid setting: %s. No settings were saved.", "projectpress"), $key),
        );
    }
    /**
     * Save general settings.
     *
     * @since 1.0.0
     */
    public function general_save(): void {
        $this->save_group("general", $redirect_tab);
    }
    /**
     * Save client account sequence settings.
     *
     * @since 1.0.0
     */
    public function client_account_sequence_save(): void {
        if (!PermissionHelper::can_any(["manage_options", "projectpress_settings_general_edit"])) {
            wp_die(esc_html__("You are not allowed to change client account numbering.", "projectpress"));
        }
        check_admin_referer("projectpress_client_account_sequence_save");
        $tab = SanitizationHelper::key(wp_unslash($_POST["projectpress_tab"] ?? "general"), "general");
        $redirect_tab = "client" === $tab ? "client" : "general";

        $next = absint(wp_unslash($_POST["client_account_number_next"] ?? 1));
        if ($next < 1) {
            $this->redirect_after_save(
                $redirect_tab,
                false,
                __("The next account sequence number must be positive.", "projectpress"),
            );
        }

        $group = Settings::get_group("general", []);
        $format = (string) ($group["client_account_number_format"] ?? "{prefix}-{number}");
        $prefix = (string) ($group["client_account_number_prefix"] ?? "CLI");
        $length = absint($group["client_account_number_length"] ?? 5);
        $number = str_pad((string) $next, max(1, $length), "0", STR_PAD_LEFT);
        $generated = str_replace(
            ["{prefix}", "{number}", "{year}", "{year_short}", "{month}", "{day}"],
            [$prefix, $number, gmdate("Y"), gmdate("y"), gmdate("m"), gmdate("d")],
            $format,
        );

        $existing = DBHelper::get_row("clients", ["account_number" => $generated]);
        if (is_array($existing)) {
            $this->redirect_after_save(
                $redirect_tab,
                false,
                __("That sequence value would generate an account number already in use.", "projectpress"),
            );
        }

        $group["client_account_number_next"] = $next;
        $result = Settings::set_group("general", $group);
        $tab = SanitizationHelper::key(wp_unslash($_POST["projectpress_tab"] ?? "general"), "general");
        $redirect_tab = "client" === $tab ? "client" : "general";
        $this->redirect_after_save(
            $redirect_tab,
            $result,
            $result
                ? __("Client account sequence updated.", "projectpress")
                : __("Failed to update the client account sequence.", "projectpress"),
        );
    }
    /**
     * Save projects settings.
     *
     * @since 1.0.0
     */
    public function projects_save(): void {
        $this->save_group("projects");
    }
    /**
     * Save work settings.
     *
     * @since 1.0.0
     */
    public function work_save(): void {
        $this->save_group("work");
    }
    /**
     * Save finance settings.
     *
     * @since 1.0.0
     */
    public function finance_save(): void {
        $this->save_group("finance");
    }
    /**
     * Save layout settings.
     *
     * @since 1.0.0
     */
    public function layout_save(): void {
        $this->save_group("layout");
    }
    /**
     * Save notifications settings.
     *
     * @since 1.0.0
     */
    public function notifications_save(): void {
        $this->save_group("notifications");
    }
    /**
     * Save activity settings.
     *
     * @since 1.0.0
     */
    public function activity_save(): void {
        $this->save_group("activity");
    }
    /**
     * Save content settings.
     *
     * @since 1.0.0
     */
    public function content_save(): void {
        $this->save_group("content");
    }
    /**
     * Save reporting settings.
     *
     * @since 1.0.0
     */
    public function reporting_save(): void {
        $this->save_group("reporting");
    }
    /**
     * Save API settings.
     *
     * @since 1.0.0
     */
    public function api_save(): void {
        $this->save_group("api");
    }
    /**
     * Save settings based on the action specified in the request.
     *
     * @return void
     * @since 1.0.0
     */
    public function save_settings(): void {
        $action = SanitizationHelper::key(wp_unslash($_POST["action"] ?? ""));
        foreach (
            [
                "general",
                "projects",
                "work",
                "finance",
                "layout",
                "access",
                "notifications",
                "activity",
                "content",
                "reporting",
                "api",
            ]
            as $group
        ) {
            if ("projectpress_save_" . $group . "_settings" === $action) {
                $this->{$group . "_save"}();
                return;
            }
        }
        wp_die(esc_html__("Unknown ProjectPress settings action.", "projectpress"));
    }
    /**
     * Save a specific group of settings.
     *
     * @param string $group The settings group to save.
     * @param string|null $redirect_tab The tab to redirect to after saving.
     *
     * @since 1.0.0
     */
    private function save_group(string $group, ?string $redirect_tab = null): void {
        if (!PermissionHelper::can_any(["manage_options", "projectpress_settings_" . $group . "_edit"])) {
            wp_die(esc_html__("You are not allowed to change these ProjectPress settings.", "projectpress"));
        }
        check_admin_referer("projectpress_save_" . $group . "_settings");
        $input = wp_unslash($_POST["projectpress_" . $group] ?? []);
        $clean = $this->sanitize_group($group, $input);
        if (is_wp_error($clean)) {
            $this->redirect_after_save($redirect_tab ?? $group, false, $clean->get_error_message());
        }
        if ("work" === $group && !Defaults::migrate_work_settings()) {
            $this->redirect_after_save(
                $redirect_tab ?? $group,
                false,
                __("Work settings could not be migrated. No new settings were saved.", "projectpress"),
            );
        }
        $existing = Settings::get_group($group, []);
        if ("general" === $group) {
            if (array_key_exists("client_account_number_next", $input)) {
                $clean["client_account_number_next"] = absint($input["client_account_number_next"]);
            } else {
                $clean["client_account_number_next"] = absint(
                    $existing["client_account_number_next"] ?? $clean["client_account_number_start"],
                );
            }
            $client_count = DBHelper::count("clients");
            if (
                0 === $client_count &&
                absint($existing["client_account_number_next"] ?? 1) ===
                    absint($existing["client_account_number_start"] ?? 1)
            ) {
                $clean["client_account_number_next"] = absint($clean["client_account_number_start"]);
            }
        }
        $result = Settings::set_group($group, array_merge($existing, $clean));
        $this->redirect_after_save(
            $redirect_tab ?? $group,
            $result,
            $result
                ? __("ProjectPress settings saved successfully.", "projectpress")
                : __("Failed to save ProjectPress settings.", "projectpress"),
        );
    }
    /**
     * Save access settings.
     *
     * @since 1.0.0
     */
    public function access_save(): void {
        if (!current_user_can("manage_options")) {
            wp_die(esc_html__("Only trusted administrators can change global role grants.", "projectpress"));
        }
        check_admin_referer("projectpress_save_access_settings");
        $result = Roles::save_settings_grants(wp_unslash($_POST["projectpress_access"] ?? []));
        $this->redirect_after_save(
            "access",
            !is_wp_error($result),
            is_wp_error($result) ? $result->get_error_message() : __("ProjectPress role grants saved.", "projectpress"),
        );
    }
    /**
     * Redirect after saving settings.
     *
     * @param string $tab The tab to redirect to.
     * @param bool $success Whether the save was successful.
     * @param string $message The message to display after redirect.
     *
     * @since 1.0.0
     */
    private function redirect_after_save(string $tab, bool $success, string $message): void {
        wp_safe_redirect(
            UrlHelper::admin_page("projectpress", [
                "group" => "settings",
                "tab" => $tab,
                $success ? "settings_saved" : "settings_failed" => "1",
                "settings_message" => rawurlencode($message),
            ]),
        );
        exit();
    }
}
