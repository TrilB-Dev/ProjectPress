<?php
/**
 * Global authored-content defaults and attachment boundaries.
 *
 * @package ProjectPress
 * @subpackage Admin\Settings
 */
namespace ProjectPress\Admin\Settings;
use ProjectPress\Includes\Core\Defaults;
if ( ! defined( 'ABSPATH' ) ) { exit; }

final class SettingsContent {
	public function render( array $values ): void {
		$fields = array();
		foreach ( array(
			'discussion_publication_state' => __( 'Default Discussion Publication State', 'projectpress' ),
			'note_publication_state' => __( 'Default Note Publication State', 'projectpress' ),
			'document_publication_state' => __( 'Default Document Publication State', 'projectpress' ),
		) as $key => $label ) {
			$fields[ $key ] = array(
				'type' => 'select', 'label' => $label, 'options' => Defaults::content_publication_states(),
				'description' => __( 'Initial WordPress publication state for newly created content.', 'projectpress' ),
				'tooltip' => __( 'Publication state is separate from project access. Existing content is unchanged.', 'projectpress' ),
			);
		}
		$fields['attachment_policy'] = array(
			'type' => 'read', 'disabled' => true, 'label' => __( 'Attachment Policy', 'projectpress' ),
			'description' => __( 'WordPress owns media identity and upload restrictions.', 'projectpress' ),
			'tooltip' => __( 'A project association does not automatically protect a public media URL. Protected delivery is not implemented.', 'projectpress' ),
			'value' => __( 'WordPress upload limits apply. Detaching an attachment does not delete it.', 'projectpress' ),
		);
		SettingsTable::render( 'content', $values, array( __( 'Files & Content', 'projectpress' ) => $fields ) );
	}
}
