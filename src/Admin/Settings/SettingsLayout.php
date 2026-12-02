<?php
/**
 * Installation presentation defaults.
 *
 * @package ProjectPress
 * @subpackage Admin\Settings
 */
namespace ProjectPress\Admin\Settings;
if ( ! defined( 'ABSPATH' ) ) { exit; }

final class SettingsLayout {
	public function render( array $values, string $section = 'general' ): void {
		SettingsTable::render( 'layout', $values, array(
			__( 'Global Presentation Defaults', 'projectpress' ) => array(
				'workspace_compact_header' => array(
					'label' => __( 'Default Compact Workspace Header', 'projectpress' ),
					'description' => __( 'Use a smaller header across project workspaces.', 'projectpress' ),
					'tooltip' => __( 'An installation presentation baseline, not a personal preference.', 'projectpress' ),
				),
				'workspace_show_activity' => array(
					'label' => __( 'Default Workspace Activity Display', 'projectpress' ),
					'description' => __( 'Show recent activity on workspace overviews.', 'projectpress' ),
					'tooltip' => __( 'Hiding activity does not stop recording or remove existing records.', 'projectpress' ),
				),
				'dashboard_show_summary' => array(
					'label' => __( 'Dashboard Summary', 'projectpress' ),
					'description' => __( 'Show the installation dashboard summary.', 'projectpress' ),
					'tooltip' => __( 'This does not change report permissions or project data.', 'projectpress' ),
				),
			),
		) );
	}
}
