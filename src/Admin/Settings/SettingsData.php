<?php
/**
 * Global retention policy availability.
 *
 * @package ProjectPress
 * @subpackage Admin\Settings
 */
namespace ProjectPress\Admin\Settings;
if ( ! defined( 'ABSPATH' ) ) { exit; }

final class SettingsData {
	public function render( array $values ): void {
		$fields = array();
		foreach ( array(
			'cleanup' => array( __( 'Automatic Cleanup', 'projectpress' ), __( 'No automatic retention cleanup is implemented. Data is preserved.', 'projectpress' ) ),
			'retention' => array( __( 'Retention Periods', 'projectpress' ), __( 'No retention periods are applied. Eligibility and periods must be explicitly defined before cleanup is enabled.', 'projectpress' ) ),
			'uninstall' => array( __( 'Uninstall Deletion', 'projectpress' ), __( 'A verified uninstall deletion consumer is not yet implemented. No deletion switch is offered here.', 'projectpress' ) ),
		) as $key => $definition ) {
			$fields[ $key ] = array(
				'type' => 'read', 'disabled' => true, 'label' => $definition[0],
				'description' => __( 'Global data-lifecycle policy; not an individual project preference.', 'projectpress' ),
				'tooltip' => __( 'Settings saves do not delete data. Shared WordPress users and separately installed plugins must remain untouched.', 'projectpress' ),
				'value' => $definition[1],
			);
		}
		SettingsTable::render( 'data', $values, array( __( 'Data & Retention', 'projectpress' ) => $fields ) );
	}
}
