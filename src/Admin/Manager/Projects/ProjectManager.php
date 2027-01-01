<?php
/**
 * Individual project workspace manager.
 *
 * @package ProjectPress
 * @subpackage Admin/Manager/Projects
 * @since 1.0.0
 */
//prettier-ignore
namespace ProjectPress\Admin\Manager\Projects;

use DateTimeInterface;
use ProjectPress\Admin\Manager\Manager;
use ProjectPress\Assets\Assets;
use ProjectPress\Includes\Functions\Helpers\DataTablesHelper;
use ProjectPress\Includes\Functions\Helpers\ChartJSHelper;
use ProjectPress\Includes\Functions\Helpers\KanbanHelper;
use ProjectPress\Includes\Functions\Helpers\RoadmapHelper;
use ProjectPress\Includes\Functions\Helpers\RequestHelper;
use ProjectPress\Includes\Functions\Helpers\SanitizationHelper;
use ProjectPress\Includes\Functions\Helpers\WizardHelper;
use ProjectPress\Includes\Project\Core\Project as DomainProject;
use ProjectPress\Includes\Project\Core\ProjectPermissions;
use ProjectPress\Includes\Project\Core\TeamRepository;
use ProjectPress\Includes\Project\Integration\ProjectExtensionRegistry;
use ProjectPress\Includes\Project\ProjectManager as DomainProjectManager;
use ProjectPress\Includes\Project\Tracking\ActivityRepository;
use ProjectPress\Includes\Settings\Settings;
use ProjectPress\Admin\Manager\Projects\Communication;
use ProjectPress\Admin\Manager\Projects\ProjectOverview;
use ProjectPress\Admin\Manager\Projects\ProjectWorkspaceHeader;


if (!defined("ABSPATH")) {
	exit();
}

/**
 * Coordinates the individual project workspace.
 */
final class ProjectManager extends Manager {
	/**
	 * Project manager service.
	 *
	 * @var DomainProjectManager
	 * @since 1.0.0
	 */
	private DomainProjectManager $projects;
	/**
	 * Project permissions handler.
	 *
	 * @var ProjectPermissions
	 * @since 1.0.0
	 */
	private ProjectPermissions $permissions;

	/**
	 * Resolved project record.
	 *
	 * @var DomainProject|null
	 * @since 1.0.0
	 */
	private ?DomainProject $project = null;

	/**
	 * Team repository.
	 *
	 * @var TeamRepository
	 * @since 1.0.0
	 */
	private TeamRepository $teams;

	/**
	 * Activity repository.
	 *
	 * @var ActivityRepository
	 * @since 1.0.0
	 */
	private ActivityRepository $activity;

	/**
	 * Global project list and lifecycle handler.
	 *
	 * @var Project
	 * @since 1.0.0
	 */
	private Project $global_projects;
	/**
	 * Project wizard handler.
	 *
	 * @var ProjectWizard
	 * @since 1.0.0
	 */
	private ProjectWizard $project_wizard;
	/**
	 * Project overview handler.
	 *
	 * @var ProjectOverview
	 * @since 1.0.0
	 */
	private ProjectOverview $overview;

	/**
	 * Global category handler.
	 *
	 * @var Categories
	 * @since 1.0.0
	 */
	private Categories $categories;

	/**
	 * Global tag handler.
	 *
	 * @var Tags
	 * @since 1.0.0
	 */
	private Tags $tags;

	/**
	 * Global type handler.
	 *
	 * @var Types
	 * @since 1.0.0
	 */
	private Types $types;

	/**
	 * Global label handler.
	 *
	 * @var Labels
	 * @since 1.0.0
	 */
	private Labels $labels;

	/**
	 * Global team handler.
	 *
	 * @var Teams
	 * @since 1.0.0
	 */
	private Teams $global_teams;

	/**
	 * Global field handler.
	 *
	 * @var Fields
	 * @since 1.0.0
	 */
	private Fields $fields;

	/**
	 * Global clients manager.
	 *
	 * @var Clients
	 * @since 1.0.0
	 */
	private Clients $clients;

