# ProjectPress GitHub Plugin

The ProjectPress GitHub plugin connects ProjectPress projects to GitHub
repositories and exposes repository, issue, pull-request, milestone, release,
and GitHub Actions information.

## Authentication

ProjectPress requires a GitHub personal access token. Fine-grained personal
access tokens are recommended because they can be restricted to specific
accounts and repositories.

The token is:

- stored in encrypted ProjectPress settings;
- decrypted only when the plugin makes an authenticated GitHub API request;
- not returned or displayed after it is saved;
- preserved if the token field is submitted empty.

Treat the token like a password. Do not place it in screenshots, source code,
configuration files, logs, or support tickets.

## Create a fine-grained personal access token

1. Verify the GitHub account email address associated with the token.
2. Sign in to GitHub.
3. Open the profile menu in the upper-right corner.
4. Select **Settings**.
5. Open **Developer settings**.
6. Open **Personal access tokens**.
7. Select **Fine-grained tokens**.
8. Select **Generate new token**.
9. Enter a descriptive name, for example `ProjectPress Production`.
10. Set an expiration. A short expiration is safer, but the token must be
   renewed before it expires or GitHub integration will stop working.
11. Choose the Resource owner:
    - select the user account for personal repositories; or
    - select the organisation for organisation repositories.
12. Choose the repository access:
    - select only the repositories ProjectPress needs; or
    - select All repositories only when organisation-wide access is intentional.
13. Add repository permissions based on the enabled integration features.
14. Generate the token and copy it before leaving GitHub. GitHub does not show
    fine-grained tokens again after creation.

Official GitHub instructions:

