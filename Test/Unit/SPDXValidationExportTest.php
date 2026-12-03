<?php

declare( strict_types=1 );

namespace ProjectPress\Tests\Unit;

use PHPUnit\Framework\TestCase;
use ProjectPress\Includes\Plugins\SPDX\Includes\Domain\Document;
use ProjectPress\Includes\Plugins\SPDX\Includes\Export\ExportService;
use ProjectPress\Includes\Plugins\SPDX\Includes\Validation\ValidationService;

final class SPDXValidationExportTest extends TestCase {
	private function validDocument(): Document {
		return new Document( [
			'spdxVersion' => 'SPDX-2.3',
			'dataLicense' => 'CC0-1.0',
			'SPDXID' => 'SPDXRef-DOCUMENT',
			'name' => 'Example',
			'documentNamespace' => 'https://example.test/spdx/1',
			'creationInfo' => [ 'creators' => [ 'Tool: Example' ], 'created' => '2026-12-03T00:00:00Z' ],
			'packages' => [
				[ 'SPDXID' => 'SPDXRef-Package-Z', 'name' => 'z' ],
				[ 'SPDXID' => 'SPDXRef-Package-A', 'name' => 'a' ],
			],
			'relationships' => [
				[
					'spdxElementId' => 'SPDXRef-DOCUMENT',
					'relatedSpdxElement' => 'SPDXRef-Package-A',
					'relationshipType' => 'DESCRIBES',
				],
			],
		] );
	}

	public function testValidDocumentHasNoErrors(): void {
		$result = ( new ValidationService() )->validate( $this->validDocument() );
		$this->assertTrue( $result['valid'] );
		$this->assertSame( 0, $result['error_count'] );
	}

	public function testMissingRelationshipElementProducesError(): void {
		$document = $this->validDocument();
		$data = $document->to_array();
		$data['relationships'][0]['relatedSpdxElement'] = 'SPDXRef-Package-Missing';
		$result = ( new ValidationService() )->validate( new Document( $data ) );
		$this->assertFalse( $result['valid'] );
		$this->assertSame( 'missing_relationship_target', $result['findings'][0]['code'] );
	}

	public function testExportProducesDeterministicPackageAndRelationshipOrder(): void {
		$result = ( new ExportService() )->serialize_from_document( $this->validDocument() );
		$data = json_decode( $result['json'], true );
		$this->assertSame( 'SPDXRef-Package-A', $data['packages'][0]['SPDXID'] );
		$this->assertSame( 'SPDXRef-Package-Z', $data['packages'][1]['SPDXID'] );
	}

	public function testExportRejectsUnsupportedDocument(): void {
		$result = ( new ExportService() )->parse_and_validate( json_encode( [ 'spdxVersion' => 'SPDX-3.0' ] ) );
		$this->assertInstanceOf( \WP_Error::class, $result['error'] );
	}
}
