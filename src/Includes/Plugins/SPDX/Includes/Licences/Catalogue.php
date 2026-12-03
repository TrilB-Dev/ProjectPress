<?php
/**
 * SPDX machine-readable licence catalogue.
 *
 * @package ProjectPress\Includes\Plugins\SPDX\Includes\Licences
 */

namespace ProjectPress\Includes\Plugins\SPDX\Includes\Licences;

use ProjectPress\Includes\Functions\Helpers\DBHelper;
use ProjectPress\Includes\Functions\Helpers\LoggerHelper;
use ProjectPress\Includes\Functions\Helpers\SanitizationHelper;
use ProjectPress\Includes\Plugins\SPDX\Includes\Settings\Settings;
use ProjectPress\Includes\Settings\Settings as BaseSettings;
use WP_Error;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class Catalogue {
	private Settings $settings;

	public function __construct( Settings $settings ) {
		$this->settings = $settings;
	}

	public function status(): array {
		$status = BaseSettings::get_group( 'spdx_catalogue', [] ) ?? [];
		return [
			'source_version' => (string) ( $status['source_version'] ?? '' ),
			'synchronised_at' => (string) ( $status['synchronised_at'] ?? '' ),
			'license_count' => DBHelper::count( 'spdx_catalogue', [ 'kind' => 'license' ] ),
			'exception_count' => DBHelper::count( 'spdx_catalogue', [ 'kind' => 'exception' ] ),
			'last_error' => (string) ( $status['last_error'] ?? '' ),
		];
	}

	public function search( string $search = '', string $deprecated = '', int $page = 1, int $per_page = 50 ): array {
		$page = max( 1, $page );
		$per_page = max( 1, min( 100, $per_page ) );
		$rows = DBHelper::get_results(
			'spdx_catalogue',
			[],
			'*',
			'identifier ASC',
			$per_page,
			( $page - 1 ) * $per_page
		);
		$search = strtolower( trim( $search ) );
		$filter = strtolower( trim( $deprecated ) );
		$matched = [];
		foreach ( $rows as $row ) {
			if ( '' !== $search && false === stripos( (string) $row['identifier'], $search ) && false === stripos( (string) $row['name'], $search ) ) {
				continue;
			}
			if ( 'true' === $filter && '0' === (string) $row['deprecated'] ) {
				continue;
			}
			if ( 'false' === $filter && '1' === (string) $row['deprecated'] ) {
				continue;
			}
			$matched[] = $this->normalise_row( $row );
		}
		return [
			'page' => $page,
			'per_page' => $per_page,
			'total' => count( $matched ),
			'items' => $matched,
		];
	}

	public function find( string $identifier ): ?array {
		$identifier = strtoupper( sanitize_text_field( $identifier ) );
		$row = DBHelper::get_row(
			'spdx_catalogue',
			[ 'identifier' => $identifier ],
			'*',
			'id ASC'
		);
		return is_array( $row ) ? $this->normalise_row( $row ) : null;
	}

	public function update(): array|WP_Error {
		$page = BaseSettings::get_group( 'spdx', [] ) ?? [];
		$license_source = (string) ( $page['catalogue_source'] ?? '' );
		$exception_source = (string) ( $page['catalogue_exceptions_source'] ?? '' );
		$license_source = $this->approved_source( $license_source );
		$exception_source = $this->approved_source( $exception_source );
		if ( '' === $license_source || '' === $exception_source ) {
			return new WP_Error( 'projectpress_spdx_catalogue_source', __( 'The SPDX catalogue source is not allowed.', 'projectpress' ) );
		}

		$licenses = $this->download( $license_source );
		if ( is_wp_error( $licenses ) ) {
			return $this->failed_update( $licenses );
		}
		$exceptions = $this->download( $exception_source );
		if ( is_wp_error( $exceptions ) ) {
			return $this->failed_update( $exceptions );
		}

		$license_payload = $this->parse_license_payload( $licenses );
		if ( is_wp_error( $license_payload ) ) {
			return $this->failed_update( $license_payload );
		}
		$exception_payload = $this->parse_exception_payload( $exceptions );
		if ( is_wp_error( $exception_payload ) ) {
			return $this->failed_update( $exception_payload );
		}

		$source_version = sanitize_text_field( (string) ( $license_payload['licenseListVersion'] ?? '' ) );
		$synchronised_at = gmdate( 'Y-m-d H:i:s' );
		foreach ( $license_payload['licenses'] as $license ) {
			if ( ! is_array( $license ) || empty( $license['licenseId'] ) ) {
				continue;
			}
			$identifier = strtoupper( sanitize_text_field( (string) $license['licenseId'] ) );
			$this->replace_row( [
				'identifier' => $identifier,
				'kind' => 'license',
				'name' => sanitize_text_field( (string) ( $license['name'] ?? $identifier ) ),
				'details_url' => esc_url_raw( (string) ( $license['detailsUrl'] ?? '' ) ),
				'reference_url' => esc_url_raw( (string) ( $license['reference'] ?? '' ) ),
				'osi_approved' => isset( $license['isOsiApproved'] ) ? (int) (bool) $license['isOsiApproved'] : null,
				'fsf_libre' => isset( $license['isFsfLibre'] ) ? (int) (bool) $license['isFsfLibre'] : null,
				'deprecated' => (int) ( ! empty( $license['isDeprecatedLicenseId'] ) ),
				'license_text' => $this->fetch_detail_text( (string) ( $license['detailsUrl'] ?? '' ), 'licenseText' ),
				'standard_header' => $this->fetch_detail_text( (string) ( $license['detailsUrl'] ?? '' ), 'standardLicenseHeader' ),
				'payload' => wp_json_encode( $license ),
				'source_version' => $source_version,
				'synchronised_at' => $synchronised_at,
			] );
		}
		foreach ( $exception_payload['exceptions'] as $exception ) {
			if ( ! is_array( $exception ) || empty( $exception['licenseExceptionId'] ) ) {
				continue;
			}
			$identifier = strtoupper( sanitize_text_field( (string) $exception['licenseExceptionId'] ) );
			$this->replace_row( [
				'identifier' => $identifier,
				'kind' => 'exception',
				'name' => sanitize_text_field( (string) ( $exception['name'] ?? $identifier ) ),
				'details_url' => esc_url_raw( (string) ( $exception['detailsUrl'] ?? '' ) ),
				'reference_url' => esc_url_raw( (string) ( $exception['reference'] ?? '' ) ),
				'osi_approved' => null,
				'fsf_libre' => null,
				'deprecated' => (int) ( ! empty( $exception['isDeprecatedLicenseId'] ) ),
				'license_text' => $this->fetch_detail_text( (string) ( $exception['detailsUrl'] ?? '' ), 'licenseExceptionText' ),
				'standard_header' => '',
				'payload' => wp_json_encode( $exception ),
				'source_version' => $source_version,
				'synchronised_at' => $synchronised_at,
			] );
		}
		BaseSettings::set_group( 'spdx_catalogue', [
			'source_version' => $source_version,
			'synchronised_at' => $synchronised_at,
			'last_error' => '',
		] );
		LoggerHelper::write_log( 'SPDX licence catalogue synchronised.', [
			'source_version' => $source_version,
			'license_count' => count( $license_payload['licenses'] ),
			'exception_count' => count( $exception_payload['exceptions'] ),
		] );
		return [
			'source_version' => $source_version,
			'synchronised_at' => $synchronised_at,
			'license_count' => count( $license_payload['licenses'] ),
			'exception_count' => count( $exception_payload['exceptions'] ),
		];
	}

	private function fetch_detail_text( string $details_url, string $key ): string {
		if ( '' === $details_url || false === filter_var( $details_url, FILTER_VALIDATE_URL ) ) {
			return '';
		}
		$host = wp_parse_url( $details_url, PHP_URL_HOST );
		$scheme = wp_parse_url( $details_url, PHP_URL_SCHEME );
		if ( 'https' !== $scheme || 'spdx.org' !== $host ) {
			return '';
		}
		$result = $this->download( $details_url );
		if ( is_wp_error( $result ) ) {
			return '';
		}
		$value = $result[ $key ] ?? '';
		return is_string( $value ) ? SanitizationHelper::textarea( $value ) : '';
	}

	private function approved_source( string $url ): string {
		$url = trim( $url );
		if ( '' === $url ) {
			return '';
		}
		$host = wp_parse_url( $url, PHP_URL_HOST );
		$scheme = wp_parse_url( $url, PHP_URL_SCHEME );
		if ( 'https' !== $scheme || 'raw.githubusercontent.com' !== $host ) {
			return '';
		}
		return $url;
	}

	private function download( string $url ): array|WP_Error {
		$response = wp_safe_remote_get( $url, [
			'timeout' => 20,
			'redirection' => 2,
			'limit_response_size' => 5 * 1024 * 1024,
		] );
		if ( is_wp_error( $response ) ) {
			return new WP_Error( 'projectpress_spdx_catalogue_request', __( 'The SPDX licence catalogue could not be downloaded.', 'projectpress' ) );
		}
		$status = (int) wp_remote_retrieve_response_code( $response );
		if ( $status < 200 || $status >= 300 ) {
			return new WP_Error( 'projectpress_spdx_catalogue_http', __( 'The SPDX licence catalogue returned an unsuccessful response.', 'projectpress' ) );
		}
		$body = wp_remote_retrieve_body( $response );
		try {
			$data = json_decode( (string) $body, true, 512, JSON_THROW_ON_ERROR );
		} catch ( \JsonException $exception ) {
			return new WP_Error( 'projectpress_spdx_catalogue_json', __( 'The SPDX licence catalogue was not valid JSON.', 'projectpress' ) );
		}
		return is_array( $data ) ? $data : new WP_Error( 'projectpress_spdx_catalogue_json', __( 'The SPDX licence catalogue was not valid JSON.', 'projectpress' ) );
	}

	private function parse_license_payload( array $payload ): array|WP_Error {
		if ( ! isset( $payload['licenses'] ) || ! is_array( $payload['licenses'] ) || [] === $payload['licenses'] ) {
			return new WP_Error( 'projectpress_spdx_catalogue_shape', __( 'The SPDX licence catalogue JSON has an invalid shape.', 'projectpress' ) );
		}
		return $payload;
	}

	private function parse_exception_payload( array $payload ): array|WP_Error {
		if ( ! isset( $payload['exceptions'] ) || ! is_array( $payload['exceptions'] ) ) {
			return new WP_Error( 'projectpress_spdx_catalogue_shape', __( 'The SPDX exception catalogue JSON has an invalid shape.', 'projectpress' ) );
		}
		return $payload;
	}

	private function replace_row( array $row ): void {
		$existing = DBHelper::get_row(
			'spdx_catalogue',
			[ 'kind' => (string) $row['kind'], 'identifier' => (string) $row['identifier'] ]
		);
		if ( is_array( $existing ) ) {
			DBHelper::update( 'spdx_catalogue', $row, [ 'id' => (int) $existing['id'] ] );
			return;
		}
		DBHelper::insert( 'spdx_catalogue', $row );
	}

	private function normalise_row( array $row ): array {
		$payload = json_decode( (string) ( $row['payload'] ?? '' ), true );
		return [
			'identifier' => (string) $row['identifier'],
			'kind' => (string) $row['kind'],
			'name' => (string) $row['name'],
			'details_url' => (string) $row['details_url'],
			'reference_url' => (string) $row['reference_url'],
			'osi_approved' => null === $row['osi_approved'] ? null : (bool) $row['osi_approved'],
			'fsf_libre' => null === $row['fsf_libre'] ? null : (bool) $row['fsf_libre'],
			'deprecated' => (bool) $row['deprecated'],
			'source_version' => (string) $row['source_version'],
			'synchronised_at' => (string) $row['synchronised_at'],
			'payload' => is_array( $payload ) ? $payload : [],
		];
	}

	private function failed_update( WP_Error $error ): WP_Error {
		$status = BaseSettings::get_group( 'spdx_catalogue', [] ) ?? [];
		$status['last_error'] = $error->get_error_message();
		BaseSettings::set_group( 'spdx_catalogue', $status );
		LoggerHelper::write_log( 'SPDX licence catalogue update failed: ' . $error->get_error_message() );
		return $error;
	}
}
