<?php

declare( strict_types=1 );

namespace ProjectPress\Tests\Unit;

use PHPUnit\Framework\TestCase;
use ProjectPress\Includes\Plugins\SPDX\Includes\Comparison\ComparisonService;
use ProjectPress\Includes\Plugins\SPDX\Includes\Policies\PolicyEvaluator;
use ProjectPress\Includes\Plugins\SPDX\Includes\Scanning\ManifestScanner;
use ProjectPress\Includes\Plugins\SPDX\Includes\Tools\ToolStatusService;

final class SPDXServicesTest extends TestCase {
	public function testComparisonReportsAddedAndRemovedPackages(): void {
		$result = ( new ComparisonService() )->compare(
			[ 'packages' => [ [ 'name' => 'a', 'versionInfo' => '1.0', 'SPDXID' => 'SPDXRef-Package-A' ] ] ],
			[ 'packages' => [ [ 'name' => 'b', 'versionInfo' => '2.0', 'SPDXID' => 'SPDXRef-Package-B' ] ] ]
		);
		$this->assertSame( 1, $result['summary']['added_packages'] );
		$this->assertSame( 1, $result['summary']['removed_packages'] );
	}

	public function testComposerAndNpmManifestScanningIsSafe(): void {
		$result = ( new ManifestScanner() )->scan( [
			[ 'type' => 'composer', 'data' => [ 'packages' => [ [ 'name' => 'vendor/package', 'version' => '1.0.0', 'license' => [ 'MIT' ] ] ] ] ],
			[ 'type' => 'npm', 'data' => [ 'dependencies' => [ 'example-package' => '2.0.0' ] ] ],
		] );
		$this->assertCount( 2, $result['packages'] );
		$this->assertSame( 'composer.lock', $result['packages'][0]['evidence'] );
		$this->assertSame( 'package-lock.json', $result['packages'][1]['evidence'] );
	}

	public function testExternalToolStatusFailsClosed(): void {
		$result = ( new ToolStatusService() )->status();
		$this->assertFalse( $result['enabled'] );
		$this->assertSame( [], $result['adapters'] );
	}

	public function testPolicyEvaluatorAddsDisclaimerAndFindings(): void {
		$result = ( new PolicyEvaluator() )->evaluate(
			[ 'packages' => [ [ 'name' => 'example', 'SPDXID' => 'SPDXRef-Package-A', 'licenseConcluded' => 'GPL-2.0-only' ] ] ],
			[ 'allowed' => [ 'MIT' ] ]
		);
		$this->assertStringContainsString( 'do not constitute legal advice', $result['disclaimer'] );
		$this->assertNotEmpty( $result['findings'] );
	}
}
