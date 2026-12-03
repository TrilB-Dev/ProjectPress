<?php
/**
 * SPDX plugin translations.
 *
 * @package ProjectPress\Includes\Plugins\SPDX\Includes\Core
 */

namespace ProjectPress\Includes\Plugins\SPDX\Includes\Core;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class I18n {
	public static function load_textdomain(): void {
		load_plugin_textdomain(
			'projectpress-spdx',
			false,
			dirname( dirname( __DIR__ ) ) . '/Language'
		);
	}
}
