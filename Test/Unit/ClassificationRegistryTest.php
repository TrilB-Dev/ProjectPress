<?php

declare(strict_types=1);

namespace ProjectPress\Tests\Unit;

use PHPUnit\Framework\TestCase;
use ProjectPress\Includes\Project\Core\ProjectClassificationRegistry;

final class ClassificationRegistryTest extends TestCase
{
    public function testRegistryIncludesAllWorkspaceGroups(): void
    {
        $groups = ProjectClassificationRegistry::tab_groups();

        $this->assertArrayHasKey("project", $groups);
        $this->assertArrayHasKey("content", $groups);
        $this->assertArrayHasKey("status", $groups);
        $this->assertArrayHasKey("priority", $groups);
    }

    public function testRegistryIncludesMajorModuleTaxonomies(): void
    {
        $taxonomies = ProjectClassificationRegistry::taxonomy_keys();

        foreach (
            [
                "pp_status",
                "pp_priority",
                "pp_project_category",
                "pp_project_tag",
                "pp_project_label",
                "pp_component_type",
            ]
            as $taxonomy
        ) {
            $this->assertContains($taxonomy, $taxonomies);
        }
    }

    public function testRegistryDefinesModuleAvailabilityModules(): void
    {
        $modules = ProjectClassificationRegistry::modules();

        foreach (
            ["project", "task", "milestone", "risk", "issue", "bug", "test_case", "sprint", "quote", "invoice", "component", "sbom"]
            as $module
        ) {
            $this->assertArrayHasKey($module, $modules);
        }
    }

    public function testRepositoryAndLabelsSupportAvailableMetadata(): void
    {
        $labels = file_get_contents(dirname(__DIR__, 2) . "/src/Admin/Manager/Projects/Labels.php");
        $repository = file_get_contents(dirname(__DIR__, 2) . "/src/Includes/Project/Core/ProjectClassificationRepository.php");

        $this->assertIsString($labels);
        $this->assertIsString($repository);
        $this->assertStringContainsString("_pp_available", $labels);
        $this->assertStringContainsString("_pp_available", $repository);
    }
}
