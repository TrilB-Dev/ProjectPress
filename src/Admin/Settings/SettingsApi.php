<?php
/**
 * Global core resource API policy.
 *
 * @package ProjectPress
 * @subpackage Admin\Settings
 */
namespace ProjectPress\Admin\Settings;
if ( ! defined( 'ABSPATH' ) ) { exit; }

final class SettingsApi {
	public function render( array $values ): void {
		SettingsTable::render( 'api', $values, array(
			__( 'Core Project Resource API', 'projectpress' ) => array(
				'resources_enabled' => array(
					'label' => __( 'Core Resource API', 'projectpress' ),
					'description' => __( 'Allow ProjectPress project-resource REST requests.', 'projectpress' ),
					'tooltip' => __( 'Disabled requests return an explicit error. Settings rendering, plugin and licence endpoints are unaffected.', 'projectpress' ),
				),
				'writes_enabled' => array(
					'label' => __( 'Core API Writes', 'projectpress' ),
					'description' => __( 'Allow supported project-resource REST mutations.', 'projectpress' ),
					'tooltip' => __( 'Authentication and project permissions remain required. Browser settings saves are independent.', 'projectpress' ),
				),
			),
		) );
	}
}