	/**
	 * @var Teams
	 * @since 1.0.0
	 */
	private Teams $members;

	/**
	 * @var Tasks
	 * @since 1.0.0
	 */
	private Tasks $tasks;
	private TaskWizard $task_wizard;

	/**
	 * @var Milestones
	 * @since 1.0.0
	 */
	private Milestones $milestones;

	/**
	 * @var Planning
	 * @since 1.0.0
	 */
	private Planning $planning;

	/**
	 * @var Collaboration
	 * @since 1.0.0
	 */
	private Collaboration $collaboration;

	/**
	 * @var WorkspaceContent
	 * @since 1.0.0
	 */
	private WorkspaceContent $content;

	/**
	 * @var Requirements
	 * @since 1.0.0
	 */
	private Requirements $requirements;

	/**
	 * @var Features
	 * @since 1.0.0
	 */
	private Features $features;

	/**
	 * @var UserStories
	 * @since 1.0.0
	 */
	private UserStories $stories;

	/**
	 * @var Backlog
	 * @since 1.0.0
	 */
	private Backlog $backlog;

	/**
	 * @var Governance
	 * @since 1.0.0
	 */
	private Governance $governance;

	/**
	 * @var Quality
	 * @since 1.0.0
	 */
	private Quality $quality;

	/**
	 * @var Delivery
	 * @since 1.0.0
	 */
	private Delivery $delivery;

	/**
	 * @var Communication
	 * @since 1.0.0
	 */
	private Communication $communication;

	/**
	 * @var Reporting
	 * @since 1.0.0
	 */
	private Reporting $reporting;
	private CostsBudgets $costs;
	private ComponentLibrary $component_library;

	/**
	 * @var Composition
	 * @since 1.0.0
	 */
	private Composition $composition;
	private SBOM $sbom;

	/**
	 * Workspace tabs.
	 *
	 * @var array<string, string>
	 * @since 1.0.0
	 */
	private array $tabs = [
		// Overview
		'overview' => 'Overview',

		// Work
		'tasks' => 'Tasks',
		'backlog' => 'Backlog',
		'milestones' => 'Milestones',
		'planning' => 'Timeline',
		'calendar' => 'Calendar',
		'requirements' => 'Requirements',
		'features' => 'Features',
		'user-stories' => 'User Stories',

		// Collaboration
		'discussions' => 'Discussions',
		'notes' => 'Notes',
		'files' => 'Files',
		'documents' => 'Documents',
		'members' => 'Team',
		'communication' => 'Communication',

		// Management
		'governance' => 'Issues & Risks',
		'cost' => 'Costs & Budget',
		'sbom' => 'Software Components',
		'quality' => 'Quality',
		'delivery' => 'Delivery',
		'composition' => 'Composition',
		'reporting' => 'Reports',

		// Actions
		'activity' => 'Activity',
		'settings' => 'Settings',
	];

