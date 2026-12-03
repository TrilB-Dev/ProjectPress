<?php

declare( strict_types=1 );

namespace ProjectPress\Tests\Unit;

use PHPUnit\Framework\TestCase;
use ProjectPress\Includes\Plugins\SPDX\Includes\Domain\Document;
use ProjectPress\Includes\Plugins\SPDX\Includes\Import\JsonParser;

final class SPDXDocumentTest extends TestCase {
	public function testValidSpdx23JsonParses(): void {
		$document = ( new JsonParser() )->parse( json_encode( [
			'spdxVersion' => 'SPDX-2.3',
			'dataLicense' => 'CC0-1.0',
			'SPDXID' => 'SPDXRef-DOCUMENT',
			'name' => 'Example',
			'documentNamespace' => 'https://example.test/spdx/1',
			'creationInfo' => [
				'creators' => [ 'Tool: ProjectPress SPDX-0.1.0' ],
				'created' => '2026-12-03T00:00:00Z',
			],
			'packages' => [
				[
					'SPDXID' => 'SPDXRef-Package-Test',
					'name' => 'test-package',
					'downloadLocation' => 'NOASSERTION',
					'filesAnalyzed' => false,
					'licenseConcluded' => 'MIT',
					'copyrightText' => 'NOASSERTION',
				],
			],
			'relationships' => [],
		] ) );
		$this->assertInstanceOf( Document::class, $document );
		$this->assertSame( 'SPDX-2.3', $document->spdx_version() );
		$this->assertCount( 1, $document->packages() );
	}

	public function testMalformedJsonReturnsError(): void {
		$result = ( new JsonParser() )->parse( '{invalid' );
		$this->assertInstanceOf( \WP_Error::class, $result );
		$this->assertSame( 'projectpress_spdx_invalid_json', $result->get_error_code() );
	}

	public function testUnsupportedSpdxVersionReturnsError(): void {
		$result = ( new JsonParser() )->parse( json_encode( [
			'spdxVersion' => 'SPDX-3.0',
			'SPDXID' => 'SPDXRef-DOCUMENT',
		] ) );
		$this->assertInstanceOf( \WP_Error::class, $result );
		$this->assertSame( 'projectpress_spdx_version_unsupported', $result->get_error_code() );
	}

	public function testUnrecognisedPropertiesArePreservedAsExtensionData(): void {
		$document = ( new JsonParser() )->parse( json_encode( [
			'spdxVersion' => 'SPDX-2.3',
			'SPDXID' => 'SPDXRef-DOCUMENT',
			'name' => 'Example',
			'documentNamespace' => 'https://example.test/spdx/1',
			'creationInfo' => [],
			'vendorExtension' => [ 'preserve' => true ],
		] ) );
		$this->assertInstanceOf( Document::class, $document );
		$this->assertSame(
			[ 'vendorExtension' => [ 'preserve' => true ] ],
			$document->extension_data()
		);
	}
}
