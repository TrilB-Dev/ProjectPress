<?php

declare( strict_types=1 );

namespace ProjectPress\Tests\Unit;

use PHPUnit\Framework\TestCase;
use ProjectPress\Includes\Plugins\SPDX\Includes\Reports\ReportService;
use ProjectPress\Includes\Plugins\SPDX\Includes\Storage\AuditService;

final class SPDXReportTest extends TestCase {
	public function testJsonReportIsSerialisable(): void {
		$json = ( new ReportService() )->json( [
			'type' => 'licences',
			'project_id' => 42,
		] );
		$this->assertSame( 42, json_decode( $json, true )[ 'project_id' ] );
	}

	public function testCsvReportEscapesCommasAndQuotes(): void {
		$csv = ( new ReportService() )->csv(
			[ [ 'package' => 'a,b', 'license_concluded' => 'MIT', 'license_declared' => 'Apache-2.0' ] ],
			[ 'package', 'license_concluded', 'license_declared' ]
		);
		$this->assertStringContainsString( '"a,b"', $csv );
		$this->assertStringContainsString( '"MIT"', $csv );
	}

	public function testAuditPayloadRedactsSensitiveKeys(): void {
		$reflection = new \ReflectionClass( AuditService::class );
		$method = $reflection->getMethod( 'redact' );
		$method->setAccessible( true );
		$audit = $reflection->newInstance();
		$result = $method->invoke( $audit, [
			'document_id' => 12,
			'token' => 'secret-value',
			'nested' => [ 'password' => 'secret-password' ],
		] );
		$this->assertSame( '[REDACTED]', $result['token'] );
		$this->assertSame( '[REDACTED]', $result['nested']['password'] );
	}
}
