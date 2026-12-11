<?php
/**
 * Admin functions for ProjectPress projects.
 *
 * @package ProjectPress
 * @subpackage Includes\Functions\Admin
 * @since 1.0.0
 */

namespace ProjectPress\Includes\Functions\Admin;

if (!defined("ABSPATH")) {
    exit();
}

final class FunctionsProjects {
    /**
     * Get canonical visibility labels.
     *
     * @return array<string, string> Canonical visibility labels.
     * @since 1.0.0
     */
    public static function project_visibility_labels(): array {
        return [
            "private" => __("Private", "projectpress"),
            "public" => __("Public", "projectpress"),
            "team" => __("Team", "projectpress"),
        ];
    }
    /**
     * Get canonical priority labels.
     *
     * @return array<string, string> Canonical priority labels.
     * @since 1.0.0
     */
    public static function project_priority_labels(): array {
        return [
            "low" => __("Low", "projectpress"),
            "normal" => __("Normal", "projectpress"),
            "high" => __("High", "projectpress"),
            "urgent" => __("Urgent", "projectpress"),
        ];
    }
}
