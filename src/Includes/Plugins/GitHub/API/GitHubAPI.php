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
            $this->client = new Client();
            $this->client->authenticate($token, null, Client::AUTH_ACCESS_TOKEN);
        }
        return $this->client;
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
            return new WP_Error(
                "github_connection_failed",
                __("GitHub rejected the connection attempt.", "projectpress"),
                [
                    "reason" => $exception->getMessage(),
                    "token_configured" => "" !== Settings::get_token(),
                ],
            );
        }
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
            $owner = Settings::get_group("github", [])["github_default_owner"] ?? "";
            $repositories =
                "" !== (string) $owner
                    ? $client->api("repo")->org((string) $owner, ["per_page" => 100])
                    : $client->currentUser()->repositories("owner", "full_name", "asc", "all", "owner");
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
            return new WP_Error(
                "github_repositories_failed",
                __("GitHub repositories could not be retrieved.", "projectpress"),
                ["reason" => $exception->getMessage()],
            );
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
            return new WP_Error("github_issues_failed", __("GitHub issues could not be retrieved.", "projectpress"), [
                "reason" => $exception->getMessage(),
            ]);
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
            return new WP_Error(
                "github_pull_requests_failed",
                __("GitHub pull requests could not be retrieved.", "projectpress"),
                ["reason" => $exception->getMessage()],
            );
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
            return new WP_Error(
                "github_milestones_failed",
                __("GitHub milestones could not be retrieved.", "projectpress"),
                ["reason" => $exception->getMessage()],
            );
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
            return new WP_Error(
                "github_releases_failed",
                __("GitHub releases could not be retrieved.", "projectpress"),
                ["reason" => $exception->getMessage()],
            );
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
            return new WP_Error(
                "github_actions_failed",
                __("GitHub Actions runs could not be retrieved.", "projectpress"),
                ["reason" => $exception->getMessage()],
            );
        }
    }
}
