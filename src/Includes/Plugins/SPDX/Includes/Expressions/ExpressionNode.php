<?php
/**
 * SPDX expression syntax node.
 *
 * @package ProjectPress\Includes\Plugins\SPDX\Includes\Expressions
 */

namespace ProjectPress\Includes\Plugins\SPDX\Includes\Expressions;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class ExpressionNode {
	private string $operator;
	private array $children;

	private function __construct( string $operator, array $children ) {
		$this->operator = $operator;
		$this->children = $children;
	}

	public static function identifier( string $identifier ): self {
		return new self( 'identifier', [ $identifier ] );
	}

	public static function combination( string $operator, ExpressionNode $left, ExpressionNode $right ): self {
		return new self( $operator, [ $left, $right ] );
	}

	public function to_string(): string {
		if ( 'identifier' === $this->operator ) {
			return (string) $this->children[0];
		}
		$left = $this->children[0]->to_string();
		$right = $this->children[1]->to_string();
		return '(' . $left . ' ' . $this->operator . ' ' . $right . ')';
	}

	public function identifiers(): array {
		if ( 'identifier' === $this->operator ) {
			return [ (string) $this->children[0] ];
		}
		return array_merge(
			$this->children[0]->identifiers(),
			$this->children[1]->identifiers()
		);
	}
}
