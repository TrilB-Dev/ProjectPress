<?php
/**
 * Settings for the Font Awesome ProjectPress plugin.
 *
 * @package    ProjectPress
 * @subpackage ProjectPress/includes
 */
namespace ProjectPress\Includes\Plugins\GitHub\Includes\Settings;
use ProjectPress\Includes\Settings\Settings as BaseSettings;
use ProjectPress\Includes\Functions\Helpers\SanitizationHelper;
use ProjectPress\Includes\Functions\Helpers\EncryptionHelper;
use ProjectPress\Includes\Functions\Helpers\LoggerHelper;

final class Settings {
    /**
     * Registers the GitHub settings group.
     *
     * @since 1.0.0
     */
    public function register(): void {
        BaseSettings::register_group("github", [
            "github_access_token" => "",
            "github_integration_enabled" => false,
            "github_default_owner" => "",
            "github_sync_mode" => "manual",
            "github_sync_interval" => "hourly",
            "github_enable_repositories" => true,
            "github_enable_issues" => true,
            "github_enable_pull_requests" => true,
            "github_enable_milestones" => true,
            "github_enable_actions" => false,
            "github_enable_releases" => false,
            "github_enable_webhooks" => false,
            "github_webhook_secret" => "",
        ]);
    }

    /**
     * Retrieves the GitHub access token.
     *
     * @return string The GitHub access token.
     */
    public static function get_token(): string {
        $group = BaseSettings::get_group("github", []) ?? [];
        $stored = (string) ($group["github_access_token"] ?? "");
        if ("" === $stored) {
            return "";
        }
        if (str_starts_with($stored, "ghp_") || str_starts_with($stored, "github_pat_")) {
            LoggerHelper::write_log("GitHub access token is stored in legacy plaintext format.");
            return $stored;
        }
        $decrypted = EncryptionHelper::decrypt($stored);
        if (null === $decrypted) {
            LoggerHelper::write_log("GitHub access token could not be decrypted.");
            return "";
        }
        LoggerHelper::write_log("GitHub access token decrypted successfully.", [
            "token_length" => strlen($decrypted),
        ]);
        return $decrypted;
    }

