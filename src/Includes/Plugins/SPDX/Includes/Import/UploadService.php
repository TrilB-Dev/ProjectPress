<?php
/**
 * Safe SPDX JSON upload service.
 *
 * @package ProjectPress\Includes\Plugins\SPDX\Includes\Import
 */

namespace ProjectPress\Includes\Plugins\SPDX\Includes\Import;

use ProjectPress\Includes\Settings\Settings;
use WP_Error;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class UploadService {
	public function validate(array $files, string $field = 'document'): array|WP_Error {
		if ( empty( $files[ $field ] ) || ! is_array( $files[ $field ] ) ) {
			return new WP_Error( 'projectpress_spdx_upload_missing', __( 'An SPDX JSON file was not uploaded.', 'projectpress' ) );
		}
		$file = $files[ $field ];
		if ( UPLOAD_ERR_OK !== (int) ( $file['error'] ?? UPLOAD_ERR_NO_FILE ) ) {
			return new WP_Error( 'projectpress_spdx_upload_failed', __( 'The SPDX file could not be uploaded.', 'projectpress' ) );
		}
		$max = max( 1024, min( 104857600, (int) ( Settings::get_group( 'spdx', [] )['import_max_bytes'] ?? 10485760 ) ) );
		if ( (int) ( $file['size'] ?? 0 ) > $max ) {
			return new WP_Error( 'projectpress_spdx_upload_too_large', __( 'The SPDX file exceeds the configured maximum size.', 'projectpress' ) );
		}
		$name = (string) ( $file['name'] ?? '' );
		$extension = strtolower( pathinfo( $name, PATHINFO_EXTENSION ) );
		if ( 'json' !== $extension ) {
			return new WP_Error( 'projectpress_spdx_upload_extension', __( 'Only .json SPDX documents are accepted.', 'projectpress' ) );
		}
		$type = (string) ( $file['type'] ?? '' );
		if ( '' !== $type && ! in_array( $type, [ 'application/json', 'text/json', 'application/spdx+json' ], true ) ) {
			return new WP_Error( 'projectpress_spdx_upload_mime', __( 'The uploaded file has an unsupported MIME type.', 'projectpress' ) );
		}
		$tmp = (string) ( $file['tmp_name'] ?? '' );
		if ( '' === $tmp || ! is_uploaded_file( $tmp ) || ! is_readable( $tmp ) ) {
			return new WP_Error( 'projectpress_spdx_upload_unavailable', __( 'The uploaded SPDX file is unavailable.', 'projectpress' ) );
		}
		$contents = file_get_contents( $tmp );
		if ( false === $contents ) {
			return new WP_Error( 'projectpress_spdx_upload_read', __( 'The uploaded SPDX file could not be read.', 'projectpress' ) );
		}
		return [ 'name' => sanitize_file_name( $name ), 'contents' => $contents, 'size' => strlen( $contents ) ];
	}
}
