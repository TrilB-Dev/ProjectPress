<?php
/**
 * Global ProjectPress identity and list defaults.
 *
 * @package ProjectPress
 * @subpackage Admin\Settings
 */
namespace ProjectPress\Admin\Settings;
if ( ! defined( 'ABSPATH' ) ) { exit; }

final class SettingsGeneral {
	public function render( array $values ): void {
		SettingsTable::render( 'general', $values, array(
			__( 'Installation Defaults', 'projectpress' ) => array(
				'product_name' => array(
					'type' => 'text', 'label' => __( 'Product Name', 'projectpress' ),
					'description' => __( 'The display name of this ProjectPress installation.', 'projectpress' ),
					'tooltip' => __( 'Does not change plugin identifiers, routes or capabilities.', 'projectpress' ),
				),
				'product_description' => array(
					'type' => 'textarea', 'label' => __( 'Product Description', 'projectpress' ),
					'description' => __( 'Describe how this installation is used.', 'projectpress' ),
					'tooltip' => __( 'This is global context, not an individual project description.', 'projectpress' ),
				),
				'items_per_page' => array(
					'type' => 'number', 'label' => __( 'Items Per Page', 'projectpress' ),
					'description' => __( 'Default project administration list size, from 1 to 100.', 'projectpress' ),
					'tooltip' => __( 'Explicit list or API page-size selections take precedence.', 'projectpress' ),
				),
			),
		) );
	}
}
