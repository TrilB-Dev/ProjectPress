<?php

declare( strict_types=1 );

namespace ProjectPress\Tests\Unit;

use PHPUnit\Framework\TestCase;
use ProjectPress\Includes\Plugins\SPDX\Includes\Expressions\ExpressionService;

final class SPDXExpressionTest extends TestCase {
	public function validExpressions(): array {
		return [
			[ 'MIT' ],
			[ 'GPL-2.0-only' ],
			[ 'GPL-2.0-or-later' ],
			[ 'MIT OR Apache-2.0' ],
			[ 'MIT AND BSD-3-Clause' ],
			[ 'GPL-2.0-only WITH Classpath-exception-2.0' ],
			[ '(MIT OR Apache-2.0) AND BSD-3-Clause' ],
			[ 'LicenseRef-Proprietary-Component' ],
			[ 'DocumentRef-Source:LicenseRef-Proprietary' ],
		];
	}

	/**
	 * @dataProvider validExpressions
	 */
	public function testValidExpressionsParse( string $expression ): void {
		$result = ( new ExpressionService() )->validate( $expression );
		$this->assertSame( true, $result['valid'] );
		$this->assertNotSame( '', $result['normalised'] );
	}

	public function invalidExpressions(): array {
		return [
			[ '' ],
			[ 'MIT XOR Apache-2.0' ],
			[ 'MIT OR OR Apache-2.0' ],
			[ '(MIT OR Apache-2.0' ],
			[ 'GPL-2.0-only WITH' ],
		];
	}

	/**
	 * @dataProvider invalidExpressions
	 */
	public function testInvalidExpressionsReturnStructuredErrors( string $expression ): void {
		$result = ( new ExpressionService() )->validate( $expression );
		$this->assertSame( false, $result['valid'] );
		$this->assertNotEmpty( $result['errors'] );
		$this->assertArrayHasKey( 'message', $result['errors'][0] );
	}
}
