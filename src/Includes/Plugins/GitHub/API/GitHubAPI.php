<?php
/**
 * GitHub API integration for ProjectPress.
 *
 * @package ProjectPress
 * @subpackage ProjectPress/includes
 * @since 1.0.0
 */
namespace ProjectPress\Includes\Plugins\GitHub\API;

use ProjectPress\Includes\Plugins\GitHub\Includes\Settings\Settings;
use ProjectPress\Includes\Functions\Helpers\LoggerHelper;
use ProjectPress\Includes\Settings\Settings as CoreSettings;
use Github\Client;
use WP_Error;

final class GitHubAPI {
    /**
     * The GitHub client instance.
     *
     * @since 1.0.0
     */
    private ?Client $client = null;
    /**
     * GitHub client setup error.
     *
     * @var string
     * @since 1.0.0
     */
    private string $client_setup_error = "";
    /**
     * Retrieves the GitHub client instance.
     *
     * @return Client|null The GitHub client instance or null if not configured.
     * @since 1.0.0
     */
    public function client(): ?Client {
        $token = Settings::get_token();
        if ("" === $token) {
            return null;
        }
        if (null === $this->client) {
            try {
                $this->client = new Client();
                $this->client->authenticate($token, null, Client::AUTH_ACCESS_TOKEN);
            } catch (\Throwable $exception) {
                $this->client_setup_error = $exception->getMessage();
                LoggerHelper::write_log(
                    "GitHub client authentication setup failed: " . $exception->getMessage(),
                );
                $this->client = null;
            }
        }
        return $this->client;
    }

    /**
     * Get a GitHub client setup error, if present.
     *
     * @return string
     * @since 1.0.0
     */
    public function setup_error(): string {
        return $this->client_setup_error;
    }
    /**
     * Tests the GitHub connection.
     *
     * @return array|WP_Error The user information array or a WP_Error on failure.
     * @since 1.0.0
     */
    public function test_connection(): array|WP_Error {
        $client = $this->client();
        if (null === $client) {
            if ("" !== $this->setup_error()) {
                return new WP_Error(
                    "github_connection_setup_failed",
                    __("The GitHub API client could not be initialized.", "projectpress"),
                    ["reason" => $this->setup_error()],
                );
            }
            return new WP_Error(
                "github_not_configured",
                __("A GitHub access token is not configured.", "projectpress"),
            );
        }
        try {
            $user = $client->currentUser()->show();
            return [
                "login" => (string) ($user["login"] ?? ""),
                "name" => (string) ($user["name"] ?? ""),
                "html_url" => (string) ($user["html_url"] ?? ""),
            ];
        } catch (\Throwable $exception) {
            return $this->connection_error("github_connection_failed", $exception);
        }
    }

    /**
     * Return diagnostics about token and client readiness without exposing the token.
     *
     * @return array<string,mixed>
     * @since 1.0.0
     */
    public function connection_diagnostics(): array {
        $group = CoreSettings::get_group("github", []) ?? [];
        $stored = (string) ($group["github_access_token"] ?? "");
        $decrypted = "" !== $stored ? Settings::get_token() : "";
        return [
            "stored" => "" !== $stored,
            "stored_length" => strlen($stored),
            "decrypted" => "" !== $decrypted,
            "decrypted_length" => strlen($decrypted),
            "runtime_key_configured" => \ProjectPress\Includes\Functions\Helpers\EncryptionHelper::has_runtime_key(),
        ];
    }

    /**
     * Retrieves the list of GitHub repositories for the configured owner or the authenticated user.
     *
     * @return array|WP_Error The list of repositories or a WP_Error on failure.
     * @since 1.0.0
     */
    public function repositories(): array|WP_Error {
        $client = $this->client();
        if (null === $client) {
            return new WP_Error(
                "github_not_configured",
                __("A GitHub access token is not configured.", "projectpress"),
            );
        }
        try {
            $owner = CoreSettings::get_group("github", [])["github_default_owner"] ?? "";
            $owner = trim((string) $owner);
            if ("" !== $owner) {
                try {
                    $repositories = $client->api("repo")->org($owner, ["per_page" => 100]);
                } catch (\Throwable $organisation_exception) {
                    $repositories = $client->currentUser()->repositories(
                        "owner",
                        "full_name",
                        "asc",
                        "all",
                        "owner",
                    );
                    $repositories = array_values(array_filter(
                        $repositories,
                        static fn(array $repository): bool =>
                            strcasecmp(
                                (string) (
                                    is_array($repository["owner"] ?? null)
                                        ? ($repository["owner"]["login"] ?? "")
                                        : ""
                                ),
                                $owner,
                            ) === 0,
                    ));
                }
            } else {
                $repositories = $client->currentUser()->repositories(
                    "owner",
                    "full_name",
                    "asc",
                    "all",
                    "owner",
                );
            }
            return array_map(
                static fn(array $repository): array => [
                    "id" => (int) ($repository["id"] ?? 0),
                    "name" => (string) ($repository["name"] ?? ""),
                    "full_name" => (string) ($repository["full_name"] ?? ""),
                    "html_url" => (string) ($repository["html_url"] ?? ""),
                    "private" => !empty($repository["private"]),
                    "default_branch" => (string) ($repository["default_branch"] ?? ""),
                ],
                $repositories,
            );
        } catch (\Throwable $exception) {
            return $this->connection_error("github_repositories_failed", $exception);
        }
    }