- [Managing your personal access tokens](https://docs.github.com/en/authentication/keeping-your-account-and-data-secure/managing-your-personal-access-tokens)
- [About creating a fine-grained personal access token](https://docs.github.com/en/authentication/keeping-your-account-and-data-secure/managing-your-personal-access-tokens#creating-a-fine-grained-personal-access-token)

## Recommended repository permissions

Repository permissions are least-privilege read permissions unless the feature
needs more.

| Feature | Repository permission | Level |
| --- | --- | --- |
| Repository connection and listing | Metadata | Read |
| Repository files and releases | Contents | Read |
| Issues | Issues | Read |
| Pull requests | Pull requests | Read |
| Milestones | Issues | Read |
| GitHub Actions | Actions | Read |
| Releases | Contents | Read |

Metadata is included as the base repository permission. Add permissions only
for features enabled in ProjectPress.

### Fine-grained token permissions

Configure the following repository permissions:

| Fine-grained permission | Access level | ProjectPress usage |
| --- | --- | --- |
| Metadata | Read | Required. Allows repository discovery, repository details and base API metadata access. |
| Contents | Read | Required for repository content and release information. |
| Issues | Read | Required for issues and milestones. |
| Pull requests | Read | Required for pull-request listings and status. |
| Actions | Read | Required only when GitHub Actions workflow-run status is enabled. |

The GitHub plugin is currently read-only. No write permission is required for
the implemented repository, issue, pull-request, milestone, release or Actions
features.

Recommended minimum:

- Metadata: Read
- Contents: Read
- Issues: Read
- Pull requests: Read
- Actions: Read

Minimum permission set for repository-only use:

- Metadata: Read
- Contents: Read

Do not grant Contents: Write or Actions: Write unless a future ProjectPress
feature explicitly adds write operations.

For exact GitHub API endpoint requirements, use:

- [Permissions required for fine-grained personal access tokens](https://docs.github.com/en/enterprise-server@3.23/rest/authentication/permissions-required-for-fine-grained-personal-access-tokens)
- [REST API endpoints available for fine-grained PATs](https://docs.github.com/en/rest/authentication/endpoints-available-for-fine-grained-personal-access-tokens)

## Configure the plugin

Open **ProjectPress > Settings > Plugins > GitHub**.

Configure the following fields:

- **GitHub Token**: paste the fine-grained token. Leave it blank while editing
  other settings if the current token should remain unchanged.
- **Enable GitHub Integration**: enables the GitHub plugin menu and features.
- **Default Owner or Organisation**: optionally preselects the owner used for
  repository queries.
- **Sync Mode**:
  - Manual: synchronise or refresh GitHub data explicitly.
  - Scheduled: poll GitHub using the configured interval.
  - Webhook-assisted: accept GitHub webhook events as well as normal checks.
- **Sync Interval**: hourly, twice daily, or daily.
- **Repositories**: enables repository connection and status features.
- **Issues**: enables GitHub issue information and mappings.
- **Pull Requests**: enables pull-request information.
- **Milestones**: enables milestone mappings.
- **GitHub Actions**: enables workflow-run status.
- **Releases**: enables repository release information.
- **Webhooks**: enables the ProjectPress webhook receiver.
- **Webhook Secret**: stores the secret used to validate GitHub signatures.

Save the settings, then use the GitHub connection test. The test verifies the
token by requesting the authenticated GitHub account.

## Connect a project to a repository

1. Open the ProjectPress project.
2. Open the GitHub integration area.
3. Enter the repository owner or organisation.
4. Enter the repository name.
5. Save the connection.

ProjectPress stores the project, owner, repository, default branch and sync
status in the `github_connections` plugin table.

The owner and repository pair must be unique for a project.

## Webhooks

When webhooks are enabled, configure a repository webhook with the ProjectPress
payload URL.

The webhook endpoint is:

```text
https://example.com/wp-json/projectpress/v1/github/webhook
```

Replace `example.com` with the WordPress site domain.

On the GitHub repository:

1. Open **Settings**.
2. Open **Webhooks**.
3. Select **Add webhook**.
4. Set **Payload URL** to the ProjectPress webhook endpoint.
5. Set **Content type** to `application/json`.
6. Enter the same secret configured in ProjectPress under **Webhook Secret**.
7. Select the webhook events ProjectPress should receive.
8. Enable the webhook.

The ProjectPress webhook verifies the `X-Hub-Signature-256` header using HMAC
SHA-256. Invalid signatures are rejected, and repeated deliveries with the same
GitHub delivery ID are ignored.

Official GitHub instructions:

- [Creating webhooks](https://docs.github.com/en/webhooks/using-webhooks/creating-webhooks)
- [Validating webhook deliveries](https://docs.github.com/en/webhooks/using-webhooks/validating-webhook-deliveries)

## Synchronisation

GitHub data is read through the GitHub REST API.

Current read features include:

- repositories for the configured owner or authenticated user;
- issues;
- pull requests;
- milestones;
- releases;
- workflow runs.

Scheduled synchronisation requires WordPress cron to run normally. Webhook
delivery also requires the WordPress REST API to be publicly reachable and the
webhook secret to be configured.

## Troubleshooting

### A GitHub access token is not configured

Save a fine-grained personal access token in **ProjectPress > Settings >
Plugins > GitHub**.

### GitHub rejected the connection

Check:

- the token has not expired or been revoked;
- the token resource owner is correct;
- the required repository is selected;
- the token has repository permissions for enabled features;
- organisation approval is complete where required;
- WordPress can make outbound HTTPS requests.

### Repositories cannot be listed

Verify **Repositories** is enabled and that the token can access at least one
selected repository. Also verify **Default Owner or Organisation** if it is
used to restrict repository listing.

### Webhooks are disabled or signatures are rejected

Verify:

- **Webhooks** is enabled in ProjectPress;
- the webhook secret is set in ProjectPress;
- the repository webhook uses the identical secret;
- **Content type** is `application/json`;
- the payload URL is reachable from GitHub;
- WordPress REST permalinks and routing are enabled.

## Security recommendations

- Use fine-grained tokens instead of classic tokens whenever possible.
- Give the token access only to required repositories.
- Use read-only repository permissions unless write permissions are added for
  a future feature that explicitly requires them.
- Set a token expiration.
- Use a long, high-entropy webhook secret.
- Rotate the token and webhook secret if either may have been exposed.
- Do not share the token with users who do not need GitHub integration access.