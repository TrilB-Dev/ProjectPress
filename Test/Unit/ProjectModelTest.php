<?php

declare( strict_types=1 );

namespace ProjectPress\Tests\Unit;

use PHPUnit\Framework\TestCase;
use ProjectPress\Includes\Project\Core\Project;

final class ProjectModelTest extends TestCase {
    public function testProjectSerialisesCanonicalFields(): void {
        $project = new Project( [
            'id' => 42,
            'name' => 'Project Alpha',
            'slug' => 'project-alpha',
            'key' => 'ALPHA',
            'description' => 'Test project',
            'owner_id' => 7,
            'status' => 'active',
            'priority' => 'high',
            'visibility' => 'private',
            'start_date' => '2026-11-01 12:00:00',
        ] );

        $data = $project->to_array();
        $this->assertSame( 42, $data['id'] );
        $this->assertSame( 'Project Alpha', $data['name'] );
        $this->assertSame( 'ALPHA', $data['key'] );
        $this->assertSame( 7, $data['owner_id'] );
        $this->assertSame( 'high', $data['priority'] );
        $this->assertSame( '2026-11-01 12:00:00', $data['start_date'] );
    }

    public function testInvalidOrEmptyDatesBecomeNull(): void {
        $project = new Project( [ 'name' => 'Dates', 'start_date' => '', 'target_end_date' => 'not-a-date' ] );
        $this->assertNull( $project->get_start_date() );
        $this->assertNull( $project->get_target_end_date() );
    }

    public function testWizardStatusIsNormalisedAndSerialised(): void {
        $project = new Project( [ 'name' => 'Wizard', 'wizard' => 4 ] );
        $this->assertSame( 4, $project->get_wizard() );
        $this->assertSame( 4, $project->to_array()['wizard'] );

        $invalid = new Project( [ 'name' => 'Wizard', 'wizard' => 8 ] );
        $this->assertSame( 0, $invalid->get_wizard() );
    }

    public function testWizardMilestoneRepeaterAndSaveHookExist(): void {
        $project_source = file_get_contents(dirname(__DIR__, 2) . '/src/Admin/Manager/Projects/Project.php');
        $javascript_source = file_get_contents(dirname(__DIR__, 2) . '/src/Assets/js/admin.project.milestones.js');
        $this->assertStringContainsString('data-projectpress-milestone-repeater', $project_source);
        $this->assertStringContainsString('wizard_milestones', $project_source);
        $this->assertStringContainsString('data-projectpress-milestone-add', $javascript_source);
        $this->assertStringContainsString('data-projectpress-milestone-remove', $javascript_source);
    }

    public function testMilestonePersistenceMatchesSchemaColumns(): void {
        $service_source = file_get_contents(dirname(__DIR__, 2) . '/src/Includes/Project/Work/MilestoneService.php');
        $repository_source = file_get_contents(dirname(__DIR__, 2) . '/src/Includes/Project/Work/MilestoneRepository.php');
        $this->assertStringNotContainsString('$data["updated_by"]', $service_source);
        $this->assertStringNotContainsString('sort_order ASC', $repository_source);
    }

    public function testWizardTaskRepeaterIncludesParentRelationships(): void {
        $project_source = file_get_contents(dirname(__DIR__, 2) . '/src/Admin/Manager/Projects/Project.php');
        $javascript_source = file_get_contents(dirname(__DIR__, 2) . '/src/Assets/js/admin.project.tasks.js');
        $task_source = file_get_contents(dirname(__DIR__, 2) . '/src/Includes/Project/Work/Task.php');
        $schema_source = file_get_contents(dirname(__DIR__, 2) . '/src/Includes/Core/Schema.php');
        $this->assertStringContainsString('data-projectpress-task-repeater', $project_source);
        $this->assertStringContainsString('wizard_tasks', $project_source);
        $this->assertStringContainsString('Parent Milestone', $project_source);
        $this->assertStringContainsString('Parent Task', $project_source);
        $this->assertStringContainsString('data-projectpress-task-add', $javascript_source);
        $this->assertStringContainsString('new:${parentIndex}', $javascript_source);
        $this->assertStringContainsString('get_milestone_id', $task_source);
        $this->assertStringContainsString('get_parent_task_id', $task_source);
        $this->assertStringContainsString('milestone_id bigint', $schema_source);
        $this->assertStringContainsString('parent_task_id bigint', $schema_source);
    }