    /**
     * Retrieves the GitHub webhook secret.
     *
     * @return string The GitHub webhook secret.
     */
    public static function get_webhook_secret(): string {
        $group = BaseSettings::get_group("github", []) ?? [];
        $stored = (string) ($group["github_webhook_secret"] ?? "");
        if ("" === $stored) {
            return "";
        }
        $decrypted = EncryptionHelper::decrypt($stored);
        return null === $decrypted ? "" : $decrypted;
    }
    /**
     * Retrieves the settings page configuration for the GitHub plugin.
     *
     * @return array The settings page configuration.
     * @since 1.0.0
     */
    public function get_settings_page(): array {
        return [
            "slug" => "github",
            "label" => __("GitHub", "projectpress"),
            "title" => __("GitHub Integration", "projectpress"),
            "layout" => "table",
            "fields" => [
                [
                    "key" => "github_access_token",
                    "label" => __("GitHub Token", "projectpress"),
                    "description" => __(
                        "Enter a fine-grained GitHub access token. Leave blank to keep the current token.",
                        "projectpress",
                    ),
                    "tooltip" => __(
                        "The token is encrypted before it is stored and is never shown again.",
                        "projectpress",
                    ),
                    "tooltip_type" => "info",
                    "type" => "password",
                    "class" => "w-100",
                    "default" => "",
                ],
                [
                    "key" => "github_integration_enabled",
                    "label" => __("Enable GitHub Integration", "projectpress"),
                    "description" => __("Enable GitHub integration features for ProjectPress.", "projectpress"),
                    "type" => "switch",
                    "default" => false,
                ],
                [
                    "key" => "github_default_owner",
                    "label" => __("Default Owner or Organisation", "projectpress"),
                    "description" => __("Used as the default repository owner in GitHub screens.", "projectpress"),
                    "type" => "text",
                    "default" => "",
                ],
                [
                    "key" => "github_sync_mode",
                    "label" => __("Sync Mode", "projectpress"),
                    "description" => __("Choose how ProjectPress synchronises GitHub data.", "projectpress"),
                    "type" => "select",
                    "options" => [
                        ["value" => "manual", "label" => __("Manual", "projectpress")],
                        ["value" => "scheduled", "label" => __("Scheduled", "projectpress")],
                        ["value" => "webhook", "label" => __("Webhook-assisted", "projectpress")],
                    ],
                    "default" => "manual",
                ],
                [
                    "key" => "github_sync_interval",
                    "label" => __("Sync Interval", "projectpress"),
                    "description" => __("Polling interval for scheduled synchronisation.", "projectpress"),
                    "type" => "select",
                    "options" => [
                        ["value" => "hourly", "label" => __("Hourly", "projectpress")],
                        ["value" => "twicedaily", "label" => __("Twice Daily", "projectpress")],
                        ["value" => "daily", "label" => __("Daily", "projectpress")],
                    ],
                    "default" => "hourly",
                ],
                [
                    "key" => "github_enable_repositories",
                    "label" => __("Repositories", "projectpress"),
                    "description" => __("Show repository connections and status.", "projectpress"),
                    "type" => "switch",
                    "default" => true,
                ],
                [
                    "key" => "github_enable_issues",
                    "label" => __("Issues", "projectpress"),
                    "description" => __("Enable GitHub issue mapping and imports.", "projectpress"),
                    "type" => "switch",
                    "default" => true,
                ],
                [
                    "key" => "github_enable_pull_requests",
                    "label" => __("Pull Requests", "projectpress"),
                    "description" => __("Enable pull-request delivery information.", "projectpress"),
                    "type" => "switch",
                    "default" => true,
                ],
                [
                    "key" => "github_enable_milestones",
                    "label" => __("Milestones", "projectpress"),
                    "description" => __("Enable GitHub milestone mappings.", "projectpress"),
                    "type" => "switch",
                    "default" => true,
                ],
                [
                    "key" => "github_enable_actions",
                    "label" => __("GitHub Actions", "projectpress"),
                    "description" => __("Show workflow and deployment status.", "projectpress"),
                    "type" => "switch",
                    "default" => false,
                ],
                [
                    "key" => "github_enable_releases",
                    "label" => __("Releases", "projectpress"),
                    "description" => __("Enable repository release information.", "projectpress"),
                    "type" => "switch",
                    "default" => false,
                ],
                [
                    "key" => "github_enable_webhooks",
                    "label" => __("Webhooks", "projectpress"),
                    "description" => __("Accept signed GitHub webhook events.", "projectpress"),
                    "type" => "switch",
                    "default" => false,
                ],
                [
                    "key" => "github_webhook_secret",
                    "label" => __("Webhook Secret", "projectpress"),
                    "description" => __("Secret used to verify GitHub webhook signatures.", "projectpress"),
                    "type" => "password",
                    "default" => "",
                ],
            ],
        ];
    }
    /**
     * Sanitizes the input for the GitHub settings.
     *
     * @param array $input The input array to sanitize.
     * @return array The sanitized input array.
     * @since 1.0.0
     */
    public function sanitize($input): array {
        $input = is_array($input) ? $input : [];
        $existing = BaseSettings::get_group("github", []) ?? [];
        $token = isset($input["github_access_token"]) ? trim(wp_unslash((string) $input["github_access_token"])) : "";
        if ("" !== $token) {
            if (!EncryptionHelper::ensure_configured()) {
                $input["github_access_token"] = (string) ($existing["github_access_token"] ?? "");
            } else {
                $encrypted = EncryptionHelper::encrypt($token);
                $input["github_access_token"] = null === $encrypted ? "" : $encrypted;
                if (null === $encrypted) {
                    LoggerHelper::write_log("GitHub access token encryption failed.");
                } else {
                    LoggerHelper::write_log("GitHub access token encrypted successfully.", [
                        "token_length" => strlen($token),
                    ]);
                }
            }
        } else {
            $input["github_access_token"] = (string) ($existing["github_access_token"] ?? "");
        }
        $boolean_keys = [
            "github_integration_enabled",
            "github_enable_repositories",
            "github_enable_issues",
            "github_enable_pull_requests",
            "github_enable_milestones",
            "github_enable_actions",
            "github_enable_releases",
            "github_enable_webhooks",
        ];
        foreach ($boolean_keys as $key) {
            $input[$key] = !empty($input[$key]) && in_array($input[$key], [true, 1, "1", "true", "on"], true);
        }
        $input["github_default_owner"] = SanitizationHelper::text((string) ($input["github_default_owner"] ?? ""));
        $sync_mode = SanitizationHelper::key((string) ($input["github_sync_mode"] ?? "manual"), "manual");
        $input["github_sync_mode"] = in_array($sync_mode, ["manual", "scheduled", "webhook"], true)
            ? $sync_mode
            : "manual";
        $sync_interval = SanitizationHelper::key((string) ($input["github_sync_interval"] ?? "hourly"), "hourly");
        $input["github_sync_interval"] = in_array($sync_interval, ["hourly", "twicedaily", "daily"], true)
            ? $sync_interval
            : "hourly";
        $webhook_secret = trim(wp_unslash((string) ($input["github_webhook_secret"] ?? "")));
        if ("" === $webhook_secret) {
            $input["github_webhook_secret"] = (string) ($existing["github_webhook_secret"] ?? "");
        } elseif (EncryptionHelper::ensure_configured()) {
            $encrypted = EncryptionHelper::encrypt($webhook_secret);
            $input["github_webhook_secret"] = null === $encrypted ? "" : $encrypted;
        } else {
            $input["github_webhook_secret"] = (string) ($existing["github_webhook_secret"] ?? "");
        }
        $clean = array_merge($existing, $input);
        BaseSettings::set_group("github", $clean);
        return $clean;
    }
}
