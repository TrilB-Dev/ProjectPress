<?php
/**
 * External SPDX tool status service.
 *
 * @package ProjectPress\Includes\Plugins\SPDX\Includes\Tools
 */

namespace ProjectPress\Includes\Plugins\SPDX\Includes\Tools;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class ToolStatusService {
	public function status(): array {
		return [
			'enabled' => false,
			'adapters' => [],
			'notice' => __( 'External SPDX tool integrations are not included in this interface.', 'projectpress' ),
		];
	}
}