    public function testExistingWizardMilestonesAndTasksAreEditable(): void {
        $project_source = file_get_contents(dirname(__DIR__, 2) . '/src/Admin/Manager/Projects/Project.php');
        $milestone_service = file_get_contents(dirname(__DIR__, 2) . '/src/Includes/Project/Work/MilestoneService.php');
        $task_service = file_get_contents(dirname(__DIR__, 2) . '/src/Includes/Project/Work/TaskService.php');
        $this->assertStringContainsString('wizard_existing_milestones', $project_source);
        $this->assertStringContainsString('wizard_existing_tasks', $project_source);
        $this->assertStringContainsString('wizard-existing-milestones', $project_source);
        $this->assertStringContainsString('wizard-existing-tasks', $project_source);
        $this->assertStringContainsString('public function update(Milestone $milestone', $milestone_service);
        $this->assertStringContainsString('public function update(Task $task', $task_service);
    }

    public function testExistingAccordionTitlesTargetNearestItem(): void {
        $javascript_source = file_get_contents(dirname(__DIR__, 2) . '/src/Assets/js/admin.project.wizard.js');
        $this->assertStringContainsString("titleInput.closest('.accordion-item')", $javascript_source);
        $this->assertStringContainsString(":scope > .accordion-header > .accordion-button", $javascript_source);
    }

    public function testRepeaterFieldsUseUniqueAccordionIds(): void {
        $task_source = file_get_contents(dirname(__DIR__, 2) . '/src/Assets/js/admin.project.tasks.js');
        $milestone_source = file_get_contents(dirname(__DIR__, 2) . '/src/Assets/js/admin.project.milestones.js');
        $this->assertStringContainsString('`wizard-task-${number}-${key}`', $task_source);
        $this->assertStringContainsString('`wizard-milestone-${number}-${key}`', $milestone_source);
        $this->assertStringContainsString('projectpressFieldKey', $task_source . $milestone_source);
    }

    public function testRepeaterItemsExposeSequentialBaseIds(): void {
        $task_source = file_get_contents(dirname(__DIR__, 2) . '/src/Assets/js/admin.project.tasks.js');
        $milestone_source = file_get_contents(dirname(__DIR__, 2) . '/src/Assets/js/admin.project.milestones.js');
        $this->assertStringContainsString('item.dataset.projectpressRepeaterId = collapseId', $task_source . $milestone_source);
        $this->assertStringContainsString('const collapseId = `wizard-task-${number}`', $task_source);
        $this->assertStringContainsString('const collapseId = `wizard-milestone-${number}`', $milestone_source);
    }

    public function testWorkspaceViewComponentsAreIntegrated(): void {
        $tasks_source = file_get_contents(dirname(__DIR__, 2) . '/src/Admin/Manager/Projects/Tasks.php');
        $milestones_source = file_get_contents(dirname(__DIR__, 2) . '/src/Admin/Manager/Projects/Milestones.php');
        $teams_source = file_get_contents(dirname(__DIR__, 2) . '/src/Admin/Manager/Projects/Teams.php');
        $people_source = file_get_contents(dirname(__DIR__, 2) . '/src/Admin/Manager/Projects/PeopleCommunication.php');
        $javascript_source = file_get_contents(dirname(__DIR__, 2) . '/src/Assets/js/admin.project.projects.js');
        $scss_source = file_get_contents(dirname(__DIR__, 2) . '/src/Assets/scss/_workspace-views.scss');
        $this->assertStringContainsString('data-ppw-page="tasks"', $tasks_source);
        $this->assertStringContainsString('data-ppw-page="milestones"', $milestones_source);
        $this->assertStringContainsString('data-ppw-page="team"', $teams_source);
        $this->assertStringContainsString('data-ppw-page="people-communication"', $people_source);
        $this->assertStringContainsString('initWorkspaceViews', $javascript_source);
        $this->assertStringContainsString('.ppw-board', $scss_source);
    }