	/**
	 * Constructor.
	 *
	 * @return void
	 * @since 1.0.0
	 */
	public function __construct() {
		/**
		 * Initialize the page
		 * 
		 * @since 1.0.0
		 */
		$this->page = "project-manager";
		/**
		 * Initialize the projects manager
		 * 
		 * @since 1.0.0
		 */
		$this->projects = DomainProjectManager::get_instance();
		/**
		 * Initialize the permissions
		 * 
		 * @since 1.0.0
		 */
		$permissions = new ProjectPermissions();
		/**
		 * Initialize the project permissions handler
		 * 
		 * @since 1.0.0
		 */
		$this->permissions = $permissions;
		/**
		 * Initialize the repositories and managers
		 * 
		 * @since 1.0.0
		 */
		$this->teams = new TeamRepository();
		/**
		 * Initialize the activity repository
		 * 
		 * @since 1.0.0
		 */
		$this->activity = new ActivityRepository();
		/**
		 * Initialize the members manager
		 * 
		 * @since 1.0.0
		 */
		$this->members = new Teams($this->projects, $permissions);
		/**
		 * Initialize the global projects manager
		 * 
		 * @since 1.0.0
		 */
		$this->global_projects = new Project($this->projects, $permissions);
		/**
		 * Initialize the project wizard
		 * 
		 * @since 1.0.0
		 */
		$this->project_wizard = new ProjectWizard($this->projects, $permissions);
		/**
		 * Initialize the project overview handler
		 * 
		 * @since 1.0.0
		 */
		$this->overview = new ProjectOverview();
		/**
		 * Initialize the global teams manager
		 * 
		 * @since 1.0.0
		 */
		$this->global_teams = new Teams($this->projects, $permissions);
		/**
		 * Initialize the categories manager
		 * 
		 * @since 1.0.0
		 */
		$this->categories = new Categories();
		/**
		 * Initialize the tags manager
		 * 
		 * @since 1.0.0
		 */
		$this->tags = new Tags();
		/**
		 * Initialize the types manager
		 * 
		 * @since 1.0.0
		 */
		$this->types = new Types();
		/**
		 * Initialize the labels manager
		 * 
		 * @since 1.0.0
		 */
		$this->labels = new Labels();
		/**
		 * Initialize the fields manager
		 * 
		 * @since 1.0.0
		 */
		$this->fields = new Fields();
		/**
		 * Initialize the clients manager
		 * 
		 * @since 1.0.0
		 */
		$this->clients = new Clients();
		/**
		 * Initialize the tasks manager
		 * 
		 * @since 1.0.0
		 */
		$this->tasks = new Tasks($this->projects, $permissions);
		/**
		 * Initialize the task wizard
		 * 
		 * @since 1.0.0
		 */
		$this->task_wizard = new TaskWizard($this->projects, $permissions);
		/**
		 * Initialize the milestones manager
		 * 
		 * @since 1.0.0
		 */
		$this->milestones = new Milestones($this->projects, $permissions);
		/**
		 * Initialize the planning manager
		 * 
		 * @since 1.0.0
		 */
		$this->planning = new Planning($this->projects);
		/**
		 * Initialize the collaboration manager
		 * 
		 * @since 1.0.0
		 */
		$this->collaboration = new Collaboration($this->projects, $permissions);
		/**
		 * Initialize the workspace content manager
		 * 
		 * @since 1.0.0
		 */
		$this->content = new WorkspaceContent($this->projects, $permissions);
		/**
		 * Initialize the requirements manager
		 * 
		 * @since 1.0.0
		 */
		$this->requirements = new Requirements($this->projects, $permissions);
		/**
		 * Initialize the features manager
		 * 
		 * @since 1.0.0
		 */
		$this->features = new Features($this->projects, $permissions);
		/**
		 * Initialize the user stories manager
		 * 
		 * @since 1.0.0
		 */
		$this->stories = new UserStories($this->projects, $permissions);
		/**
		 * Initialize the backlog manager
		 * 
		 * @since 1.0.0
		 */
		$this->backlog = new Backlog();
		/**
		 * Initialize the governance manager
		 * 
		 * @since 1.0.0
		 */
		$this->governance = new Governance($this->projects, $permissions);
		/**
		 * Initialize the quality manager
		 * 
		 * @since 1.0.0
		 */
		$this->quality = new Quality($this->projects, $permissions);
		/**
		 * Initialize the delivery manager
		 * 
		 * @since 1.0.0
		 */
		$this->delivery = new Delivery($this->projects, $permissions);
		/**
		 * Initialize the people communication manager
		 * 
		 * @since 1.0.0
		 */
		$this->communication = new Communication($this->projects, $permissions);
		/**
		 * Initialize the reporting manager
		 * 
		 * @since 1.0.0
		 */
		$this->reporting = new Reporting($this->projects, $permissions);
		/**
		 * Initialize the costs and budgets manager
		 * 
		 * @since 1.0.0
		 */
		$this->costs = new CostsBudgets(null, $permissions);
		/**
		 * Initialize the component library manager
		 * 
		 * @since 1.0.0
		 */
		$this->component_library = new ComponentLibrary();
		/**
		 * Initialize the composition manager
		 * 
		 * @since 1.0.0
		 */
		$this->composition = new Composition($this->projects, $permissions);
		/**
		 * Initialize the SBOM manager
		 * 
		 * @since 1.0.0
		 */
		$this->sbom = new SBOM($this->projects->repository(), $permissions);
		/**
		 * Register the datatables
		 * 
		 * @since 1.0.0
		 */
		$this->register_datatables();

		add_action("admin_post_projectpress_project_save", [$this->project_wizard, "handle_global_save"]);
		add_action("admin_post_projectpress_project_wizard_save", [$this->project_wizard, "handle_save"]);
		add_action("admin_post_projectpress_project_archive", [$this->global_projects, "handle_global_archive"]);
		add_action("admin_post_projectpress_project_restore", [$this->global_projects, "handle_global_restore"]);
		add_action("admin_post_projectpress_project_delete", [$this->global_projects, "handle_global_delete"]);
		add_action("admin_post_projectpress_projects_bulk", [$this->global_projects, "handle_global_bulk"]);
		add_action("admin_post_projectpress_classification_save", [$this->labels, "handle_save"]);
		add_action("admin_post_projectpress_classification_delete", [$this->labels, "handle_delete"]);
		add_action("admin_post_projectpress_team_save", [$this->global_teams, "handle_global_save"]);
		add_action("admin_post_projectpress_team_delete", [$this->global_teams, "handle_global_delete"]);
		add_action("admin_post_projectpress_team_member_save", [$this->global_teams, "handle_global_member_save"]);
		add_action("admin_post_projectpress_team_project_save", [$this->global_teams, "handle_global_project_save"]);
		add_action("admin_post_projectpress_field_save", [$this->fields, "handle_save"]);
		add_action("admin_post_projectpress_field_delete", [$this->fields, "handle_delete"]);
		add_action("admin_post_projectpress_save_client", [$this->clients, "handle_save"]);
		add_action("admin_post_projectpress_delete_client", [$this->clients, "handle_delete"]);
		add_action("admin_post_projectpress_workspace_project_team_assign", [$this->members, "handle_assign"]);
		add_action("admin_post_projectpress_workspace_project_team_create", [$this->members, "handle_project_team_create"]);
        add_action("admin_post_projectpress_team_wizard_create", [$this->members, "handle_team_wizard_create"]);
        add_action("admin_post_projectpress_team_wizard_update", [$this->members, "handle_team_wizard_update"]);
		add_action("admin_post_projectpress_workspace_project_team_remove", [$this->members, "handle_remove"]);
		add_action("admin_post_projectpress_workspace_task_save", [$this->tasks, "handle_save"]);
		add_action("admin_post_projectpress_task_wizard_create", [$this->task_wizard, "handle_save"]);
		add_action("admin_post_projectpress_task_wizard_update", [$this->task_wizard, "handle_save"]);
		add_action("admin_post_projectpress_workspace_task_delete", [$this->tasks, "handle_delete"]);
		add_action("wp_ajax_projectpress_kanban_move", [$this->tasks, "handle_kanban_move"]);
		add_action("admin_post_projectpress_workspace_requirement_save", [$this->requirements, "handle_save"]);
		add_action("admin_post_projectpress_workspace_requirement_delete", [$this->requirements, "handle_delete"]);
		add_action("admin_post_projectpress_workspace_feature_save", [$this->features, "handle_save"]);
		add_action("admin_post_projectpress_workspace_feature_delete", [$this->features, "handle_delete"]);
		add_action("admin_post_projectpress_workspace_story_save", [$this->stories, "handle_save"]);
		add_action("admin_post_projectpress_workspace_story_delete", [$this->stories, "handle_delete"]);
		add_action("admin_post_projectpress_workspace_governance_save", [$this->governance, "handle_save"]);
		add_action("admin_post_projectpress_workspace_governance_delete", [$this->governance, "handle_delete"]);
		add_action("admin_post_projectpress_workspace_quality_save", [$this->quality, "handle_save"]);
		add_action("admin_post_projectpress_workspace_quality_delete", [$this->quality, "handle_delete"]);
		add_action("admin_post_projectpress_workspace_delivery_save", [$this->delivery, "handle_save"]);
		add_action("admin_post_projectpress_workspace_delivery_delete", [$this->delivery, "handle_delete"]);
		add_action("admin_post_projectpress_workspace_people_save", [$this->communication, "handle_save"]);
		add_action("admin_post_projectpress_cost_expense_save", [$this->costs, "handle_expense_save"]);
		add_action("admin_post_projectpress_component_save", [$this->component_library, "handle_save"]);
		add_action("admin_post_projectpress_workspace_people_delete", [$this->communication, "handle_delete"]);
		add_action("admin_post_projectpress_workspace_composition_save", [$this->composition, "handle_save"]);
		add_action("admin_post_projectpress_workspace_composition_delete", [$this->composition, "handle_delete"]);
		add_action("admin_post_projectpress_component_save", [$this->component_library, "handle_save"]);
		add_action("admin_post_projectpress_component_assign", [$this->sbom, "handle_assignment_save"]);
		add_action("admin_post_projectpress_component_assignment_change", [$this->sbom, "handle_assignment_change"]);
		add_action("admin_post_projectpress_component_assignment_remove", [$this->sbom, "handle_assignment_remove"]);
		add_action("admin_post_projectpress_workspace_milestone_save", [$this->milestones, "handle_save"]);
		add_action("admin_post_projectpress_workspace_milestone_delete", [$this->milestones, "handle_delete"]);
		add_action("admin_post_projectpress_workspace_collaboration_save", [$this->collaboration, "handle_save"]);
		add_action("admin_post_projectpress_workspace_collaboration_delete", [$this->collaboration, "handle_delete"]);
		add_action("admin_post_projectpress_workspace_content_save", [$this->content, "handle_save"]);
		add_action("admin_post_projectpress_workspace_content_comment", [$this->content, "handle_comment"]);
		add_action("admin_post_projectpress_workspace_setting_save", [$this->content, "handle_setting_save"]);
		add_action("admin_post_projectpress_workspace_content_delete", [$this->content, "handle_delete"]);
	}
	/**
     * Register the assets for the mod manager.
     *
     * @param Assets $assets Assets instance.
     * @return void
     * @since 1.0.0 
     */
    public function register_assets( Assets $assets ): void {
        $projects_assets = $this->assets("projects");
		$task_assets = $this->assets("tasks");
		foreach ($task_assets["scripts"] as &$task_script) {
			$task_script["deps"] = array_values(array_unique(array_merge(
				(array) ($task_script["deps"] ?? []),
				["projectpress-bootstrap-select"],
			)));
		}
		unset($task_script);
		$milestone_assets = $this->assets("milestones");
		$client_assets = $this->assets("clients");
		$label_assets = $this->assets("labels");
		$team_assets = $this->assets("teams");
		foreach ($team_assets["scripts"] as &$script) {
			$script["deps"] = array_values(array_unique(array_merge(
				(array) ($script["deps"] ?? []),
				["projectpress-bootstrap-select"],
			)));
		}
		unset($script);
		$wizard_assets = $this->assets("wizard");
		$overview_assets = $this->assets("overviews");
		$cost_assets = $this->assets("costs-budgets");
		$backlog_assets = $this->assets("backlog");
		$work_list_assets = $this->assets("work-list");
		$component_library_assets = $this->assets("component-library");
		$sbom_assets = $this->assets("sbom");
        $assets->register_group("project-manager", $projects_assets);
		RoadmapHelper::register_assets($assets, "group", "project-manager");
        $assets->register_tab("projects", $projects_assets);
        $assets->register_tab("projects", $wizard_assets);
        $assets->register_tab("projects", $task_assets);
        $assets->register_tab("projects", $milestone_assets);
		$assets->register_tab("clients", $client_assets);
		$assets->register_tab("labels", $label_assets);
		$assets->register_tab("teams", $team_assets);
		$assets->register_tab("components", $component_library_assets);
        $assets->register_tab("wizard", $wizard_assets);
		$assets->register_project("tasks", $task_assets);
		$assets->register_project("milestones", $milestone_assets);
		$assets->register_project("members", $team_assets);
		$assets->register_project("overview", $overview_assets);
		$assets->register_project("cost", $cost_assets);
		$assets->register_project("backlog", $backlog_assets);
		$assets->register_project("requirements", $work_list_assets);
		$assets->register_project("features", $work_list_assets);
		$assets->register_project("user-stories", $work_list_assets);
		$assets->register_project("sbom", $sbom_assets);
		//WizardHelper::register_assets($assets, "tab", "wizard");
		WizardHelper::register_assets($assets, "group", "project-manager");
		KanbanHelper::register_assets($assets, "p", "tasks");
		KanbanHelper::register_assets($assets, "p", "planning");
		RoadmapHelper::register_assets($assets, "p", "planning");
		RoadmapHelper::register_assets($assets, "p", "tasks");
		RoadmapHelper::register_assets($assets, "p", "milestones");
        DataTablesHelper::register_assets( $assets, 'group', 'project-manager' );
		DataTablesHelper::register_assets($assets, 'p', 'cost');
		ChartJSHelper::register_assets($assets, 'p', 'overview');
		ChartJSHelper::register_assets($assets, 'p', 'planning');
		ChartJSHelper::register_assets($assets, 'p', 'cost');
		DataTablesHelper::register_assets($assets, 'p', 'backlog');
		DataTablesHelper::register_assets($assets, 'p', 'requirements');
		DataTablesHelper::register_assets($assets, 'p', 'features');
		DataTablesHelper::register_assets($assets, 'p', 'user-stories');
		DataTablesHelper::register_assets($assets, 'p', 'sbom');
		DataTablesHelper::register_assets($assets, 'tab', 'components');
		DataTablesHelper::register_assets($assets, 'p', 'sbom');
		DataTablesHelper::register_assets($assets, 'tab', 'components');
		DataTablesHelper::register_assets($assets, 'tab', 'components');

    }
	/**
	 * Register datatables AJAX endpoint.
	 *
	 * @return void
	 * @since 1.0.0
	 */
	public function register_datatables(): void {
		DataTablesHelper::register_ajax_endpoint();
		add_filter(
            "projectpress_datatables_project_row",
            ["\ProjectPress\Admin\Manager\Projects\Project", "format_project_datatable_row"],
            10,
            4,
        );
		add_filter(
            "projectpress_datatables_client_row",
            ["\ProjectPress\Admin\Manager\Projects\Clients", "format_client_datatable_row"],
            10,
            4,
        );
	}