    /**
     * Retrieve and validate a repository for a GitHub connection.
     *
     * @param string $owner Repository owner.
     * @param string $repository Repository name.
     * @return array|WP_Error Repository data or a structured error.
     * @since 1.0.0
     */
    public function repository(string $owner, string $repository): array|WP_Error {
        $client = $this->client();
        if (null === $client) {
            if ("" !== $this->setup_error()) {
                return new WP_Error(
                    "github_connection_setup_failed",
                    __("The GitHub API client could not be initialized.", "projectpress"),
                    ["reason" => $this->setup_error()],
                );
            }
            return new WP_Error(
                "github_not_configured",
                __("A GitHub access token is not configured.", "projectpress"),
            );
        }

        $owner = trim(sanitize_text_field($owner), " /");
        $repository = trim(sanitize_text_field($repository), " /");
        if ("" === $owner || "" === $repository) {
            return new WP_Error(
                "github_connection_invalid",
                __("Both the repository owner and name are required.", "projectpress"),
            );
        }

        try {
            $repo = $client->api("repo")->show($owner, $repository);
            if (!is_array($repo) || "" === (string) ($repo["full_name"] ?? "")) {
                return new WP_Error(
                    "github_repository_invalid",
                    __("GitHub did not return a valid repository.", "projectpress"),
                );
            }
            return [
                "id" => (int) ($repo["id"] ?? 0),
                "name" => (string) ($repo["name"] ?? ""),
                "full_name" => (string) ($repo["full_name"] ?? ""),
                "html_url" => (string) ($repo["html_url"] ?? ""),
                "private" => !empty($repo["private"]),
                "default_branch" => (string) ($repo["default_branch"] ?? ""),
                "permissions" => is_array($repo["permissions"] ?? null) ? $repo["permissions"] : [],
            ];
        } catch (\Throwable $exception) {
            return $this->connection_error("github_repository_failed", $exception);
        }
    }

    /**
     * Retrieves the list of issues for a specific GitHub repository.
     *
     * @param string $owner The owner of the repository.
     * @param string $repository The repository name.
     * @return array|WP_Error The list of issues or a WP_Error on failure.
     * @since 1.0.0
     */
    public function issues(string $owner, string $repository): array|WP_Error {
        $client = $this->client();
        if (null === $client) {
            return new WP_Error(
                "github_not_configured",
                __("A GitHub access token is not configured.", "projectpress"),
            );
        }
        try {
            $items = $client->api("issue")->all($owner, $repository, ["state" => "all", "per_page" => 100]);
            return array_map(
                static fn(array $item): array => [
                    "id" => (int) ($item["id"] ?? 0),
                    "number" => (int) ($item["number"] ?? 0),
                    "title" => (string) ($item["title"] ?? ""),
                    "state" => (string) ($item["state"] ?? ""),
                    "html_url" => (string) ($item["html_url"] ?? ""),
                ],
                $items,
            );
        } catch (\Throwable $exception) {
            return $this->connection_error("github_issues_failed", $exception);
        }
    }

    /**
     * Retrieves the list of pull requests for a specific GitHub repository.
     *
     * @param string $owner The owner of the repository.
     * @param string $repository The repository name.
     * @return array|WP_Error The list of pull requests or a WP_Error on failure.
     * @since 1.0.0
     */
    public function pull_requests(string $owner, string $repository): array|WP_Error {
        $client = $this->client();
        if (null === $client) {
            return new WP_Error(
                "github_not_configured",
                __("A GitHub access token is not configured.", "projectpress"),
            );
        }
        try {
            $items = $client->api("pull_request")->all($owner, $repository, ["state" => "all", "per_page" => 100]);
            return array_map(
                static fn(array $item): array => [
                    "id" => (int) ($item["id"] ?? 0),
                    "number" => (int) ($item["number"] ?? 0),
                    "title" => (string) ($item["title"] ?? ""),
                    "state" => (string) ($item["state"] ?? ""),
                    "html_url" => (string) ($item["html_url"] ?? ""),
                ],
                $items,
            );
        } catch (\Throwable $exception) {
            return $this->connection_error("github_pull_requests_failed", $exception);
        }
    }

    /**
     * Retrieves the list of milestones for a specific GitHub repository.
     *
     * @param string $owner The owner of the repository.
     * @param string $repository The repository name.
     * @return array|WP_Error The list of milestones or a WP_Error on failure.
     * @since 1.0.0
     */
    public function milestones(string $owner, string $repository): array|WP_Error {
        $client = $this->client();
        if (null === $client) {
            return new WP_Error(
                "github_not_configured",
                __("A GitHub access token is not configured.", "projectpress"),
            );
        }
        try {
            $items = $client
                ->api("issue")
                ->milestones()
                ->all($owner, $repository, ["state" => "all", "per_page" => 100]);
            return array_map(
                static fn(array $item): array => [
                    "id" => (int) ($item["id"] ?? 0),
                    "number" => (int) ($item["number"] ?? 0),
                    "title" => (string) ($item["title"] ?? ""),
                    "state" => (string) ($item["state"] ?? ""),
                    "html_url" => (string) ($item["html_url"] ?? ""),
                ],
                $items,
            );
        } catch (\Throwable $exception) {
            return $this->connection_error("github_milestones_failed", $exception);
        }
    }

