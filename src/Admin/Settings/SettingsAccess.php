<?php
/**
 * Global WordPress-role ProjectPress grants.
 *
 * @package ProjectPress
 * @subpackage Admin\Settings
 */
namespace ProjectPress\Admin\Settings;
use ProjectPress\Includes\Core\Roles;
if ( ! defined( 'ABSPATH' ) ) { exit; }

final class SettingsAccess {
	public function render( array $values ): void {
		$roles = wp_roles()->roles;
		$options = array();
		foreach ( $roles as $id => $role ) {
			$options[ $id ] = array(
				'value' => $id, 'label' => translate_user_role( $role['name'] ),
				'disabled' => 'administrator' === $id || ! empty( $role['capabilities']['manage_options'] ),
			);
		}
		$sections = array();
		$grants = array();
		foreach ( Roles::settings_capabilities() as $capability => $definition ) {
			$sections[ $definition['group'] ][ $capability ] = array(
				'type' => 'roles', 'label' => $definition['label'], 'options' => $options,
				'description' => $definition['description'],
				'tooltip' => __( 'Select actual WordPress roles. Administrator grants and unrelated capabilities are preserved; project access checks still apply.', 'projectpress' ),
			);
			$grants[ $capability ] = array_keys( array_filter( $roles, static fn( array $role ): bool => ! empty( $role['capabilities'][ $capability ] ) ) );
		}
		SettingsTable::render( 'access', $grants, $sections );
	}
}
