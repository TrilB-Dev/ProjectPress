<?php
/**
 * SPDX licence expression parser.
 *
 * @package ProjectPress\Includes\Plugins\SPDX\Includes\Expressions
 */

namespace ProjectPress\Includes\Plugins\SPDX\Includes\Expressions;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class ExpressionParser {
	private string $expression;
	private array $tokens;
	private int $position = 0;

	public function __construct( string $expression ) {
		$this->expression = $expression;
		$this->tokens = $this->tokenize( $expression );
	}

	public function tokens(): array {
		return $this->tokens;
	}

	public function parse(): ExpressionNode {
		$node = $this->parse_or();
		if ( $this->position < count( $this->tokens ) ) {
			throw new ExpressionException(
				sprintf( __( 'Unexpected token: %s', 'projectpress' ), $this->tokens[ $this->position ]['value'] ),
				(int) $this->tokens[ $this->position ]['position']
			);
		}
		return $node;
	}

	private function parse_or(): ExpressionNode {
		$left = $this->parse_and();
		while ( $this->match( 'OR' ) ) {
			$right = $this->parse_and();
			$left = ExpressionNode::combination( 'OR', $left, $right );
		}
		return $left;
	}

	private function parse_and(): ExpressionNode {
		$left = $this->parse_primary();
		while ( $this->match( 'AND' ) ) {
			$right = $this->parse_primary();
			$left = ExpressionNode::combination( 'AND', $left, $right );
		}
		return $left;
	}

	private function parse_primary(): ExpressionNode {
		$token = $this->peek();
		if ( null === $token ) {
			throw new ExpressionException( __( 'The expression ended unexpectedly.', 'projectpress' ), strlen( $this->expression ) );
		}
		if ( '(' === $token['value'] ) {
			$this->position++;
			$node = $this->parse_or();
			if ( ! $this->match_value( ')' ) ) {
				throw new ExpressionException( __( 'Missing closing parenthesis.', 'projectpress' ), (int) $token['position'] );
			}
			return $node;
		}
		if ( 'identifier' !== $token['type'] ) {
			throw new ExpressionException(
				sprintf( __( 'Expected a licence identifier, found %s.', 'projectpress' ), $token['value'] ),
				(int) $token['position']
			);
		}
		$this->position++;
		$identifier = $token['value'];
		if ( $this->match( 'WITH' ) ) {
			$exception = $this->peek();
			if ( null === $exception || 'identifier' !== $exception['type'] ) {
				throw new ExpressionException( __( 'WITH requires a licence exception identifier.', 'projectpress' ), strlen( $this->expression ) );
			}
			$this->position++;
			$identifier .= ' WITH ' . $exception['value'];
		}
		return ExpressionNode::identifier( $identifier );
	}

	private function match( string $operator ): bool {
		$token = $this->peek();
		if ( null === $token || $token['value'] !== $operator ) {
			return false;
		}
		$this->position++;
		return true;
	}

	private function match_value( string $value ): bool {
		$token = $this->peek();
		if ( null === $token || $token['value'] !== $value ) {
			return false;
		}
		$this->position++;
		return true;
	}

	private function peek(): ?array {
		return $this->tokens[ $this->position ] ?? null;
	}

	private function tokenize( string $expression ): array {
		$tokens = [];
		$length = strlen( $expression );
		$offset = 0;
		while ( $offset < $length ) {
			if ( ctype_space( $expression[ $offset ] ) ) {
				$offset++;
				continue;
			}
			if ( '(' === $expression[ $offset ] || ')' === $expression[ $offset ] ) {
				$tokens[] = [ 'type' => 'parenthesis', 'value' => $expression[ $offset ], 'position' => $offset ];
				$offset++;
				continue;
			}
			if ( preg_match( '/[A-Za-z0-9_.+:-]/', $expression[ $offset ] ) ) {
				$start = $offset;
				while ( $offset < $length && preg_match( '/[A-Za-z0-9_.+:-]/', $expression[ $offset ] ) ) {
					$offset++;
				}
				$value = substr( $expression, $start, $offset - $start );
				$upper = strtoupper( $value );
				if ( in_array( $upper, [ 'AND', 'OR', 'WITH' ], true ) ) {
					$tokens[] = [ 'type' => 'operator', 'value' => $upper, 'position' => $start ];
				} else {
					$tokens[] = [ 'type' => 'identifier', 'value' => $value, 'position' => $start ];
				}
				continue;
			}
			throw new ExpressionException(
				sprintf( __( 'Invalid character at position %d.', 'projectpress' ), $offset ),
				$offset
			);
		}
		return $tokens;
	}
}
