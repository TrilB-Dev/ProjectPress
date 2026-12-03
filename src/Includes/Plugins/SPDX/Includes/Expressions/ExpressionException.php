<?php
/**
 * SPDX expression parse exception.
 *
 * @package ProjectPress\Includes\Plugins\SPDX\Includes\Expressions
 */

namespace ProjectPress\Includes\Plugins\SPDX\Includes\Expressions;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class ExpressionException extends \RuntimeException {
	private int $position;

	public function __construct( string $message, int $position = 0 ) {
		parent::__construct( $message );
		$this->position = $position;
	}

	public function get_position(): int {
		return $this->position;
	}
}