	/**
	 * Render the project workspace.
	 *
	 * @param string $tab Initial workspace tab.
	 * @param string $form Initial workspace form.
	 * @return void
	 */
	public function render(string $tab = "", string $form = ""): void {
		$group = sanitize_key(RequestHelper::get_key("group", ""));
		if ("project-manager" === $group) {
			$this->render_global($tab, $form);
			return;
		}
		$this->render_workspace($tab, $form);
	}

	/**
	 * Render global Project Manager routes.
	 *
	 * @param string $tab Global route tab.
	 * @param string $form Global route form.
	 * @return void
	 * @since 1.0.0
	 */
	public function render_global(string $tab = "", string $form = ""): void {
		if (!current_user_can("manage_options") && !current_user_can("projectpress_projects_view")) {
			wp_die(esc_html__("You are not authorised to view Project Manager.", "projectpress"));
		}

		$allowed_tabs = ["projects", "clients", "components", "overview", "new", "edit", "categories", "tags", "types", "labels", "fields", "teams"];
		$allowed_wizard = ["", "new", "continue"];
		$tab = $this->normalize_route(
			"" !== $tab ? $tab : RequestHelper::get_key("tab", "projects"),
			array_combine($allowed_tabs, $allowed_tabs),
			"projects",
		);
		$wizard = $this->normalize_route(
			"" !== $form ? $form : RequestHelper::get_key("wizard", ""),
			array_combine($allowed_wizard, $allowed_wizard),
			"",
		);

		$project_id = RequestHelper::get_integer(
			"id",
			RequestHelper::get_integer("project_id", 0),
		);
		$project_page = RequestHelper::get_key("p", "");
		if (
			in_array($tab, ["projects", "overview"], true) &&
			$project_id > 0 &&
			"" === $wizard &&
			("" !== $project_page || "overview" === $tab)
		) {
			$this->render_workspace("" !== $project_page ? $project_page : "overview", "");
			return;
		}

		$this->header();
		echo '<div class="projectpress-projects-panel">';

		switch ($tab) {
			case "projects":
				$project_page = RequestHelper::get_key("p", "");
				$project_id = RequestHelper::get_integer(
					"id",
					RequestHelper::get_integer("project_id", 0),
				);
				if ("" !== $project_page && $project_id > 0 && "overview" !== $project_page) {
					$this->render_workspace($project_page, "");
					break;
				}
				if ("overview" === $project_page) {
					$this->render_workspace("overview", "");
					break;
				}
				if ("new" === $wizard) {
					$this->project_wizard->render(0);
					break;
				}
				if ("continue" === $wizard) {
					$this->project_wizard->render(
						RequestHelper::get_integer("id", 0),
					);
					break;
				}
				$this->global_projects->render_project_list();
				break;
			case "clients":
				$this->clients->render_page_content();
				break;
			case "components":
				$this->component_library->render();
				break;
			case "overview":
				$this->render_workspace("overview", "");
				break;
			case "categories":
				$this->labels->render("pp_project_category");
				break;
			case "tags":
				$this->labels->render("pp_project_tag");
				break;
			case "types":
				$this->labels->render("pp_project_type");
				break;
			case "labels":
				$this->labels->render(RequestHelper::get_key("taxonomy", ""));
				break;
			case "fields":
				$this->fields->render();
				break;
			case "teams":
				$this->global_teams->render_global();
				break;
			default:
				$this->global_projects->render_project_list();
		}
		echo "</div>";

		$this->footer();
	}

