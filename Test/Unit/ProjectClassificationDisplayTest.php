<?php

declare(strict_types=1);

namespace ProjectPress\Tests\Unit;

use PHPUnit\Framework\TestCase;

final class ProjectClassificationDisplayTest extends TestCase
{
    public function testCategoryAndLabelTaxonomiesAreRegisteredForLabelsPage(): void
    {
        $taxonomies = file_get_contents(
            dirname(__DIR__, 2) . "/src/Includes/Pages/Taxonomies.php",
        );

        $this->assertIsString($taxonomies);
        $this->assertStringContainsString('"pp_project_category"', $taxonomies);
        $this->assertStringContainsString('"pp_project_label"', $taxonomies);
    }

    public function testCategoryAndLabelDefaultsIncludeAvailability(): void
    {
        $defaults = file_get_contents(
            dirname(__DIR__, 2) . "/src/Includes/Core/Defaults.php",
        );

        $this->assertIsString($defaults);
        $this->assertStringContainsString('"pp_project_category" =>', $defaults);
        $this->assertStringContainsString('"pp_project_label" =>', $defaults);
        $this->assertStringContainsString('"_pp_available" =>', $defaults);
    }
}
