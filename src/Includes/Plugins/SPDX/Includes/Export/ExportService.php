<?php
/**
 * SPDX export service.
 *
 * @package ProjectPress\Includes\Plugins\SPDX\Includes\Export
 */

namespace ProjectPress\Includes\Plugins\SPDX\Includes\Export;

use ProjectPress\Includes\Plugins\SPDX\Includes\Domain\Document;
use ProjectPress\Includes\Plugins\SPDX\Includes\Import\JsonParser;
use ProjectPress\Includes\Plugins\SPDX\Includes\Validation\ValidationService;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class ExportService {
	public function serialize_from_document( Document $document ): array {
		$serializer = new Spdx23Serializer();
		$validation = ( new ValidationService() )->validate( $document );
		return [
			'json' => $serializer->serialize( $document ),
			'validation' => $validation,
		];
	}

	public function parse_and_validate( string $json ): array {
		$document = ( new JsonParser() )->parse( $json );
		if ( is_wp_error( $document ) ) {
			return [ 'error' => $document, 'json' => null, 'validation' => null ];
		}
		$result = $this->serialize_from_document( $document );
		return [ 'error' => null, 'json' => $result['json'], 'validation' => $result['validation'] ];
	}
}
