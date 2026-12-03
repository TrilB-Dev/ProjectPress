<?php
/**
 * SPDX JSON document parser.
 *
 * @package ProjectPress\Includes\Plugins\SPDX\Includes\Import
 */

namespace ProjectPress\Includes\Plugins\SPDX\Includes\Import;

use ProjectPress\Includes\Plugins\SPDX\Includes\Domain\Document;
use WP_Error;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class JsonParser {
	public function parse( string $json ): Document|WP_Error {
		if ( '' === trim( $json ) ) {
			return new WP_Error( 'projectpress_spdx_empty_json', __( 'The uploaded SPDX file is empty.', 'projectpress' ) );
		}
		try {
			$data = json_decode( $json, true, 512, JSON_THROW_ON_ERROR );
		} catch ( \JsonException $exception ) {
			return new WP_Error(
				'projectpress_spdx_invalid_json',
				__( 'The uploaded file is not valid JSON.', 'projectpress' ),
				[ 'detail' => $exception->getMessage() ]
			);
		}
		if ( ! is_array( $data ) ) {
			return new WP_Error( 'projectpress_spdx_invalid_json_shape', __( 'The SPDX JSON root must be an object.', 'projectpress' ) );
		}
		if ( 'SPDX-2.3' !== (string) ( $data['spdxVersion'] ?? '' ) ) {
			return new WP_Error(
				'projectpress_spdx_version_unsupported',
				__( 'Only SPDX 2.3 JSON documents are supported by this plugin version.', 'projectpress' )
			);
		}
		return new Document( $data );
	}
}
