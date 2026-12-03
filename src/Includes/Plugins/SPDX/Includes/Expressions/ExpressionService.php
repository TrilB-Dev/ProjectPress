<?php
/**
 * SPDX licence expression parser and validator.
 *
 * @package ProjectPress\Includes\Plugins\SPDX\Includes\Expressions
 */

namespace ProjectPress\Includes\Plugins\SPDX\Includes\Expressions;

use ProjectPress\Includes\Plugins\SPDX\Includes\Licences\Catalogue;
use WP_Error;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class ExpressionService {
	private ?Catalogue $catalogue;

	public function __construct( ?Catalogue $catalogue = null ) {
		$this->catalogue = $catalogue;
	}

	public function validate( string $expression ): array|WP_Error {
		$expression = trim( $expression );
		if ( '' === $expression ) {
			return [
				'valid' => false,
				'normalised' => '',
				'tokens' => [],
				'errors' => [ [
					'code' => 'empty_expression',
					'severity' => 'error',
					'category' => 'expression',
					'message' => __( 'The SPDX licence expression is empty.', 'projectpress' ),
					'position' => 0,
				] ],
			];
		}
		try {
			$parser = new ExpressionParser( $expression );
			$node = $parser->parse();
			$normalised = $node->to_string();
			$errors = $this->catalogue_errors( $node );
			return [
				'valid' => [] === $errors,
				'normalised' => $normalised,
				'tokens' => $parser->tokens(),
				'errors' => $errors,
			];
		} catch ( ExpressionException $exception ) {
			return [
				'valid' => false,
				'normalised' => '',
				'tokens' => [],
				'errors' => [ [
					'code' => 'invalid_expression',
					'severity' => 'error',
					'category' => 'expression',
					'message' => $exception->getMessage(),
					'position' => $exception->get_position(),
				] ],
			];
		}
	}

	public function normalise( string $expression ): string|WP_Error {
		$result = $this->validate( $expression );
		if ( is_wp_error( $result ) || ! $result['valid'] ) {
			return is_wp_error( $result )
				? $result
				: new WP_Error( 'projectpress_spdx_expression_invalid', __( 'The SPDX licence expression is invalid.', 'projectpress' ) );
		}
		return $result['normalised'];
	}

	private function catalogue_errors( ExpressionNode $node ): array {
		if ( null === $this->catalogue ) {
			return [];
		}
		$errors = [];
		foreach ( $node->identifiers() as $identifier ) {
			if ( str_starts_with( $identifier, 'LicenseRef-' ) ) {
				continue;
			}
			if ( null === $this->catalogue->find( $identifier ) ) {
				$errors[] = [
					'code' => 'unknown_identifier',
					'severity' => 'error',
					'category' => 'licence',
					'message' => sprintf( __( 'Unknown SPDX licence identifier: %s', 'projectpress' ), $identifier ),
					'identifier' => $identifier,
				];
			}
		}
		return $errors;
	}
}