    public function testWorkspaceViewsAreIntegratedInExistingControllers(): void {
        $project_source = file_get_contents(dirname(__DIR__, 2) . '/src/Admin/Manager/Projects/Tasks.php');
        $milestone_source = file_get_contents(dirname(__DIR__, 2) . '/src/Admin/Manager/Projects/Milestones.php');
        $team_source = file_get_contents(dirname(__DIR__, 2) . '/src/Admin/Manager/Projects/Teams.php');
        $people_source = file_get_contents(dirname(__DIR__, 2) . '/src/Admin/Manager/Projects/PeopleCommunication.php');
        $javascript_source = file_get_contents(dirname(__DIR__, 2) . '/src/Assets/js/admin.project.projects.js');
        $scss_source = file_get_contents(dirname(__DIR__, 2) . '/src/Assets/scss/_workspace-views.scss');
        $this->assertStringContainsString('data-ppw-page="tasks"', $project_source);
        $this->assertStringContainsString('data-ppw-page="milestones"', $milestone_source);
        $this->assertStringContainsString('data-ppw-page="team"', $team_source);
        $this->assertStringContainsString('data-ppw-page="people-communication"', $people_source);
        $this->assertStringContainsString('initWorkspaceViews', $javascript_source);
        $this->assertStringContainsString('.ppw-board', $scss_source);
    }

    public function testBootstrapSelectMenusUseBodyContainer(): void {
        $helper_source = file_get_contents(dirname(__DIR__, 2) . '/src/Includes/Functions/Helpers/FormFieldHelper.php');
        $this->assertStringContainsString("\$options['container']", $helper_source);
        $this->assertStringContainsString("'body'", $helper_source);
        $this->assertStringContainsString("'container'                 => 'data-container'", $helper_source);
    }

    public function testProjectTaskListUsesDataTablesHelper(): void {
        $tasks_source = file_get_contents(dirname(__DIR__, 2) . '/src/Admin/Manager/Projects/Tasks.php');
        $this->assertStringContainsString('DataTablesHelper::table', $tasks_source);
        $this->assertStringContainsString('projectpress-project-tasks-table', $tasks_source);
    }

    public function testTaskWizardIsIntegratedWithFormFieldHelper(): void {
        $wizard_source = file_get_contents(dirname(__DIR__, 2) . '/src/Admin/Manager/Projects/TaskWizard.php');
        $tasks_source = file_get_contents(dirname(__DIR__, 2) . '/src/Admin/Manager/Projects/Tasks.php');
        $manager_source = file_get_contents(dirname(__DIR__, 2) . '/src/Admin/Manager/Projects/ProjectManager.php');
        $this->assertStringContainsString('FormFieldHelper', $wizard_source);
        $this->assertStringContainsString('projectpress_task_wizard_create', $wizard_source);
        $this->assertStringContainsString('TaskWizard', $tasks_source);
        $this->assertStringContainsString('projectpress_task_wizard_create', $manager_source);
    }

    public function testProjectMilestoneListUsesDataTablesHelper(): void {
        $milestones_source = file_get_contents(dirname(__DIR__, 2) . '/src/Admin/Manager/Projects/Milestones.php');
        $this->assertStringContainsString('DataTablesHelper::table', $milestones_source);
        $this->assertStringContainsString('projectpress-project-milestones-table', $milestones_source);
    }

    public function testTaskAndMilestoneRedirectsUseCanonicalProjectRoutes(): void {
        $tasks_source = file_get_contents(dirname(__DIR__, 2) . '/src/Admin/Manager/Projects/Tasks.php');
        $milestones_source = file_get_contents(dirname(__DIR__, 2) . '/src/Admin/Manager/Projects/Milestones.php');
        $this->assertStringContainsString('"group" => "project-manager"', $tasks_source);
        $this->assertStringContainsString('"tab" => "projects"', $tasks_source);
        $this->assertStringContainsString('"p" => "tasks"', $tasks_source);
        $this->assertStringContainsString('"group" => "project-manager"', $milestones_source);
        $this->assertStringContainsString('"tab" => "projects"', $milestones_source);
        $this->assertStringContainsString('"p" => "milestones"', $milestones_source);
    }