	/**
	 * Render an individual project workspace.
	 *
	 * @param string $tab Initial workspace tab.
	 * @param string $form Initial workspace form.
	 * @return void
	 * @since 1.0.0
	 */
	public function render_workspace(string $tab = "", string $form = ""): void {
		$identifier = RequestHelper::get_text("project", "");
		if ("" === $identifier) {
			$identifier = (string) RequestHelper::get_integer(
				"id",
				RequestHelper::get_integer("project_id", 0),
			);
		}
		$resolved = $this->projects->resolve($identifier);
		if (is_wp_error($resolved)) {
			wp_die(esc_html($resolved->get_error_message()));
		}
		$this->project = $resolved;
		$tabs = $this->workspace_tabs();
		$aliases = array_combine(array_keys($tabs), array_keys($tabs));
		$tab = $this->normalize_route(
			"" !== $tab
				? $tab
				: RequestHelper::get_key(
					"p",
					SanitizationHelper::key(
						(string) (Settings::get_group("projects", [])["project_default_workspace_tab"] ?? "overview"),
						"overview",
					),
				),
			$aliases,
			"overview",
		);
		$this->tabs = $tabs;
		$this->header($this->project->get_name());
		echo '<div class="projectpress-projects-panel">';
		ProjectWorkspaceHeader::render(
			$this->project,
			$tab,
			[
				"can_edit" => $this->permissions->can_edit($this->project),
				"edit_url" => add_query_arg(
					[
						"page" => "projectpress",
						"group" => "project-manager",
						"tab" => "projects",
						"id" => $this->project->get_id(),
						"wizard" => "continue",
						"stage" => 1,
					],
					admin_url("admin.php"),
				),
			],
		);
		$this->render_tab($tab);
		(new TaskWizard($this->projects))->render($this->project);
		echo "</div>";
		$this->footer();
	}

