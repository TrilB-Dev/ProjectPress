<?php
/**
 * SPDX-neutral internal document model.
 *
 * @package ProjectPress\Includes\Plugins\SPDX\Includes\Domain
 */

namespace ProjectPress\Includes\Plugins\SPDX\Includes\Domain;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class Document {
	private array $data;

	public function __construct( array $data ) {
		$this->data = $data;
	}

	public function to_array(): array {
		return $this->data;
	}

	public function spdx_version(): string {
		return (string) ( $this->data['spdxVersion'] ?? '' );
	}

	public function name(): string {
		return (string) ( $this->data['name'] ?? '' );
	}

	public function namespace(): string {
		return (string) ( $this->data['documentNamespace'] ?? '' );
	}

	public function packages(): array {
		return is_array( $this->data['packages'] ?? null ) ? $this->data['packages'] : [];
	}

	public function files(): array {
		return is_array( $this->data['files'] ?? null ) ? $this->data['files'] : [];
	}

	public function extracted_licensing_infos(): array {
		return is_array( $this->data['hasExtractedLicensingInfos'] ?? null )
			? $this->data['hasExtractedLicensingInfos']
			: [];
	}

	public function relationships(): array {
		return is_array( $this->data['relationships'] ?? null ) ? $this->data['relationships'] : [];
	}

	public function creation_info(): array {
		return is_array( $this->data['creationInfo'] ?? null ) ? $this->data['creationInfo'] : [];
	}

	public function extension_data(): array {
		$known = [
			'SPDXID',
			'spdxVersion',
			'dataLicense',
			'name',
			'documentNamespace',
			'creationInfo',
			'documentDescribes',
			'externalDocumentRefs',
			'annotations',
			'reviewed',
			'packages',
			'files',
			'relations',
			'relationships',
			'hasExtractedLicensingInfos',
		];
		$extension = [];
		foreach ( $this->data as $key => $value ) {
			if ( ! in_array( $key, $known, true ) ) {
				$extension[ $key ] = $value;
			}
		}
		return $extension;
	}
}
