<?php
/**
 * Canonical ProjectPress default values.
 *
 * @package ProjectPress\Includes\Core
 */
namespace ProjectPress\Includes\Core;

use ProjectPress\Includes\Settings\SettingsManager;
use ProjectPress\Includes\Functions\Helpers\DBHelper;
use ProjectPress\Includes\Functions\Helpers\LoggerHelper;
use ProjectPress\Includes\Pages\Taxonomies;

if (!defined("ABSPATH")) {
    exit();
}

final class Defaults {
    public const PROJECT_STATUS_DEFAULT = "planning";
    public const PROJECT_PRIORITY_DEFAULT = "normal";
    public const PROJECT_VISIBILITY_DEFAULT = "private";

    /**
     * Get canonical project status labels.
     *
     * @return array<string, string>
     */
    public static function project_status_labels(): array {
        return [
            "planning" => "Planning",
            "pending" => "Pending",
            "active" => "Active",
            "on_hold" => "On Hold",
            "in_review" => "In Review",
            "completed" => "Completed",
            "cancelled" => "Cancelled",
            "archived" => "Archived",
        ];
    }

    /**
     * Move legacy global work defaults without replacing configured destination values.
     *
     * @return bool Whether migration succeeded.
     */
    public static function migrate_work_settings(): bool {
        $projects = SettingsManager::get_group("projects", false) ?? [];
        $keys = array_keys(self::default_settings()["work"]);
        $legacy = array_intersect_key($projects, array_flip($keys));
        if (!$legacy) {
            return true;
        }
        $work = SettingsManager::get_group("work", false) ?? [];
        if (!SettingsManager::set_group("work", array_merge($legacy, $work))) {
            return false;
        }
        return SettingsManager::set_group("projects", array_diff_key($projects, $legacy));
    }
    /**
     * Constructor for the Defaults class.
     *
     * @since 1.0.0
     */
    public function __construct() {
        // Initialize default values here.
    }
    /**
     * Install all default values for the plugin.
     *
     * @return void
     * @since 1.0.0
     */
    public static function install_defaults(): void {
        self::default_terms();
    }
    /**
     * Seed canonical classification terms and term meta during activation.
     *
     * @return void
     * @since 1.0.0
     */
    public static function default_terms(): void {
        $terms = [
            "pp_project_category" => [
                "Technology" => [
                    "slug" => "technology",
                    "description" => "Projects concerning software, infrastructure and digital systems.",
                    "_pp_colour" => "#2563eb",
                    "_pp_available" => ["project"],
                ],
                "Operations" => [
                    "slug" => "operations",
                    "description" => "Projects concerning internal processes and service delivery.",
                    "_pp_colour" => "#15803d",
                    "_pp_available" => ["project"],
                ],
                "Marketing" => [
                    "slug" => "marketing",
                    "description" => "Projects concerning campaigns, promotion and audience engagement.",
                    "_pp_colour" => "#db2777",
                    "_pp_available" => ["project"],
                ],
                "Design" => [
                    "slug" => "design",
                    "description" => "Projects concerning visual design and user experience.",
                    "_pp_colour" => "#7c3aed",
                    "_pp_available" => ["project"],
                ],
                "Finance" => [
                    "slug" => "finance",
                    "description" => "Projects concerning financial processes and management.",
                    "_pp_colour" => "#b45309",
                    "_pp_available" => ["project"],
                ],
                "Compliance" => [
                    "slug" => "compliance",
                    "description" => "Projects concerning regulatory obligations and organisational standards.",
                    "_pp_colour" => "#475569",
                    "_pp_available" => ["project"],
                ],
            ],
            "pp_project_label" => [
                "Internal" => [
                    "slug" => "internal",
                    "description" => "Work intended primarily for internal stakeholders.",
                    "_pp_colour" => "#475569",
                    "_pp_available" => ["project"],
                ],
                "Client-facing" => [
                    "slug" => "client-facing",
                    "description" => "Work involving client deliverables or experiences.",
                    "_pp_colour" => "#2563eb",
                    "_pp_available" => ["project"],
                ],
                "Cross-functional" => [
                    "slug" => "cross-functional",
                    "description" => "Work involving multiple departments or disciplines.",
                    "_pp_colour" => "#7c3aed",
                    "_pp_available" => ["project"],
                ],
                "Innovation" => [
                    "slug" => "innovation",
                    "description" => "Work exploring new approaches, products or capabilities.",
                    "_pp_colour" => "#0891b2",
                    "_pp_available" => ["project"],
                ],
                "Process Improvement" => [
                    "slug" => "process-improvement",
                    "description" => "Work improving the efficiency or quality of existing processes.",
                    "_pp_colour" => "#15803d",
                    "_pp_available" => ["project"],
                ],
                "External Dependency" => [
                    "slug" => "external-dependency",
                    "description" => "Work involving dependencies on external organisations or services.",
                    "_pp_colour" => "#b45309",
                    "_pp_available" => ["project"],
                ],
            ],
            "pp_status" => [
                "Planning" => [
                    "slug" => "planning",
                    "description" => "Work is being planned.",
                    "_pp_colour" => "#64748b",
                    "_pp_available" => ["project"],
                ],
                "Pending" => [
                    "slug" => "pending",
                    "description" => "Work is awaiting action.",
                    "_pp_colour" => "#b45309",
                    "_pp_available" => ["project", "deployment", "quote", "invoice", "payment"],
                ],
                "Active" => [
                    "slug" => "active",
                    "description" => "Work is active.",
                    "_pp_colour" => "#2563eb",
                    "_pp_available" => ["project", "milestone", "sprint", "test_case"],
                ],
                "On Hold" => [
                    "slug" => "on_hold",
                    "description" => "Work is temporarily paused.",
                    "_pp_colour" => "#c2410c",
                    "_pp_available" => ["project"],
                ],
                "In Review" => [
                    "slug" => "in_review",
                    "description" => "Work is awaiting review.",
                    "_pp_colour" => "#7c3aed",
                    "_pp_available" => ["project"],
                ],
                "Completed" => [
                    "slug" => "completed",
                    "description" => "Work has been completed.",
                    "_pp_colour" => "#15803d",
                    "_pp_available" => [
                        "project",
                        "milestone",
                        "requirement",
                        "feature",
                        "story",
                        "issue",
                        "test_cycle",
                        "sprint",
                        "release",
                    ],
                ],
                "Cancelled" => [
                    "slug" => "cancelled",
                    "description" => "Work has been cancelled.",
                    "_pp_colour" => "#475569",
                    "_pp_available" => [
                        "project",
                        "milestone",
                        "feature",
                        "story",
                        "issue",
                        "dependency",
                        "test_cycle",
                        "sprint",
                        "release",
                        "deployment",
                        "quote",
                        "invoice",
                    ],
                ],
                "Archived" => [
                    "slug" => "archived",
                    "description" => "The record is archived.",
                    "_pp_colour" => "#475569",
                    "_pp_available" => ["project", "license", "composition", "sbom"],
                ],
                "To Do" => [
                    "slug" => "todo",
                    "description" => "Work has not started.",
                    "_pp_colour" => "#64748b",
                    "_pp_available" => ["task"],
                ],
                "In Progress" => [
                    "slug" => "in_progress",
                    "description" => "Work is in progress.",
                    "_pp_colour" => "#2563eb",
                    "_pp_available" => [
                        "task",
                        "milestone",
                        "requirement",
                        "feature",
                        "story",
                        "issue",
                        "bug",
                        "test_cycle",
                        "sprint",
                        "deployment",
                    ],
                ],
                "Blocked" => [
                    "slug" => "blocked",
                    "description" => "Work cannot proceed.",
                    "_pp_colour" => "#dc2626",
                    "_pp_available" => ["task", "dependency"],
                ],
                "Done" => [
                    "slug" => "done",
                    "description" => "Work is finished.",
                    "_pp_colour" => "#15803d",
                    "_pp_available" => ["task"],
                ],
                "Planned" => [
                    "slug" => "planned",
                    "description" => "Work is planned.",
                    "_pp_colour" => "#64748b",
                    "_pp_available" => ["milestone", "feature", "test_cycle", "sprint", "release"],
                ],
                "Draft" => [
                    "slug" => "draft",
                    "description" => "The record is a draft.",
                    "_pp_colour" => "#64748b",
                    "_pp_available" => [
                        "requirement",
                        "test_case",
                        "quote",
                        "invoice",
                        "expense",
                        "composition",
                        "sbom",
                    ],
                ],
                "Approved" => [
                    "slug" => "approved",
                    "description" => "The record is approved.",
                    "_pp_colour" => "#15803d",
                    "_pp_available" => ["requirement", "decision", "expense", "license"],
                ],
                "Rejected" => [
                    "slug" => "rejected",
                    "description" => "The record was rejected.",
                    "_pp_colour" => "#dc2626",
                    "_pp_available" => ["requirement", "decision", "quote", "expense"],
                ],
                "Backlog" => [
                    "slug" => "backlog",
                    "description" => "Work is waiting in the backlog.",
                    "_pp_colour" => "#64748b",
                    "_pp_available" => ["story"],
                ],
                "Ready" => [
                    "slug" => "ready",
                    "description" => "Work is ready to begin.",
                    "_pp_colour" => "#0f766e",
                    "_pp_available" => ["story"],
                ],
                "Open" => [
                    "slug" => "open",
                    "description" => "The record is open.",
                    "_pp_colour" => "#2563eb",
                    "_pp_available" => ["risk", "issue", "dependency"],
                ],
                "Monitoring" => [
                    "slug" => "monitoring",
                    "description" => "The risk is being monitored.",
                    "_pp_colour" => "#b45309",
                    "_pp_available" => ["risk"],
                ],
                "Mitigated" => [
                    "slug" => "mitigated",
                    "description" => "The risk has been mitigated.",
                    "_pp_colour" => "#15803d",
                    "_pp_available" => ["risk"],
                ],
                "Resolved" => [
                    "slug" => "resolved",
                    "description" => "The record is resolved.",
                    "_pp_colour" => "#15803d",
                    "_pp_available" => ["issue", "dependency", "bug"],
                ],
                "Closed" => [
                    "slug" => "closed",
                    "description" => "The record is closed.",
                    "_pp_colour" => "#475569",
                    "_pp_available" => ["risk", "issue", "bug"],
                ],
                "Proposed" => [
                    "slug" => "proposed",
                    "description" => "The decision is proposed.",
                    "_pp_colour" => "#2563eb",
                    "_pp_available" => ["decision"],
                ],
                "Superseded" => [
                    "slug" => "superseded",
                    "description" => "The decision was superseded.",
                    "_pp_colour" => "#475569",
                    "_pp_available" => ["decision"],
                ],
                "New" => [
                    "slug" => "new",
                    "description" => "The bug is new.",
                    "_pp_colour" => "#2563eb",
                    "_pp_available" => ["bug"],
                ],
                "Triaged" => [
                    "slug" => "triaged",
                    "description" => "The bug was triaged.",
                    "_pp_colour" => "#7c3aed",
                    "_pp_available" => ["bug"],
                ],
                "Deprecated" => [
                    "slug" => "deprecated",
                    "description" => "The record is deprecated.",
                    "_pp_colour" => "#475569",
                    "_pp_available" => ["test_case", "composition"],
                ],
                "In Preparation" => [
                    "slug" => "in_preparation",
                    "description" => "The release is being prepared.",
                    "_pp_colour" => "#2563eb",
                    "_pp_available" => ["release"],
                ],
                "Released" => [
                    "slug" => "released",
                    "description" => "The release was published.",
                    "_pp_colour" => "#15803d",
                    "_pp_available" => ["release"],
                ],
                "Succeeded" => [
                    "slug" => "succeeded",
                    "description" => "The deployment succeeded.",
                    "_pp_colour" => "#15803d",
                    "_pp_available" => ["deployment"],
                ],
                "Failed" => [
                    "slug" => "failed",
                    "description" => "The operation failed.",
                    "_pp_colour" => "#dc2626",
                    "_pp_available" => ["deployment", "payment"],
                ],
                "Rolled Back" => [
                    "slug" => "rolled_back",
                    "description" => "The deployment was rolled back.",
                    "_pp_colour" => "#7c3aed",
                    "_pp_available" => ["deployment"],
                ],
                "Available" => [
                    "slug" => "available",
                    "description" => "The environment is available.",
                    "_pp_colour" => "#15803d",
                    "_pp_available" => ["environment"],
                ],
                "Maintenance" => [
                    "slug" => "maintenance",
                    "description" => "The environment is in maintenance.",
                    "_pp_colour" => "#b45309",
                    "_pp_available" => ["environment"],
                ],
                "Unavailable" => [
                    "slug" => "unavailable",
                    "description" => "The environment is unavailable.",
                    "_pp_colour" => "#dc2626",
                    "_pp_available" => ["environment"],
                ],
                "Sent" => [
                    "slug" => "sent",
                    "description" => "The financial record was sent.",
                    "_pp_colour" => "#2563eb",
                    "_pp_available" => ["quote", "invoice"],
                ],
                "Accepted" => [
                    "slug" => "accepted",
                    "description" => "The quote was accepted.",
                    "_pp_colour" => "#15803d",
                    "_pp_available" => ["quote"],
                ],
                "Expired" => [
                    "slug" => "expired",
                    "description" => "The financial record expired.",
                    "_pp_colour" => "#475569",
                    "_pp_available" => ["quote"],
                ],
                "Part Paid" => [
                    "slug" => "part_paid",
                    "description" => "The invoice is partially paid.",
                    "_pp_colour" => "#b45309",
                    "_pp_available" => ["invoice"],
                ],
                "Paid" => [
                    "slug" => "paid",
                    "description" => "The record is paid.",
                    "_pp_colour" => "#15803d",
                    "_pp_available" => ["invoice", "payment", "expense"],
                ],
                "Overdue" => [
                    "slug" => "overdue",
                    "description" => "The invoice is overdue.",
                    "_pp_colour" => "#dc2626",
                    "_pp_available" => ["invoice"],
                ],
                "Processing" => [
                    "slug" => "processing",
                    "description" => "The payment is processing.",
                    "_pp_colour" => "#2563eb",
                    "_pp_available" => ["payment"],
                ],
                "Refunded" => [
                    "slug" => "refunded",
                    "description" => "The payment was refunded.",
                    "_pp_colour" => "#7c3aed",
                    "_pp_available" => ["payment"],
                ],
                "Submitted" => [
                    "slug" => "submitted",
                    "description" => "The expense was submitted.",
                    "_pp_colour" => "#2563eb",
                    "_pp_available" => ["expense"],
                ],
                "Reimbursed" => [
                    "slug" => "reimbursed",
                    "description" => "The expense was reimbursed.",
                    "_pp_colour" => "#0f766e",
                    "_pp_available" => ["expense"],
                ],
                "Verified" => [
                    "slug" => "verified",
                    "description" => "The composition was verified.",
                    "_pp_colour" => "#15803d",
                    "_pp_available" => ["composition"],
                ],
                "Generated" => [
                    "slug" => "generated",
                    "description" => "The SBOM was generated.",
                    "_pp_colour" => "#2563eb",
                    "_pp_available" => ["sbom"],
                ],
                "Validated" => [
                    "slug" => "validated",
                    "description" => "The SBOM was validated.",
                    "_pp_colour" => "#15803d",
                    "_pp_available" => ["sbom"],
                ],
            ],
            "pp_priority" => [
                "Low" => [
                    "slug" => "low",
                    "description" => "Low priority.",
                    "_pp_colour" => "#64748b",
                    "_pp_available" => ["project", "task", "requirement", "risk", "issue", "bug", "test_case"],
                ],
                "Normal" => [
                    "slug" => "normal",
                    "description" => "Normal priority.",
                    "_pp_colour" => "#2563eb",
                    "_pp_available" => ["project", "task", "requirement", "risk", "issue", "bug", "test_case"],
                ],
                "Medium" => [
                    "slug" => "medium",
                    "description" => "Medium priority.",
                    "_pp_colour" => "#2563eb",
                    "_pp_available" => ["risk"],
                ],
                "High" => [
                    "slug" => "high",
                    "description" => "High priority.",
                    "_pp_colour" => "#ea580c",
                    "_pp_available" => ["project", "task", "requirement", "risk", "issue", "bug", "test_case"],
                ],
                "Urgent" => [
                    "slug" => "urgent",
                    "description" => "Urgent priority.",
                    "_pp_colour" => "#dc2626",
                    "_pp_available" => ["project", "task", "requirement", "issue", "bug"],
                ],
                "Critical" => [
                    "slug" => "critical",
                    "description" => "Critical priority.",
                    "_pp_colour" => "#dc2626",
                    "_pp_available" => ["risk", "bug"],
                ],
            ],
            "pp_document_type" => [
                "Specification" => [
                    "slug" => "specification",
                    "description" => "Requirements, technical specifications and acceptance criteria.",
                    "_pp_colour" => "#2563eb",
                    "_pp_icon" => "fa-solid fa-file-lines",
                ],
                "Plan" => [
                    "slug" => "plan",
                    "description" => "Project, delivery and implementation plans.",
                    "_pp_colour" => "#7c3aed",
                    "_pp_icon" => "fa-solid fa-list-check",
                ],
                "Guide" => [
                    "slug" => "guide",
                    "description" => "Instructions, procedures and reference documentation.",
                    "_pp_colour" => "#0891b2",
                    "_pp_icon" => "fa-solid fa-book-open",
                ],
                "Report" => [
                    "slug" => "report",
                    "description" => "Progress, analysis and project outcome reports.",
                    "_pp_colour" => "#15803d",
                    "_pp_icon" => "fa-solid fa-chart-column",
                ],
                "Meeting Record" => [
                    "slug" => "meeting-record",
                    "description" => "Meeting agendas, minutes and recorded actions.",
                    "_pp_colour" => "#b45309",
                    "_pp_icon" => "fa-solid fa-clipboard",
                ],
                "Policy" => [
                    "slug" => "policy",
                    "description" => "Policies, standards and governance documentation.",
                    "_pp_colour" => "#475569",
                    "_pp_icon" => "fa-solid fa-scale-balanced",
                ],
            ],
            "pp_project_type" => [
                "Development" => [
                    "slug" => "development",
                    "description" => "Creating or extending software, products and systems.",
                    "_pp_colour" => "#2563eb",
                    "_pp_icon" => "fa-solid fa-code",
                ],
                "Implementation" => [
                    "slug" => "implementation",
                    "description" => "Introducing an existing solution, service or process.",
                    "_pp_colour" => "#0891b2",
                    "_pp_icon" => "fa-solid fa-gears",
                ],
                "Maintenance" => [
                    "slug" => "maintenance",
                    "description" => "Maintaining and improving existing products or services.",
                    "_pp_colour" => "#b45309",
                    "_pp_icon" => "fa-solid fa-screwdriver-wrench",
                ],
                "Research" => [
                    "slug" => "research",
                    "description" => "Investigating opportunities, requirements and possible solutions.",
                    "_pp_colour" => "#7c3aed",
                    "_pp_icon" => "fa-solid fa-magnifying-glass",
                ],
                "Migration" => [
                    "slug" => "migration",
                    "description" => "Moving data, systems or services between environments.",
                    "_pp_colour" => "#c2410c",
                    "_pp_icon" => "fa-solid fa-right-left",
                ],
                "Operational" => [
                    "slug" => "operational",
                    "description" => "Coordinating ongoing business or service activities.",
                    "_pp_colour" => "#15803d",
                    "_pp_icon" => "fa-solid fa-business-time",
                ],
            ],
            "pp_expense_type" => [
                "Travel" => [
                    "slug" => "travel",
                    "description" => "Travel and transportation costs.",
                    "_pp_colour" => "#2563eb",
                    "_pp_icon" => "fa-solid fa-plane",
                    "_pp_available" => ["expense"],
                ],
                "Accommodation" => [
                    "slug" => "accommodation",
                    "description" => "Hotels and temporary accommodation.",
                    "_pp_colour" => "#0891b2",
                    "_pp_icon" => "fa-solid fa-bed",
                    "_pp_available" => ["expense"],
                ],
                "Equipment" => [
                    "slug" => "equipment",
                    "description" => "Hardware, tools and equipment purchases.",
                    "_pp_colour" => "#475569",
                    "_pp_icon" => "fa-solid fa-screwdriver-wrench",
                    "_pp_available" => ["expense"],
                ],
                "Software" => [
                    "slug" => "software",
                    "description" => "Software subscriptions and licences.",
                    "_pp_colour" => "#7c3aed",
                    "_pp_icon" => "fa-solid fa-code",
                    "_pp_available" => ["expense"],
                ],
                "Materials" => [
                    "slug" => "materials",
                    "description" => "Consumables and project materials.",
                    "_pp_colour" => "#b45309",
                    "_pp_icon" => "fa-solid fa-boxes-stacked",
                    "_pp_available" => ["expense"],
                ],
                "Marketing" => [
                    "slug" => "marketing",
                    "description" => "Advertising and promotional costs.",
                    "_pp_colour" => "#db2777",
                    "_pp_icon" => "fa-solid fa-bullhorn",
                    "_pp_available" => ["expense"],
                ],
                "Subcontractor" => [
                    "slug" => "subcontractor",
                    "description" => "External labour and subcontractor costs.",
                    "_pp_colour" => "#0f766e",
                    "_pp_icon" => "fa-solid fa-people-arrows",
                    "_pp_available" => ["expense"],
                ],
                "Reimbursable" => [
                    "slug" => "reimbursable",
                    "description" => "Costs that can be reimbursed.",
                    "_pp_colour" => "#15803d",
                    "_pp_icon" => "fa-solid fa-hand-holding-dollar",
                    "_pp_available" => ["expense"],
                ],
                "Internal" => [
                    "slug" => "internal",
                    "description" => "Internal project expenses.",
                    "_pp_colour" => "#64748b",
                    "_pp_icon" => "fa-solid fa-building",
                    "_pp_available" => ["expense"],
                ],
            ],
            "pp_expense_category" => [
                "Travel" => [
                    "slug" => "travel",
                    "description" => "Transport, flights and vehicle costs.",
                    "_pp_colour" => "#2563eb",
                    "_pp_icon" => "fa-solid fa-car",
                    "_pp_available" => ["expense"],
                ],
                "Meals" => [
                    "slug" => "meals",
                    "description" => "Meals and hospitality.",
                    "_pp_colour" => "#b45309",
                    "_pp_icon" => "fa-solid fa-utensils",
                    "_pp_available" => ["expense"],
                ],
                "Accommodation" => [
                    "slug" => "accommodation",
                    "description" => "Hotel and accommodation costs.",
                    "_pp_colour" => "#0891b2",
                    "_pp_icon" => "fa-solid fa-bed",
                    "_pp_available" => ["expense"],
                ],
                "Software" => [
                    "slug" => "software",
                    "description" => "Subscriptions, licences and software purchases.",
                    "_pp_colour" => "#7c3aed",
                    "_pp_icon" => "fa-solid fa-laptop-code",
                    "_pp_available" => ["expense"],
                ],
                "Equipment" => [
                    "slug" => "equipment",
                    "description" => "Hardware and equipment.",
                    "_pp_colour" => "#475569",
                    "_pp_icon" => "fa-solid fa-tools",
                    "_pp_available" => ["expense"],
                ],
                "Materials" => [
                    "slug" => "materials",
                    "description" => "Materials and consumables.",
                    "_pp_colour" => "#0f766e",
                    "_pp_icon" => "fa-solid fa-box",
                    "_pp_available" => ["expense"],
                ],
                "Marketing" => [
                    "slug" => "marketing",
                    "description" => "Marketing and advertising expenditure.",
                    "_pp_colour" => "#db2777",
                    "_pp_icon" => "fa-solid fa-bullhorn",
                    "_pp_available" => ["expense"],
                ],
                "Contractors" => [
                    "slug" => "contractors",
                    "description" => "Contractor and specialist services.",
                    "_pp_colour" => "#0f766e",
                    "_pp_icon" => "fa-solid fa-helmet-safety",
                    "_pp_available" => ["expense"],
                ],
            ],
            "pp_budget_type" => [
                "Fixed Amount" => [
                    "slug" => "fixed",
                    "description" => "A fixed monetary budget.",
                    "_pp_colour" => "#2563eb",
                    "_pp_icon" => "fa-solid fa-coins",
                    "_pp_available" => ["project", "milestone", "task", "expense"],
                ],
                "Time Budget" => [
                    "slug" => "hours",
                    "description" => "A budget measured in hours.",
                    "_pp_colour" => "#0891b2",
                    "_pp_icon" => "fa-solid fa-clock",
                    "_pp_available" => ["project", "milestone", "task"],
                ],
                "Cost Budget" => [
                    "slug" => "cost",
                    "description" => "A budget measured by estimated or actual cost.",
                    "_pp_colour" => "#b45309",
                    "_pp_icon" => "fa-solid fa-calculator",
                    "_pp_available" => ["project", "milestone", "task", "expense"],
                ],
                "Recurring Budget" => [
                    "slug" => "recurring",
                    "description" => "A budget that repeats over a period.",
                    "_pp_colour" => "#7c3aed",
                    "_pp_icon" => "fa-solid fa-arrows-rotate",
                    "_pp_available" => ["project", "milestone", "task"],
                ],
            ],
            "pp_revenue_category" => [
                "Consulting" => [
                    "slug" => "consulting",
                    "description" => "Professional consulting revenue.",
                    "_pp_colour" => "#2563eb",
                    "_pp_icon" => "fa-solid fa-user-tie",
                    "_pp_available" => ["quote", "invoice", "payment"],
                ],
                "Product Sales" => [
                    "slug" => "product-sales",
                    "description" => "Revenue from product sales.",
                    "_pp_colour" => "#15803d",
                    "_pp_icon" => "fa-solid fa-box",
                    "_pp_available" => ["quote", "invoice", "payment"],
                ],
                "Subscription" => [
                    "slug" => "subscription",
                    "description" => "Recurring subscription revenue.",
                    "_pp_colour" => "#7c3aed",
                    "_pp_icon" => "fa-solid fa-arrows-rotate",
                    "_pp_available" => ["quote", "invoice", "payment"],
                ],
                "Licensing" => [
                    "slug" => "licensing",
                    "description" => "Software or intellectual property licence revenue.",
                    "_pp_colour" => "#0891b2",
                    "_pp_icon" => "fa-solid fa-file-signature",
                    "_pp_available" => ["quote", "invoice", "payment"],
                ],
                "Support" => [
                    "slug" => "support",
                    "description" => "Support and maintenance revenue.",
                    "_pp_colour" => "#0f766e",
                    "_pp_icon" => "fa-solid fa-headset",
                    "_pp_available" => ["quote", "invoice", "payment"],
                ],
                "Training" => [
                    "slug" => "training",
                    "description" => "Training and workshop revenue.",
                    "_pp_colour" => "#b45309",
                    "_pp_icon" => "fa-solid fa-chalkboard-user",
                    "_pp_available" => ["quote", "invoice", "payment"],
                ],
                "Maintenance" => [
                    "slug" => "maintenance",
                    "description" => "Ongoing maintenance revenue.",
                    "_pp_colour" => "#475569",
                    "_pp_icon" => "fa-solid fa-screwdriver-wrench",
                    "_pp_available" => ["quote", "invoice", "payment"],
                ],
                "Other" => [
                    "slug" => "other",
                    "description" => "Other revenue not covered by a specific category.",
                    "_pp_colour" => "#64748b",
                    "_pp_icon" => "fa-solid fa-circle-dollar-to-slot",
                    "_pp_available" => ["quote", "invoice", "payment"],
                ],
            ],
        ];

        foreach ($terms as $taxonomy => $taxonomy_terms) {
            foreach ($taxonomy_terms as $name => $data) {
                $existing = term_exists($data["slug"], $taxonomy);
                $result =
                    $existing ?:
                    wp_insert_term($name, $taxonomy, ["slug" => $data["slug"], "description" => $data["description"]]);
                if (is_wp_error($result)) {
                    continue;
                }
                $term_id = is_array($result) ? (int) $result["term_id"] : (int) $result;
                update_term_meta($term_id, "_pp_colour", $data["_pp_colour"]);
                update_term_meta($term_id, "_pp_icon", $data["_pp_icon"]);
                update_term_meta($term_id, "_pp_sort_order", 0);
                update_term_meta($term_id, "_pp_enabled", 1);
                update_term_meta($term_id, "_pp_available", $data["_pp_available"]);
            }
        }
    }
    /**
     * Install the default settings for the plugin.
     *
     * @return void
     * @since 1.0.0
     */
    public static function install_default_settings(): void {
        if (!self::migrate_work_settings()) {
            wp_die("ProjectPress work settings could not be migrated. Existing values have been retained.");
        }
        $default_settings = self::default_settings();

        foreach ($default_settings as $section => $settings) {
            $existing = SettingsManager::get_group($section);
            $group_settings = is_array($existing) ? $existing : [];

            foreach ($settings as $key => $value) {
                if (!array_key_exists($key, $group_settings)) {
                    $group_settings[$key] = $value;
                }
            }

            if (!SettingsManager::set_group($section, $group_settings)) {
                wp_die("ProjectPress default settings could not be saved.");
            }
        }
    }
    /**
     * Get the plugin default settings.
     *
     * @return array<string, array<string, mixed>>
     * @since 1.0.0
     */
    public static function default_settings(): array {
        return [
            "setup" => [
                "first_install_complete" => false,
                "onboarding_steps_complete" => 0,
            ],
            "general" => [
                "root_name" => "ProjectPress",
                "root_description" => "Project management powered by ProjectPress.",
                "root_slug" => "projectpress",
                "permalink" => "%project_root%/%module_type%/%module_post%",
                "client_account_numbers_enabled" => true,
                "client_account_number_format" => "{prefix}-{number}",
                "client_account_number_prefix" => "CLI",
                "client_account_number_start" => 1,
                "client_account_number_length" => 5,
                "client_account_number_next" => 1,
                "client_account_number_manual" => false,
            ],
            "projects" => [
                "default_status" => "planning",
                "default_priority" => "normal",
                "default_visibility" => self::PROJECT_VISIBILITY_DEFAULT,
                "project_default_type_id" => 0,
                "project_default_owner_policy" => "creator",
                "project_default_owner_id" => 0,
                "project_default_team_id" => 0,
                "project_key_generation_mode" => "automatic_with_manual_override",
                "project_key_prefix" => "",
                "project_slug_generation" => "from_name_with_manual_override",
                "frontend_landing_destination" => "projects",
                "backend_landing_destination" => "projects",
                "project_default_workspace_tab" => "overview",
                "frontend_projects_per_page" => 20,
                "backend_projects_per_page" => 20,
                "project_list_order_by" => "updated_at",
                "project_list_order" => "DESC",
                "project_list_include_archived" => false,
                "project_date_format" => "inherit",
                "project_date_format_custom" => "",
                "project_time_format" => "inherit",
                "project_time_format_custom" => "",
                "project_week_start" => "inherit",
                "project_working_days" => [1, 2, 3, 4, 5],
                "project_working_hours_per_day" => 8,
                "project_allow_calendar_overrides" => false,
            ],
            "work" => [
                "default_task_status" => "todo",
                "default_task_priority" => "normal",
                "default_milestone_status" => "planned",
                "default_requirement_status" => "draft",
                "default_feature_status" => "planned",
                "default_story_status" => "backlog",
            ],
            "layout" => [
                "workspace_compact_header" => false,
                "workspace_show_activity" => true,
                "dashboard_show_summary" => true,
            ],
            "notifications" => [
                "enabled" => true,
                "assignment_notifications" => true,
                "due_date_notifications" => true,
                "milestone_notifications" => true,
            ],
            "activity" => [
                "enabled" => true,
            ],
            "tools" => [
                "debug_logging" => false,
                "console_logging" => false,
            ],
            "content" => [
                "discussion_publication_state" => "publish",
                "note_publication_state" => "publish",
                "document_publication_state" => "publish",
            ],
            "reporting" => [
                "show_totals" => true,
                "show_status_breakdown" => true,
            ],
            "api" => [
                "resources_enabled" => true,
                "writes_enabled" => true,
            ],
            "finance" => [
                "enable_costing" => true,
                "enable_billable_time" => true,
                "enable_budgets" => true,
                "enable_expenses" => true,
                "enable_taxes" => false,
                "enable_forecasting" => true,
                "enable_profitability" => true,
                "default_currency" => "GBP",
                "currency_position" => "before",
                "currency_decimal_places" => 2,
                "currency_decimal_separator" => ".",
                "currency_thousands_separator" => ",",
                "negative_amount_format" => "minus",
                "default_hourly_cost_rate" => "0.00",
                "allow_member_cost_rates" => true,
                "allow_project_cost_rate_overrides" => true,
                "allow_task_cost_rate_overrides" => false,
                "overtime_cost_multiplier" => "1.50",
                "default_hourly_billing_rate" => "0.00",
                "allow_member_billing_rates" => true,
                "allow_project_billing_rate_overrides" => true,
                "allow_task_billing_rate_overrides" => false,
                "time_billable_by_default" => true,
                "default_budget_type" => "none",
                "default_budget_amount" => "0.00",
                "allow_project_budget_overrides" => true,
                "allow_milestone_budgets" => true,
                "allow_task_budgets" => false,
                "budget_warning_threshold" => 80,
                "budget_critical_threshold" => 100,
                "allow_budget_overrun" => true,
                "child_project_budget_treatment" => "roll_up",
                "minimum_costable_minutes" => 1,
                "time_rounding_interval" => 1,
                "time_rounding_method" => "exact",
                "unapproved_time_treatment" => "estimated_only",
                "require_expense_approval" => true,
                "allow_expense_attachments" => true,
                "allow_billable_expenses" => true,
                "expenses_billable_by_default" => false,
                "default_expense_markup" => "0.00",
                "tax_name" => "VAT",
                "default_tax_rate" => "0.00",
                "amounts_include_tax" => false,
                "allow_project_tax_overrides" => true,
                "tax_labour" => true,
                "tax_expenses" => true,
                "forecast_basis" => "planned_work",
                "forecast_include_planned_tasks" => true,
                "forecast_include_unassigned_work" => true,
                "forecast_include_proposed_expenses" => false,
                "project_owner_finance_visibility" => "summary",
            ],
        ];
    }
    /**
     * Delete all default terms for the plugin's taxonomies.
     *
     * @return void
     * @since 1.0.0
     */
    public static function delete_default_terms(): void {
        $taxonomies = array_unique(
            array_merge(get_taxonomies([], "names"), ["pp_document_type", "pp_status", "pp_priority"]),
        );
        foreach ($taxonomies as $taxonomy) {
            if (0 !== strpos((string) $taxonomy, "pp_")) {
                continue;
            }

            $terms = get_terms([
                "taxonomy" => $taxonomy,
                "hide_empty" => false,
                "fields" => "ids",
            ]);

            if (is_wp_error($terms) || empty($terms)) {
                continue;
            }

            foreach ($terms as $term_id) {
                wp_delete_term((int) $term_id, $taxonomy);
            }
        }
    }
    /**
     * Define default file types.
     *
     * This method inserts the default file types into the database.
     *
     * @return void
     * @since 1.0.0
     */
    public static function default_file_type(): void {
        $file_types = [
            "3DS" => [
                "slug" => "3ds",
                "description" => "3D Studio Scene",
            ],
            "3G2" => [
                "slug" => "3g2",
                "description" => "3GPP2 Multimedia File",
            ],
            "3GP" => [
                "slug" => "3gp",
                "description" => "3GPP Multimedia File",
            ],
            "7Z" => [
                "slug" => "7z",
                "description" => "7-Zip Compressed File",
            ],
            "AAC" => [
                "slug" => "aac",
                "description" => "Advanced Audio Coding",
            ],
            "ACCDB" => [
                "slug" => "accdb",
                "description" => "Access 2007 Database",
            ],
            "AE" => [
                "slug" => "ae",
                "description" => "Adobe After Effects",
            ],
            "AEP" => [
                "slug" => "aep",
                "description" => "After Effects Project",
            ],
            "AEPX" => [
                "slug" => "aepx",
                "description" => "After Effects XML Project",
            ],
            "AI" => [
                "slug" => "ai",
                "description" => "Adobe Illustrator",
            ],
            "AIF" => [
                "slug" => "aif",
                "description" => "Audio Interchange File Format",
            ],
            "AIFF" => [
                "slug" => "aiff",
                "description" => "Audio Interchange File Format",
            ],
            "ALAC" => [
                "slug" => "alac",
                "description" => "Apple Lossless Audio Codec",
            ],
            "AMR" => [
                "slug" => "amr",
                "description" => "Adaptive Multi-Rate Codec",
            ],
            "AN" => [
                "slug" => "an",
                "description" => "Adobe Animate",
            ],
            "APK" => [
                "slug" => "apk",
                "description" => "Android Package",
            ],
            "APP" => [
                "slug" => "app",
                "description" => "Application Package",
            ],
            "AR" => [
                "slug" => "ar",
                "description" => "Adobe Aero",
            ],
            "ARJ" => [
                "slug" => "arj",
                "description" => "ARJ Compressed File",
            ],
            "ARW" => [
                "slug" => "arw",
                "description" => "Sony Digital Camera Image",
            ],
            "AU" => [
                "slug" => "au",
                "description" => "Adobe Audition",
            ],
            "AVI" => [
                "slug" => "avi",
                "description" => "Audio Video Interleave",
            ],
            "AZW" => [
                "slug" => "azw",
                "description" => "Amazon Kindle eBook",
            ],
            "BAK" => [
                "slug" => "bak",
                "description" => "Backup File",
            ],
            "BASH" => [
                "slug" => "bash",
                "description" => "Bash Script File",
            ],
            "BAT" => [
                "slug" => "bat",
                "description" => "Batch File",
            ],
            "BIN" => [
                "slug" => "bin",
                "description" => "OS Disk Image",
            ],
            "BLEND" => [
                "slug" => "blend",
                "description" => "Blender Project File",
            ],
            "BMP" => [
                "slug" => "bmp",
                "description" => "Blender Project File",
            ],
            "C" => [
                "slug" => "c",
                "description" => "C Source File",
            ],
            "C++" => [
                "slug" => "c-plus-plus",
                "description" => "C++ Source File",
            ],
            "C4D" => [
                "slug" => "c4d",
                "description" => "Cinema 4D Project",
            ],
            "CER" => [
                "slug" => "cer",
                "description" => "Internet Security Certificate",
            ],
            "CFG" => [
                "slug" => "cfg",
                "description" => "Configuration File",
            ],
            "CGI" => [
                "slug" => "cgi",
                "description" => "Common Gateway Interface Script",
            ],
            "CH" => [
                "slug" => "ch",
                "description" => "Adobe Character Animator",
            ],
            "CPP" => [
                "slug" => "cpp",
                "description" => "C++ Source Code",
            ],
            "CR2" => [
                "slug" => "cr2",
                "description" => "Canon Raw Image",
            ],
            "CRT" => [
                "slug" => "crt",
                "description" => "Security Certificate",
            ],
            "CS" => [
                "slug" => "cs",
                "description" => "C# Source File",
            ],
            "CSS" => [
                "slug" => "css",
                "description" => "Cascading Style Sheets",
            ],
            "CSV" => [
                "slug" => "csv",
                "description" => "Comma-Separated Values",
            ],
            "CUE" => [
                "slug" => "cue",
                "description" => "Disk Image Cue Sheet",
            ],
            "DAE" => [
                "slug" => "dae",
                "description" => "Digital Asset Exchange",
            ],
            "DB" => [
                "slug" => "db",
                "description" => "Database File",
            ],
            "DEB" => [
                "slug" => "deb",
                "description" => "Debian Software Package",
            ],
            "DJVU" => [
                "slug" => "djvu",
                "description" => "DjVu Document",
            ],
            "DLL" => [
                "slug" => "dll",
                "description" => "Dynamic Link Library",
            ],
            "DMG" => [
                "slug" => "dmg",
                "description" => "Apple Disk Image",
            ],
            "DN" => [
                "slug" => "dn",
                "description" => "Adobe Dimension Project",
            ],
            "DNG" => [
                "slug" => "dng",
                "description" => "Digital Negative Image",
            ],
            "DOC" => [
                "slug" => "doc",
                "description" => "Microsoft Word Document",
            ],
            "DOCX" => [
                "slug" => "docx",
                "description" => "Microsoft Word Open XML Document",
            ],
            "DRV" => [
                "slug" => "drv",
                "description" => "Device Driver",
            ],
            "DSD" => [
                "slug" => "dsd",
                "description" => "Super Audio CD",
            ],
            "DW" => [
                "slug" => "dw",
                "description" => "Autodesk Drawing File",
            ],
            "EPS" => [
                "slug" => "eps",
                "description" => "Encapsulated PostScript",
            ],
            "EPUB" => [
                "slug" => "epub",
                "description" => "ePublication File",
            ],
            "EXE" => [
                "slug" => "exe",
                "description" => "Executable File",
            ],
            "FBX" => [
                "slug" => "fbx",
                "description" => "Autodesk Filmbox Format",
            ],
            "FIG" => [
                "slug" => "fig",
                "description" => "Figma",
            ],
            "FLAC" => [
                "slug" => "flac",
                "description" => "Free Lossless Audio Codec",
            ],
            "FLV" => [
                "slug" => "flv",
                "description" => "Flash Video File",
            ],
            "FNT" => [
                "slug" => "fnt",
                "description" => "Font File",
            ],
            "FON" => [
                "slug" => "fon",
                "description" => "Font File",
            ],
            "FR" => [
                "slug" => "fr",
                "description" => "Adobe FrameMaker File",
            ],
            "GEOJSON" => [
                "slug" => "geojson",
                "description" => "Geographic JSON File",
            ],
            "GIF" => [
                "slug" => "gif",
                "description" => "Graphics Interchange Format",
            ],
            "GLB" => [
                "slug" => "glb",
                "description" => "GL Transmission Format (Binary)",
            ],
            "GLTF" => [
                "slug" => "gltf",
                "description" => "GL Transmission Format",
            ],
            "GPG" => [
                "slug" => "gpg",
                "description" => "GNU Privacy Guard File",
            ],
            "GPX" => [
                "slug" => "gpx",
                "description" => "GPS Exchange Format",
            ],
            "GZ" => [
                "slug" => "gz",
                "description" => "Gzip Compressed File",
            ],
            "H5" => [
                "slug" => "h5",
                "description" => "HDF5 File Format",
            ],
            "HDF5" => [
                "slug" => "hdf5",
                "description" => "Hierarchical Data Format",
            ],
            "HTM" => [
                "slug" => "htm",
                "description" => "HyperText Markup Language",
            ],
            "HTML" => [
                "slug" => "html",
                "description" => "HyperText Markup Language",
            ],
            "IC" => [
                "slug" => "ic",
                "description" => "Adobe InCopy",
            ],
            "ICO" => [
                "slug" => "ico",
                "description" => "Windows Icon File",
            ],
            "ID" => [
                "slug" => "id",
                "description" => "Adobe InDesign",
            ],
            "IMG" => [
                "slug" => "img",
                "description" => "Disk Image File",
            ],
            "INI" => [
                "slug" => "ini",
                "description" => "Initialization File",
            ],
            "ISO" => [
                "slug" => "iso",
                "description" => "Disc Image File",
            ],
            "JAVA" => [
                "slug" => "java",
                "description" => "Java Source File",
            ],
            "JPEG" => [
                "slug" => "jpeg",
                "description" => "JPEG Image",
            ],
            "JPG" => [
                "slug" => "jpg",
                "description" => "JPEG Image",
            ],
            "JS" => [
                "slug" => "js",
                "description" => "JavaScript File",
            ],
            "JSON" => [
                "slug" => "json",
                "description" => "JavaScript Object Notation",
            ],
            "JSX" => [
                "slug" => "jsx",
                "description" => "JavaScript XML",
            ],
            "KEY" => [
                "slug" => "key",
                "description" => "Apple Keynote File",
            ],
            "KML" => [
                "slug" => "kml",
                "description" => "Keyhole Markup Language",
            ],
            "KMZ" => [
                "slug" => "kmz",
                "description" => "Compressed KML File",
            ],
            "LOG" => [
                "slug" => "log",
                "description" => "Log File",
            ],
            "LOTTIE" => [
                "slug" => "lottie",
                "description" => "Lottie Animation File",
            ],
            "LR" => [
                "slug" => "lr",
                "description" => "Adobe Lightroom",
            ],
            "LRC" => [
                "slug" => "lrc",
                "description" => "Lyrics File - Adobe Audition",
            ],
            "LXO" => [
                "slug" => "lxo",
                "description" => "Luxology Modo Scene",
            ],
            "M4A" => [
                "slug" => "m4a",
                "description" => "MPEG-4 Audio",
            ],
            "M4V" => [
                "slug" => "m4v",
                "description" => "MPEG-4 Video",
            ],
            "MA" => [
                "slug" => "ma",
                "description" => "Autodesk Maya ASCII Scene",
            ],
            "MAT" => [
                "slug" => "mat",
                "description" => "MATLAB Data File",
            ],
            "MAX" => [
                "slug" => "max",
                "description" => "3ds Max Scene File",
            ],
            "MB" => [
                "slug" => "mb",
                "description" => "Maya Binary Scene File",
            ],
            "MDB" => [
                "slug" => "mdb",
                "description" => "Microsoft Access Database",
            ],
            "ME" => [
                "slug" => "me",
                "description" => "Adobe Media Encoder",
            ],
            "MKV" => [
                "slug" => "mkv",
                "description" => "Matroska Video File",
            ],
            "MO" => [
                "slug" => "mo",
                "description" => "Machine Object File",
            ],
            "MOBI" => [
                "slug" => "mobi",
                "description" => "Kindle eBook",
            ],
            "MOGRT" => [
                "slug" => "mogrt",
                "description" => "Motion Graphics Template",
            ],
            "MOV" => [
                "slug" => "mov",
                "description" => "Apple QuickTime Movie",
            ],
            "MP3" => [
                "slug" => "mp3",
                "description" => "MP3 Audio File",
            ],
            "MP4" => [
                "slug" => "mp4",
                "description" => "MPEG-4 Video File",
            ],
            "MPG" => [
                "slug" => "mpg",
                "description" => "MPEG Video File",
            ],
            "MSG" => [
                "slug" => "msg",
                "description" => "Outlook Email Message",
            ],
            "MSI" => [
                "slug" => "msi",
                "description" => "Microsoft Installer Package",
            ],
            "MTL" => [
                "slug" => "mtl",
                "description" => "Material Template Library",
            ],
            "NEF" => [
                "slug" => "nef",
                "description" => "Nikon Electronic Format",
            ],
            "OBB" => [
                "slug" => "obb",
                "description" => "Opaque Binary Blob",
            ],
            "OBJ" => [
                "slug" => "obj",
                "description" => "Wavefront 3D Object",
            ],
            "ODP" => [
                "slug" => "odp",
                "description" => "OpenDocument Presentation",
            ],
            "ODS" => [
                "slug" => "ods",
                "description" => "OpenDocument Spreadsheet",
            ],
            "ODT" => [
                "slug" => "odt",
                "description" => "OpenDocument Text",
            ],
            "OGG" => [
                "slug" => "ogg",
                "description" => "Ogg Vorbis Audio",
            ],
            "ONNX" => [
                "slug" => "onnx",
                "description" => "Open Neural Network Exchange",
            ],
            "OPUS" => [
                "slug" => "opus",
                "description" => "Opus Audio Format",
            ],
            "ORF" => [
                "slug" => "orf",
                "description" => "Olympus Raw File",
            ],
            "OST" => [
                "slug" => "ost",
                "description" => "Outlook Offline Data",
            ],
            "OTF" => [
                "slug" => "otf",
                "description" => "OpenType Font",
            ],
            "P" => [
                "slug" => "p",
                "description" => "PowerPoint Presentation",
            ],
            "PAT" => [
                "slug" => "pat",
                "description" => "Pattern File",
            ],
            "PB" => [
                "slug" => "pb",
                "description" => "TensorFlow Model File",
            ],
            "PCM" => [
                "slug" => "pcm",
                "description" => "Pulse-Code Modulation",
            ],
            "PDF" => [
                "slug" => "pdf",
                "description" => "Portable Document Format",
            ],
            "PEF" => [
                "slug" => "pef",
                "description" => "Pentax Raw Image",
            ],
            "PEM" => [
                "slug" => "pem",
                "description" => "Cryptographic Key File",
            ],
            "PFX" => [
                "slug" => "pfx",
                "description" => "Personal Information Exchange File",
            ],
            "PHP" => [
                "slug" => "php",
                "description" => "PHP Script",
            ],
            "PKG" => [
                "slug" => "pkg",
                "description" => "Mac OS X Installer",
            ],
            "PL" => [
                "slug" => "pl",
                "description" => "Adobe Prelude",
            ],
            "PLY" => [
                "slug" => "ply",
                "description" => "3D Scan File (Polygon File Format)",
            ],
            "PNG" => [
                "slug" => "png",
                "description" => "Portable Network Graphics",
            ],
            "PPT" => [
                "slug" => "ppt",
                "description" => "PowerPoint Presentation",
            ],
            "PPTX" => [
                "slug" => "pptx",
                "description" => "PowerPoint Open XML Presentation",
            ],
            "PR" => [
                "slug" => "pr",
                "description" => "Adobe Premiere Pro",
            ],
            "PRJ" => [
                "slug" => "prj",
                "description" => "Project Dependency File",
            ],
            "PRPROJ" => [
                "slug" => "prproj",
                "description" => "Premiere Pro Project",
            ],
            "PS" => [
                "slug" => "ps",
                "description" => "Adobe Photoshop",
            ],
            "PS1" => [
                "slug" => "ps1",
                "description" => "PowerShell Script",
            ],
            "PSC" => [
                "slug" => "psc",
                "description" => "Adobe Presenter Content",
            ],
            "PSD" => [
                "slug" => "psd",
                "description" => "Adobe Photoshop Document",
            ],
            "PSDT" => [
                "slug" => "psdt",
                "description" => "Photoshop Template",
            ],
            "PST" => [
                "slug" => "pst",
                "description" => "Outlook Email Backup",
            ],
            "PSX" => [
                "slug" => "psx",
                "description" => "Adobe Photoshop Extended",
            ],
            "PT" => [
                "slug" => "pt",
                "description" => "Microsoft PowerPoint File",
            ],
            "PTH" => [
                "slug" => "pth",
                "description" => "PyTorch Model File",
            ],
            "PTX" => [
                "slug" => "ptx",
                "description" => "Pro Tools Session File",
            ],
            "PY" => [
                "slug" => "py",
                "description" => "Python Script",
            ],
            "RAF" => [
                "slug" => "raf",
                "description" => "Fujifilm RAW File",
            ],
            "RAR" => [
                "slug" => "rar",
                "description" => "RAR Archive",
            ],
            "RAW" => [
                "slug" => "raw",
                "description" => "Raw Image File",
            ],
            "RB" => [
                "slug" => "rb",
                "description" => "Ruby Script",
            ],
            "RDATA" => [
                "slug" => "rdata",
                "description" => "R Language Data File",
            ],
            "RESUME" => [
                "slug" => "resume",
                "description" => "Resume File",
            ],
            "RM" => [
                "slug" => "rm",
                "description" => "RealMedia File",
            ],
            "RMVB" => [
                "slug" => "rmvb",
                "description" => "RealMedia Variable Bitrate",
            ],
            "RPM" => [
                "slug" => "rpm",
                "description" => "Red Hat Linux Package",
            ],
            "RTF" => [
                "slug" => "rtf",
                "description" => "Rich Text Format",
            ],
            "RU" => [
                "slug" => "ru",
                "description" => "Adobe Rush Project",
            ],
            "RVT" => [
                "slug" => "rvt",
                "description" => "Revit Project File",
            ],
            "SAFARIEXTZ" => [
                "slug" => "safariextz",
                "description" => "Safari Extension",
            ],
            "SAV" => [
                "slug" => "sav",
                "description" => "SPSS Data File",
            ],
            "SCPT" => [
                "slug" => "scpt",
                "description" => "AppleScript Script File",
            ],
            "SDF" => [
                "slug" => "sdf",
                "description" => "Structured Data File",
            ],
            "SFX" => [
                "slug" => "sfx",
                "description" => "Self-Extracting Archive",
            ],
            "SH" => [
                "slug" => "sh",
                "description" => "Shell Script",
            ],
            "SHP" => [
                "slug" => "shp",
                "description" => "ESRI Shapefile",
            ],
            "SKETCH" => [
                "slug" => "sketch",
                "description" => "Sketch Design File",
            ],
            "SKP" => [
                "slug" => "skp",
                "description" => "SketchUp File",
            ],
            "SLDPRT" => [
                "slug" => "sldprt",
                "description" => "SolidWorks Part File",
            ],
            "SLDX" => [
                "slug" => "sldx",
                "description" => "PowerPoint Slide Show File",
            ],
            "SP" => [
                "slug" => "sp",
                "description" => "Adobe Soundbooth Project",
            ],
            "SQL" => [
                "slug" => "sql",
                "description" => "Structured Query Language File",
            ],
            "STEP" => [
                "slug" => "step",
                "description" => "STEP 3D File Format",
            ],
            "STL" => [
                "slug" => "stl",
                "description" => "Stereolithography File",
            ],
            "SVG" => [
                "slug" => "svg",
                "description" => "Scalable Vector Graphics",
            ],
            "SWF" => [
                "slug" => "swf",
                "description" => "Shockwave Flash File",
            ],
            "SYS" => [
                "slug" => "sys",
                "description" => "System File",
            ],
            "TAR" => [
                "slug" => "tar",
                "description" => "Unix Archive File",
            ],
            "TEMP" => [
                "slug" => "temp",
                "description" => "Temporary File",
            ],
            "TFLITE" => [
                "slug" => "tflite",
                "description" => "TensorFlow Lite Model",
            ],
            "TGA" => [
                "slug" => "tga",
                "description" => "Targa Graphic File",
            ],
            "THMX" => [
                "slug" => "thmx",
                "description" => "Office Theme File",
            ],
            "TIF" => [
                "slug" => "tif",
                "description" => "Tagged Image File Format",
            ],
            "TIFF" => [
                "slug" => "tiff",
                "description" => "Tagged Image File Format",
            ],
            "TMP" => [
                "slug" => "tmp",
                "description" => "Temporary File",
            ],
            "TORRENT" => [
                "slug" => "torrent",
                "description" => "Torrent File",
            ],
            "TS" => [
                "slug" => "ts",
                "description" => "TypeScript File",
            ],
            "TSX" => [
                "slug" => "tsx",
                "description" => "TypeScript XML File",
            ],
            "TTF" => [
                "slug" => "ttf",
                "description" => "TrueType Font",
            ],
            "TXT" => [
                "slug" => "txt",
                "description" => "Text File",
            ],
            "USD" => [
                "slug" => "usd",
                "description" => "Pixar Universal Scene Description",
            ],
            "USDA" => [
                "slug" => "usda",
                "description" => "Pixar USD ASCII",
            ],
            "USDC" => [
                "slug" => "usdc",
                "description" => "Pixar USD ASCII",
            ],
            "USDZ" => [
                "slug" => "usdz",
                "description" => "Universal Scene Description Zip",
            ],
            "VHD" => [
                "slug" => "vhd",
                "description" => "Virtual Hard Disk (Microsoft)",
            ],
            "VHDX" => [
                "slug" => "vhdx",
                "description" => "Virtual Hard Disk Extended",
            ],
            "VOB" => [
                "slug" => "vob",
                "description" => "DVD Video File",
            ],
            "VTT" => [
                "slug" => "vtt",
                "description" => "Web Video Text Tracks",
            ],
            "W" => [
                "slug" => "w",
                "description" => "Microsoft Word File",
            ],
            "WAV" => [
                "slug" => "wav",
                "description" => "Waveform Audio File",
            ],
            "WEBM" => [
                "slug" => "webm",
                "description" => "Web Media File",
            ],
            "WEBP" => [
                "slug" => "webp",
                "description" => "Web Image Format",
            ],
            "WMA" => [
                "slug" => "wma",
                "description" => "Windows Media Audio",
            ],
            "WMV" => [
                "slug" => "wmv",
                "description" => "Windows Media Video",
            ],
            "WOFF" => [
                "slug" => "woff",
                "description" => "Web Open Font Format",
            ],
            "X" => [
                "slug" => "x",
                "description" => "Microsoft Excel Chart",
            ],
            "XCF" => [
                "slug" => "xcf",
                "description" => "GIMP Image File",
            ],
            "XD" => [
                "slug" => "xd",
                "description" => "Adobe XD",
            ],
            "XLS" => [
                "slug" => "xls",
                "description" => "Excel Spreadsheet",
            ],
            "XLSX" => [
                "slug" => "xlsx",
                "description" => "Excel Open XML Spreadsheet",
            ],
            "XML" => [
                "slug" => "xml",
                "description" => "eXtensible Markup Language",
            ],
            "YML" => [
                "slug" => "yml",
                "description" => "YAML Configuration File",
            ],
            "ZIP" => [
                "slug" => "zip",
                "description" => "ZIP Archive",
            ],
        ];

        foreach ($file_types as $name => $data) {
            if (!term_exists($name, "modpress_file_type")) {
                $result = wp_insert_term($name, "modpress_file_type", [
                    "slug" => $data["slug"],
                    "description" => $data["description"],
                ]);
                if (is_wp_error($result)) {
                    LoggerHelper::write_log(
                        "ModPress: Failed to create file type term " . $name . ": " . $result->get_error_message(),
                    );
                }
            }
        }
    }
}
