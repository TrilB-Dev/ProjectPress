<?php

declare( strict_types=1 );

namespace ProjectPress\Tests\Unit;

use PHPUnit\Framework\TestCase;
use ProjectPress\Includes\Plugins\SPDX\Includes\Import\UploadService;

final class SPDXUploadTest extends TestCase {
	public function testMissingUploadReturnsError(): void {
		$result = ( new UploadService() )->validate( [] );
		$this->assertInstanceOf( \WP_Error::class, $result );
		$this->assertSame( 'projectpress_spdx_upload_missing', $result->get_error_code() );
	}

	public function testWrongExtensionReturnsError(): void {
		$result = ( new UploadService() )->validate( [
			'document' => [
				'name' => 'sbom.xml',
				'type' => 'application/xml',
				'tmp_name' => '',
				'error' => UPLOAD_ERR_OK,
				'size' => 100,
			],
		] );
		$this->assertInstanceOf( \WP_Error::class, $result );
		$this->assertSame( 'projectpress_spdx_upload_extension', $result->get_error_code() );
	}

	public function testOversizedUploadReturnsError(): void {
		$result = ( new UploadService() )->validate( [
			'document' => [
				'name' => 'sbom.json',
				'type' => 'application/json',
				'tmp_name' => '',
				'error' => UPLOAD_ERR_OK,
				'size' => 104857601,
			],
		] );
		$this->assertInstanceOf( \WP_Error::class, $result );
		$this->assertSame( 'projectpress_spdx_upload_too_large', $result->get_error_code() );
	}
}