    public function testMilestonePageUsesCreateEditDeleteModals(): void {
        $milestones_source = file_get_contents(dirname(__DIR__, 2) . '/src/Admin/Manager/Projects/Milestones.php');
        $this->assertStringContainsString('projectpress-milestone-create-modal', $milestones_source);
        $this->assertStringContainsString('projectpress-milestone-edit-modal-', $milestones_source);
        $this->assertStringContainsString('projectpress-milestone-delete-modal', $milestones_source);
        $this->assertStringContainsString('milestone_id', $milestones_source);
        $this->assertStringContainsString('Start date', $milestones_source);
        $this->assertStringContainsString('start_date', $milestones_source);
    }

    public function testMilestoneModelAndServiceIncludeStartDates(): void {
        $model_source = file_get_contents(dirname(__DIR__, 2) . '/src/Includes/Project/Work/Milestone.php');
        $service_source = file_get_contents(dirname(__DIR__, 2) . '/src/Includes/Project/Work/MilestoneService.php');
        $adapter_source = file_get_contents(dirname(__DIR__, 2) . '/src/Includes/Project/Planning/PlanningItemAdapter.php');
        $schema_source = file_get_contents(dirname(__DIR__, 2) . '/src/Includes/Core/Schema.php');
        $this->assertStringContainsString('get_start_date', $model_source);
        $this->assertStringContainsString('start_date', $service_source);
        $this->assertStringContainsString('target date must be on or after', strtolower($service_source));
        $this->assertStringContainsString('get_start_date', $adapter_source);
        $this->assertStringContainsString('start_date datetime DEFAULT NULL', $schema_source);
    }

    public function testPlanningAdapterIncludesDependenciesAndUnscheduledRecords(): void {
        $adapter_source = file_get_contents(dirname(__DIR__, 2) . '/src/Includes/Project/Planning/PlanningItemAdapter.php');
        $this->assertStringContainsString("'dependencies' => " . '$links', $adapter_source);
        $this->assertStringContainsString("'scheduled' => false", $adapter_source);
        $this->assertStringContainsString("'requirement:'", $adapter_source);
        $this->assertStringContainsString("'feature:'", $adapter_source);
        $this->assertStringContainsString("'user-story:'", $adapter_source);
    }

    public function testPlanningRoadmapAndSaveIntegrationExist(): void {
        $planning_source = file_get_contents(dirname(__DIR__, 2) . '/src/Admin/Manager/Projects/Planning.php');
        $helper_source = file_get_contents(dirname(__DIR__, 2) . '/src/Includes/Functions/Helpers/RoadmapHelper.php');
        $js_source = file_get_contents(dirname(__DIR__, 2) . '/src/Assets/js/admin.roadmap.js');
        $timeline_source = file_get_contents(dirname(__DIR__, 2) . '/src/Assets/js/projectpress.timeline.js');
        $manager_source = file_get_contents(dirname(__DIR__, 2) . '/src/Admin/Manager/Projects/ProjectManager.php');
        $this->assertStringContainsString('PlanningItemAdapter::from_plan', $planning_source);
        $this->assertStringContainsString('projectpress_roadmap_save', $planning_source);
        $this->assertStringContainsString('roadmap-dependency-overlay', $helper_source);
        $this->assertStringContainsString('ProjectPressTimeline', $js_source);
        $this->assertStringContainsString('drawDependencies', $timeline_source);
        $this->assertStringContainsString('applyHierarchySort', $timeline_source);
        $this->assertStringContainsString('setSearch', $timeline_source);
        $this->assertStringContainsString('register_assets($assets, "group", "project-manager")', $manager_source);
    }
}
