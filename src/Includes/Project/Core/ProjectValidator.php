<?php
/**
 * Validates project input data.
 *
 * @package ProjectPress\Includes\Project\Core
 * @since 1.0.0
 */

namespace ProjectPress\Includes\Project\Core;

use ProjectPress\Includes\Functions\Helpers\SanitizationHelper;
use ProjectPress\Includes\Functions\Admin\FunctionsProjects;
use ProjectPress\Includes\Settings\Settings;
use WP_Error;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Sanitises and validates project fields.
 *
 * @since 1.0.0
 */
final class ProjectValidator {
	/**
	 * Validate complete or partial project input.
	 *
	 * @param array $input Project input.
	 * @param bool  $partial Whether validation is partial.
	 * @return array|WP_Error
	 * @since 1.0.0
	 */
	public function validate( array $input, bool $partial = false ) {
		$clean = array();

		if ( ! $partial || array_key_exists( 'name', $input ) ) {
			$clean['name'] = SanitizationHelper::text( $input['name'] ?? '' );
			if ( '' === $clean['name'] ) {
				return new WP_Error( 'projectpress_project_name_required', __( 'A project name is required.', 'projectpress' ) );
			}
		}

		if ( array_key_exists( 'description', $input ) ) {
			$clean['description'] = SanitizationHelper::textarea( $input['description'] );
		}
		if ( array_key_exists( 'slug', $input ) ) {
			$clean['slug'] = SanitizationHelper::slug( $input['slug'] );
		}
		if ( array_key_exists( 'key', $input ) ) {
			$clean['key'] = strtoupper( SanitizationHelper::key( $input['key'] ) );
		}

		foreach ( array( 'parent_id', 'owner_id' ) as $field ) {
			if ( array_key_exists( $field, $input ) ) {
				$clean[ $field ] = SanitizationHelper::integer( $input[ $field ] ) ?: null;
			}
		}

		$allowed = array(
			'status' => ProjectClassificationRepository::value_slugs('pp_status'),
			'priority' => ProjectClassificationRepository::value_slugs('pp_priority'),
			'visibility' => array_keys(FunctionsProjects::project_visibility_labels()),
		);
		$global_defaults = Settings::get_group( Settings::PROJECTS, array() );
		$fallbacks = array(
			'status' => ProjectClassificationRepository::value_default('pp_status', $global_defaults['default_status'] ?? '', 'planning'),
			'priority' => ProjectClassificationRepository::value_default('pp_priority', $global_defaults['default_priority'] ?? '', 'normal'),
			'visibility' => in_array($global_defaults['default_visibility'] ?? '', array_keys(FunctionsProjects::project_visibility_labels()), true)
				? $global_defaults['default_visibility']
				: 'private',
		);

		foreach ( $allowed as $field => $values ) {
			if ( array_key_exists( $field, $input ) || ! $partial ) {
				$value = SanitizationHelper::key( $input[ $field ] ?? $fallbacks[ $field ] );
				if ( ! empty( $values ) && ! in_array( $value, $values, true ) ) {
					return new WP_Error( 'projectpress_invalid_' . $field, sprintf( __( 'Invalid project %s.', 'projectpress' ), $field ) );
				}
				$clean[ $field ] = $value;
			}
		}

		foreach ( array( 'start_date', 'target_end_date', 'actual_end_date' ) as $field ) {
			if ( array_key_exists( $field, $input ) ) {
				$value = SanitizationHelper::text( $input[ $field ] );
				if ( '' !== $value && false === strtotime( $value ) ) {
					return new WP_Error( 'projectpress_invalid_' . $field, __( 'An invalid project date was supplied.', 'projectpress' ) );
				}
				$clean[ $field ] = '' === $value ? null : gmdate( 'Y-m-d H:i:s', strtotime( $value ) );
			}
		}

		if ( array_key_exists( 'wizard', $input ) ) {
			$wizard = absint( $input['wizard'] );
			if ( ! in_array( $wizard, array( 0, 1, 2, 3, 4, 5, 6, 9 ), true ) ) {
				return new WP_Error( 'projectpress_invalid_wizard', __( 'An invalid project wizard status was supplied.', 'projectpress' ) );
			}
			$clean['wizard'] = $wizard;
		}

		return $clean;
	}
}
