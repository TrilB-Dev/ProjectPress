<?php

declare(strict_types=1);

namespace ProjectPress\Tests\Unit;

use PHPUnit\Framework\TestCase;

final class GlobalClassificationTeamUiTest extends TestCase
{
	public function testClassificationPageUsesDataTablesAndModalMarkup(): void
	{
		$source = file_get_contents(dirname(__DIR__, 2) . '/src/Admin/Manager/Projects/Classifications.php');
		$this->assertStringContainsString('DataTablesHelper::table', $source);
		$this->assertStringContainsString('projectpress-classification-create-modal', $source);
		$this->assertStringContainsString('projectpress_classification_delete', $source);
	}

	public function testTeamPageUsesDataTablesAndModalMarkup(): void
	{
		$source = file_get_contents(dirname(__DIR__, 2) . '/src/Admin/Manager/Projects/Teams.php');
		$this->assertStringContainsString('DataTablesHelper::table', $source);
		$this->assertStringContainsString('projectpress-team-create-modal', $source);
		$this->assertStringContainsString('projectpress_team_delete', $source);
		$this->assertStringContainsString('member_user_id', $source);
		$this->assertStringContainsString('member_remove_user_id', $source);
		$this->assertStringContainsString('member_role', $source);
		$this->assertStringContainsString('member_status', $source);
	}

	public function testClassificationAndTeamHandlersAreRegistered(): void
	{
		$source = file_get_contents(dirname(__DIR__, 2) . '/src/Admin/Manager/Projects/ProjectManager.php');
		$this->assertStringContainsString('projectpress_classification_delete', $source);
		$this->assertStringContainsString('projectpress_team_delete', $source);
	}
}
