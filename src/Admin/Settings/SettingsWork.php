<?php
/**
 * Global work creation defaults.
 *
 * @package ProjectPress
 * @subpackage Admin\Settings
 */
namespace ProjectPress\Admin\Settings;
use ProjectPress\Includes\Functions\Admin\FunctionsSettings;
if ( ! defined( 'ABSPATH' ) ) { exit; }

final class SettingsWork {
	public function render( array $values ): void {
		$fields = array();
		$labels = array(
			'default_task_status' => __( 'Default Task Status', 'projectpress' ),
			'default_task_priority' => __( 'Default Task Priority', 'projectpress' ),
			'default_milestone_status' => __( 'Default Milestone Status', 'projectpress' ),
			'default_requirement_status' => __( 'Default Requirement Status', 'projectpress' ),
			'default_feature_status' => __( 'Default Feature Status', 'projectpress' ),
			'default_story_status' => __( 'Default User Story Status', 'projectpress' ),
		);
		foreach ( $labels as $key => $label ) {
			$fields[ $key ] = array(
				'type' => 'select', 'label' => $label, 'options' => FunctionsSettings::allowed_values( 'work' )[ $key ],
				'description' => __( 'Initial value when new project work is created.', 'projectpress' ),
				'tooltip' => __( 'Uses the owning domain lifecycle. Existing records and project planning preferences are unchanged.', 'projectpress' ),
			);
		}
		SettingsTable::render( 'work', $values, array( __( 'Global Work Defaults', 'projectpress' ) => $fields ) );
	}
}
