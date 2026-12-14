<?php
/**
 * VCPHelper class
 *
 * @package ProjectPress
 * @subpackage Includes\Functions\Helpers
 * @since 1.0.0
 */
//prettier-ignore
namespace ProjectPress\Includes\Functions\Helpers;

if (!defined('ABSPATH')) {
    exit; // Exit if accessed directly
}

class VCPHelper {

	public function calendar() {
    }
	public function time() {
    }
	/**
     * Register and enqueue the delegated media-picker script through the helper.
     *
     * @return void
	 * @since 1.0.0
     */
    private static function register_and_enqueue_script(): void {

        if (!defined("PROJECTPRESS_ASSETS_URL")) {
            return;
        }

        $script_handle = "projectpress-admin-vcp";
        $script_src = PROJECTPRESS_ASSETS_URL . "/dist/js/admin.vcp.js";
		$script_dep = ["projectpress-bootstrap"];
		
		$style_handle = "projectpress-admin-vcp-style";
		$style_src = PROJECTPRESS_ASSETS_URL . "/dist/css/admin.vcp.css";
		$style_dep = ["projectpress-bootstrap"];

        if (function_exists("wp_script_is") && !wp_script_is($script_handle, "registered")) {
            if (function_exists("wp_register_script")) {
                wp_register_script(
                    $script_handle,
                    $script_src,
                    $script_dep,
                    defined("PROJECTPRESS_VERSION") ? PROJECTPRESS_VERSION : false,
                    true,
                );
            }
        }
		if (function_exists("wp_style_is") && !wp_style_is($style_handle, "registered")) {
			if (function_exists("wp_register_style")) {
				wp_register_style(
					$style_handle,
					$style_src,
					$style_dep,
					defined("PROJECTPRESS_VERSION") ? PROJECTPRESS_VERSION : false
				);
			}
		}

        if (function_exists("wp_enqueue_script")) {
            wp_enqueue_script($script_handle);
        }
		if (function_exists("wp_enqueue_style")) {
			wp_enqueue_style($style_handle, $style_src, $style_dep);
		}
    }
    // Add your helper methods here
}
