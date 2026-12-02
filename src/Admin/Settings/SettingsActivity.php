<?php
/**
 * Global project activity policy.
 *
 * @package ProjectPress
 * @subpackage Admin\Settings
 */
namespace ProjectPress\Admin\Settings;
if ( ! defined( 'ABSPATH' ) ) { exit; }

final class SettingsActivity {
	public function render( array $values ): void {
		SettingsTable::render( 'activity', $values, array(
			__( 'Project Lifecycle Activity', 'projectpress' ) => array(
				'enabled' => array(
					'label' => __( 'Record Project Activity', 'projectpress' ),
					'description' => __( 'Record project creation and update activity.', 'projectpress' ),
					'tooltip' => __( 'Existing activity is preserved. Diagnostic logging and permission checks remain independent.', 'projectpress' ),
				),
			),
		) );
	}
}
