<?php
/**
 * Global project creation defaults.
 *
 * @package ProjectPress
 * @subpackage Admin\Settings
 */
namespace ProjectPress\Admin\Settings;
use ProjectPress\Includes\Core\Defaults;
if ( ! defined( 'ABSPATH' ) ) { exit; }

final class SettingsProjects {
	public function render( array $values ): void {
		$fields = array();
		foreach ( array(
			'default_status' => array( __( 'Default Project Status', 'projectpress' ), Defaults::project_status_labels() ),
			'default_priority' => array( __( 'Default Project Priority', 'projectpress' ), Defaults::project_priority_labels() ),
			'default_visibility' => array( __( 'Default Project Visibility', 'projectpress' ), Defaults::project_visibility_labels() ),
		) as $key => $definition ) {
			$fields[ $key ] = array(
				'type' => 'select', 'label' => $definition[0], 'options' => $definition[1],
				'description' => __( 'Initial value for newly created projects.', 'projectpress' ),
				'tooltip' => __( 'Existing project values are unchanged. An explicit valid creation value takes precedence.', 'projectpress' ),
			);
		}
		SettingsTable::render( 'projects', $values, array( __( 'Global Project Defaults', 'projectpress' ) => $fields ) );
	}
}
