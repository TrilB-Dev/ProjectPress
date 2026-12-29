<?php
/**
 * ProjectPress date and time formatting helper.
 *
 * @package ProjectPress\Includes\Functions\Helpers
 * @since 1.0.0
 */

namespace ProjectPress\Includes\Functions\Helpers;

use ProjectPress\Includes\Project\Core\ProjectSettingsRepository;
use ProjectPress\Includes\Settings\Settings;

if (!defined("ABSPATH")) {
    exit();
}

final class DateTimeHelper {
    /**
     * Format a date value according to the project's date format.
     *
     * @param mixed $value The date value to format.
     * @param int $project_id The project ID.
     * @return string The formatted date.
     * @since 1.0.0
     */
    public static function format_date($value, int $project_id = 0): string {
        $timestamp = self::timestamp($value);
        if (!$timestamp) {
            return "";
        }
        return date_i18n(self::date_format($project_id), $timestamp);
    }
    /**
     * Format a time value according to the project's time format.
     *
     * @param mixed $value The time value to format.
     * @param int $project_id The project ID.
     * @return string The formatted time.
     * @since 1.0.0
     */
    public static function format_time($value, int $project_id = 0): string {
        $timestamp = self::timestamp($value);
        if (!$timestamp) {
            return "";
        }
        return date_i18n(self::time_format($project_id), $timestamp);
    }

    /**
     * Format a date and time value according to the project's date and time format.
     *
     * @param mixed $value The date and time value to format.
     * @param int $project_id The project ID.
     * @return string The formatted date and time.
     * @since 1.0.0
     */
    public static function format_datetime($value, int $project_id = 0): string {
        $timestamp = self::timestamp($value);
        if (!$timestamp) {
            return "";
        }
        return date_i18n(self::date_format($project_id) . " " . self::time_format($project_id), $timestamp);
    }
    /**
     * Get the project's date format.
     *
     * @param int $project_id The project ID.
     * @return string The date format.
     * @since 1.0.0
     */
    public static function date_format(int $project_id = 0): string {
        $settings = self::project_settings($project_id);
        $defaults = Settings::get_group("projects", []);
        $format = (string) ($settings["project_date_format"] ?? ($defaults["project_date_format"] ?? "inherit"));
        if ("custom" === $format) {
            $custom =
                (string) ($settings["project_date_format_custom"] ?? ($defaults["project_date_format_custom"] ?? ""));
            return "" !== trim($custom) ? $custom : (string) get_option("date_format");
        }
        return "inherit" === $format ? (string) get_option("date_format") : $format;
    }

    /**
     * Get the project's time format.
     *
     * @param int $project_id The project ID.
     * @return string The time format.
     * @since 1.0.0
     */
    public static function time_format(int $project_id = 0): string {
        $settings = self::project_settings($project_id);
        $defaults = Settings::get_group("projects", []);
        $format = (string) ($settings["project_time_format"] ?? ($defaults["project_time_format"] ?? "inherit"));
        if ("custom" === $format) {
            $custom =
                (string) ($settings["project_time_format_custom"] ?? ($defaults["project_time_format_custom"] ?? ""));
            return "" !== trim($custom) ? $custom : (string) get_option("time_format");
        }
        return "inherit" === $format ? (string) get_option("time_format") : $format;
    }
    /**
     * Get the project's settings.
     *
     * @param int $project_id The project ID.
     * @return array The project settings.
     * @since 1.0.0
     */
    private static function project_settings(int $project_id): array {
        $defaults = Settings::get_group("projects", []);
        $allow_overrides = in_array($defaults["project_allow_calendar_overrides"] ?? false, [true, 1, "1"], true);
        if ($project_id < 1 || !$allow_overrides) {
            return [];
        }
        $settings = [];
        foreach (new ProjectSettingsRepository()->for_project($project_id) as $record) {
            $settings[sanitize_key((string) ($record["setting_key"] ?? ""))] =
                (string) ($record["setting_value"] ?? "");
        }
        return $settings;
    }
    /**
     * Convert a value to a timestamp.
     *
     * @param mixed $value The value to convert.
     * @return int The timestamp.
     * @since 1.0.0
     */
    private static function timestamp($value): int {
        if ($value instanceof \DateTimeInterface) {
            return $value->getTimestamp();
        }
        $value = trim((string) $value);
        if ("" === $value) {
            return 0;
        }
        $timestamp = strtotime(str_replace(" ", "T", substr($value, 0, 16)));
        return false === $timestamp ? 0 : $timestamp;
    }
}