	/**
	 * Build the available workspace tabs.
	 *
	 * @return array<string, string>
	 */
	private function workspace_tabs(): array {
		$tabs = $this->tabs;
		foreach (ProjectExtensionRegistry::get_instance()->workspace_tabs() as $key => $definition) {
			$tabs[$key] = (string) $definition["label"];
		}
		return apply_filters("projectpress_project_workspace_tabs", $tabs, $this->project);
	}

	/**
	 * Render the active workspace tab.
	 *
	 * @param string $tab Active tab.
	 * @return void
	 */
	private function render_tab(string $tab): void {
		do_action("projectpress_project_workspace_before_tab", $this->project, $tab);
		switch ($tab) {
			case "overview":
				$this->render_overview();
				break;
			case "members":
				$this->members->render($this->project);
				break;
			case "planning":
				$this->planning->render($this->project);
				break;
			case "requirements":
				$this->requirements->render($this->project);
				break;
			case "features":
				$this->features->render($this->project);
				break;
			case "user-stories":
				$this->stories->render($this->project);
				break;
			case "backlog":
				$this->backlog->render($this->project);
				break;
			case "governance":
				$this->governance->render($this->project);
				break;
			case "quality":
				$this->quality->render($this->project);
				break;
			case "delivery":
				$this->delivery->render($this->project);
				break;
			case "communication":
				$this->communication->render($this->project);
				break;
			case "reporting":
				$this->reporting->render($this->project);
				break;
			case "cost":
				$this->costs->render($this->project);
				break;
			case "composition":
				$this->composition->render($this->project);
				break;
			case "sbom":
				$this->sbom->render($this->project);
				break;
			case "tasks":
				$this->tasks->render($this->project);
				break;
			case "milestones":
				$this->milestones->render($this->project);
				break;
			case "documents":
				$this->collaboration->render_documents($this->project);
				break;
			case "files":
				$this->collaboration->render_files($this->project);
				break;
			case "notes":
			case "discussions":
			case "activity":
			case "settings":
				$this->content->render($this->project, $tab);
				break;
			default:
				$this->render_extension_tab($tab);
				break;
		}
		do_action("projectpress_project_workspace_after_tab", $this->project, $tab);
	}

