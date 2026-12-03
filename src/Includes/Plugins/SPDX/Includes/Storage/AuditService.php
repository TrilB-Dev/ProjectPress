<?php
/**
 * SPDX audit event service.
 *
 * @package ProjectPress\Includes\Plugins\SPDX\Includes\Storage
 */

namespace ProjectPress\Includes\Plugins\SPDX\Includes\Storage;

use ProjectPress\Includes\Functions\Helpers\DBHelper;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class AuditService {
	public function record( ?int $project_id, string $event_key, array $payload = [] ): bool {
		$payload = $this->redact( $payload );
		return false !== DBHelper::insert( 'spdx_audit_events', [
			'project_id' => $project_id,
			'user_id' => get_current_user_id(),
			'event_key' => sanitize_key( $event_key, 'spdx_event' ),
			'payload' => wp_json_encode( $payload ),
			'created_at' => current_time( 'mysql', true ),
		] );
	}

	private function redact( array $payload ): array {
		foreach ( array_keys( $payload ) as $key ) {
			if ( in_array( strtolower( (string) $key ), [ 'token', 'secret', 'password', 'credential', 'authorization' ], true ) ) {
				$payload[ $key ] = '[REDACTED]';
			} elseif ( is_array( $payload[ $key ] ) ) {
				$payload[ $key ] = $this->redact( $payload[ $key ] );
			}
		}
		return $payload;
	}
}
