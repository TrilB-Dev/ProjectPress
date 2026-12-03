<?php
/**
 * SPDX report export service.
 *
 * @package ProjectPress\Includes\Plugins\SPDX\Includes\Reports
 */

namespace ProjectPress\Includes\Plugins\SPDX\Includes\Reports;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class ReportService {
	public function json( array $report ): string {
		return function_exists( '\\wp_json_encode' )
			? (string) \wp_json_encode( $report, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES )
			: (string) json_encode( $report, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES );
	}

	public function csv( array $rows, array $columns = [] ): string {
		$rows = array_values( $rows );
		if ( [] === $rows ) {
			return '';
		}
		$columns = [] !== $columns ? $columns : array_keys( $rows[0] );
		$lines = [];
		$lines[] = $this->csv_line( $columns );
		foreach ( $rows as $row ) {
			$line = [];
			foreach ( $columns as $column ) {
				$line[] = $row[ $column ] ?? '';
			}
			$lines[] = $this->csv_line( $line );
		}
		return implode( "\r\n", $lines );
	}

	private function csv_line( array $values ): string {
		$escaped = [];
		foreach ( $values as $value ) {
			$value = is_array( $value ) ? wp_json_encode( $value ) : (string) $value;
			$escaped[] = '"' . str_replace( '"', '""', $value ) . '"';
		}
		return implode( ',', $escaped );
	}
}
