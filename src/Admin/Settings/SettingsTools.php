<?php
/**
 * Global diagnostic preferences.
 *
 * @package ProjectPress
 * @subpackage Admin\Settings
 */
namespace ProjectPress\Admin\Settings;
if ( ! defined( 'ABSPATH' ) ) { exit; }

final class SettingsTools {
	public function render( array $values ): void {
		SettingsTable::render( 'tools', $values, array(
			__( 'Diagnostics', 'projectpress' ) => array(
				'debug_logging' => array(
					'label' => __( 'Debug Logging', 'projectpress' ),
					'description' => __( 'Enable ProjectPress diagnostic logging.', 'projectpress' ),
					'tooltip' => __( 'WordPress debugging may independently enable diagnostics. Do not include credentials in logs.', 'projectpress' ),
				),
				'console_logging' => array(
					'label' => __( 'Console Logging', 'projectpress' ),
					'description' => __( 'Enable browser-console diagnostic output.', 'projectpress' ),
					'tooltip' => __( 'This does not enable project activity recording.', 'projectpress' ),
				),
			),
		) );
	}
}
