<?php
/**
 * SPDX plugin assets.
 *
 * @package ProjectPress\Includes\Plugins\SPDX\Assets
 */

namespace ProjectPress\Includes\Plugins\SPDX\Assets;

use ProjectPress\Assets\Assets as RootAssets;
use ProjectPress\Includes\Functions\Helpers\LoaderHelper;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class Assets extends RootAssets {
	public function register(): void {
		( new LoaderHelper() )->register_component(
			$this,
			[
				[
					'type' => 'filter',
					'hook' => 'projectpress_admin_assets',
					'callback' => 'register_admin_assets',
					'accepted_args' => 2,
				],
			]
		)->run();
	}

	public function register_admin_assets( array $assets, string $context = 'admin' ): array {
		if ( 'admin' !== $context ) {
			return $assets;
		}
		$current_page = sanitize_text_field( wp_unslash( $_GET['page'] ?? '' ) );
		if ( 'projectpress' !== $current_page ) {
			return $assets;
		}
		$assets['scripts'][] = [
			'handle' => 'projectpress-spdx',
			'src' => PROJECTPRESS_PLUGINS_URL . '/SPDX/Assets/dist/js/admin.plugins.spdx.js',
			'deps' => [ 'projectpress-bootstrap' ],
			'version' => PROJECTPRESS_VERSION,
			'in_footer' => true,
		];
		return $assets;
	}
}