	/**
	 * Render an extension-provided workspace tab.
	 *
	 * @param string $tab Extension tab identifier.
	 * @return void
	 */
	private function render_extension_tab(string $tab): void {
		$definition = ProjectExtensionRegistry::get_instance()->workspace_tabs()[$tab] ?? null;
		if (!$definition) {
			return;
		}
		$allowed =
			!isset($definition["permission_callback"]) ||
			null === $definition["permission_callback"] ||
			call_user_func($definition["permission_callback"], $this->project);
		if (!$allowed) {
			wp_die(esc_html__("You do not have permission to view this project section.", "projectpress"));
		}
		call_user_func($definition["render_callback"], $this->project);
	}

	/**
	 * Render the project overview dashboard.
	 *
	 * @return void
	 */
	private function render_overview(): void {
		$this->overview->render(
			(int) $this->project->get_id(),
			(string) $this->project->get_name(),
		);
	}

/**
	 * Build a project workspace URL.
	 *
	 * @param string $tab Workspace tab.
	 * @return string
	 */
	private function workspace_url(string $tab): string {
		return add_query_arg(
			[
				"page" => "projectpress",
				"group" => "project-manager",
				"tab" => "projects",
				"id" => $this->project->get_id(),
				"p" => $tab,
			],
			admin_url("admin.php"),
		);
	}

	/**
	 * Convert a machine value to a human-readable label.
	 *
	 * @param string $v Machine value.
	 * @return string
	 */
	private function humanise(string $v): string {
		return ucwords(str_replace("_", " ", $v));
	}

	/**
	 * Format an optional project date.
	 *
	 * @param DateTimeInterface|null $d Date value.
	 * @return string
	 */
	private function format_date(?DateTimeInterface $d): string {
		return $d ? $d->format("j M Y") : __("Not set", "projectpress");
	}
}