    /**
     * Retrieves the list of releases for a specific GitHub repository.
     *
     * @param string $owner The owner of the repository.
     * @param string $repository The repository name.
     * @return array|WP_Error The list of releases or a WP_Error on failure.
     * @since 1.0.0
     */
    public function releases(string $owner, string $repository): array|WP_Error {
        $client = $this->client();
        if (null === $client) {
            return new WP_Error(
                "github_not_configured",
                __("A GitHub access token is not configured.", "projectpress"),
            );
        }
        try {
            $items = $client
                ->api("repo")
                ->releases()
                ->all($owner, $repository, ["per_page" => 100]);
            return array_map(
                static fn(array $item): array => [
                    "id" => (int) ($item["id"] ?? 0),
                    "name" => (string) ($item["name"] ?? ($item["tag_name"] ?? "")),
                    "tag_name" => (string) ($item["tag_name"] ?? ""),
                    "draft" => !empty($item["draft"]),
                    "prerelease" => !empty($item["prerelease"]),
                    "html_url" => (string) ($item["html_url"] ?? ""),
                ],
                $items,
            );
        } catch (\Throwable $exception) {
            return $this->connection_error("github_releases_failed", $exception);
        }
    }
    /**
     * Retrieves the list of workflow runs for a specific GitHub repository.
     *
     * @param string $owner The owner of the repository.
     * @param string $repository The repository name.
     * @return array|WP_Error The list of workflow runs or a WP_Error on failure.
     * @since 1.0.0
     */
    public function workflow_runs(string $owner, string $repository): array|WP_Error {
        $client = $this->client();
        if (null === $client) {
            return new WP_Error(
                "github_not_configured",
                __("A GitHub access token is not configured.", "projectpress"),
            );
        }
        try {
            $items = $client
                ->api("repo")
                ->workflowRuns()
                ->all($owner, $repository, ["per_page" => 100]);
            $runs = is_array($items) ? $items["workflow_runs"] ?? $items : [];
            return array_map(
                static fn(array $item): array => [
                    "id" => (int) ($item["id"] ?? 0),
                    "name" => (string) ($item["name"] ?? ""),
                    "status" => (string) ($item["status"] ?? ""),
                    "conclusion" => (string) ($item["conclusion"] ?? ""),
                    "html_url" => (string) ($item["html_url"] ?? ""),
                ],
                $runs,
            );
        } catch (\Throwable $exception) {
            return $this->connection_error("github_actions_failed", $exception);
        }
    }

    /**
     * Convert KnpLabs/GitHub and HTTP exceptions into structured ProjectPress errors.
     *
     * @param string $fallback_code Fallback error code.
     * @param \Throwable $exception Caught exception.
     * @return WP_Error
     * @since 1.0.0
     */
    private function connection_error(string $fallback_code, \Throwable $exception): WP_Error {
        $status = (int) $exception->getCode();
        $reason = trim($exception->getMessage());
        $code = $fallback_code;
        $message = __("GitHub could not complete the connection request.", "projectpress");
        $http_status = 502;

        if (401 === $status) {
            $code = "github_authentication_failed";
            $message = __("GitHub authentication failed. The token is invalid, expired or revoked.", "projectpress");
            $http_status = 401;
        } elseif (403 === $status) {
            $code = "github_authorization_failed";
            $message = __("GitHub authorization failed. Check token permissions, repository access and organisation approval.", "projectpress");
            $http_status = 403;
        } elseif (404 === $status) {
            $code = "github_resource_not_found";
            $message = __("The GitHub repository or resource was not found, or the token cannot access it.", "projectpress");
            $http_status = 404;
        } elseif (422 === $status) {
            $code = "github_validation_failed";
            $message = __("GitHub rejected the connection request as invalid.", "projectpress");
            $http_status = 422;
        } elseif (429 === $status) {
            $code = "github_rate_limited";
            $message = __("GitHub API rate limits were exceeded. Wait before retrying.", "projectpress");
            $http_status = 429;
        } elseif ($status >= 500 && $status < 600) {
            $code = "github_service_unavailable";
            $message = __("GitHub is temporarily unavailable. Try again later.", "projectpress");
            $http_status = $status;
        } elseif ($status < 400) {
            $code = "github_request_failed";
            $message = __("The GitHub API request could not be completed.", "projectpress");
        }

        LoggerHelper::write_log("GitHub API error: " . $reason, [
            "code" => $code,
            "http_status" => $status,
        ]);

        return new WP_Error(
            $code,
            $message,
            [
                "reason" => $reason,
                "http_status" => $http_status,
            ],
        );
    }
}
