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
        $javascript_source = file_get_contents(dirname(__DIR__, 2) . '/src/Assets/js/admin.projects.js');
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
}
