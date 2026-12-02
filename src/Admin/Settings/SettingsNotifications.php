<?php
/**
 * Global in-app notification policy.
 *
 * @package ProjectPress
 * @subpackage Admin\Settings
 */
namespace ProjectPress\Admin\Settings;
if ( ! defined( 'ABSPATH' ) ) { exit; }

final class SettingsNotifications {
	public function render( array $values ): void {
		$fields = array(
			'enabled' => array(
				'label' => __( 'Global In-App Notifications', 'projectpress' ),
				'description' => __( 'Allow creation of in-app notifications across all projects.', 'projectpress' ),
				'tooltip' => __( 'Existing notifications remain readable. Email and personal subscriptions are separate.', 'projectpress' ),
			),
		);
		foreach ( array(
			'assignment_notifications' => __( 'Assignment Notifications', 'projectpress' ),
			'due_date_notifications' => __( 'Due Date Notifications', 'projectpress' ),
			'milestone_notifications' => __( 'Milestone Notifications', 'projectpress' ),
		) as $key => $label ) {
			$fields[ $key ] = array(
				'label' => $label, 'disabled' => true,
				'description' => __( 'Event generation is not yet connected; this option cannot be changed here.', 'projectpress' ),
				'tooltip' => __( 'Stored preferences are preserved. Reminder timing and email delivery are not implemented.', 'projectpress' ),
			);
		}
		SettingsTable::render( 'notifications', $values, array( __( 'Global Notification Policy', 'projectpress' ) => $fields ) );
	}
}
