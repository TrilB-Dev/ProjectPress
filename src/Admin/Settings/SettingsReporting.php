<?php
/**
 * Global report presentation defaults.
 *
 * @package ProjectPress
 * @subpackage Admin\Settings
 */
namespace ProjectPress\Admin\Settings;
if ( ! defined( 'ABSPATH' ) ) { exit; }

final class SettingsReporting {
	public function render( array $values ): void {
		SettingsTable::render( 'reporting', $values, array(
			__( 'Global Reporting Defaults', 'projectpress' ) => array(
				'show_totals' => array(
					'label' => __( 'Show Record Totals', 'projectpress' ),
					'description' => __( 'Show canonical record totals in project report workspaces.', 'projectpress' ),
					'tooltip' => __( 'This affects presentation only; report data and API permissions remain unchanged.', 'projectpress' ),
				),
				'show_status_breakdown' => array(
					'label' => __( 'Show Status Breakdowns', 'projectpress' ),
					'description' => __( 'Show status counts in project report workspaces.', 'projectpress' ),
					'tooltip' => __( 'No duplicate report records or progress formulas are introduced.', 'projectpress' ),
				),
			),
		) );
	}
}
