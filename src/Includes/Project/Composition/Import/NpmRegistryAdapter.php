<?php
/** Read-only public npm registry adapter. No credentials required for public packages. */
namespace ProjectPress\Includes\Project\Composition\Import;

use WP_Error;

if (!defined('ABSPATH')) { exit; }

final class NpmRegistryAdapter implements RegistryAdapterInterface {
    private function request(string $url): array|WP_Error {
        $response = wp_safe_remote_get($url, ['timeout' => 12, 'redirection' => 2, 'headers' => ['Accept' => 'application/json']]);
        if (is_wp_error($response)) { return $response; }
        if (wp_remote_retrieve_response_code($response) !== 200) {
            return new WP_Error('projectpress_npm_http', 'npm registry request failed.');
        }
        $body = wp_remote_retrieve_body($response);
        if (strlen($body) > 5 * 1024 * 1024) { return new WP_Error('projectpress_npm_size', 'Registry response is too large.'); }
        $data = json_decode($body, true);
        return is_array($data) ? $data : new WP_Error('projectpress_npm_json', 'Invalid registry JSON.');
    }

    public function search(string $query, int $page = 1): array|WP_Error {
        $query = trim($query);
        if ($query === '') { return new WP_Error('projectpress_npm_query', 'Search term required.'); }
        $page = max(1, min(100, $page));
        $data = $this->request('https://<scrubbed-url-domain>/-/v1/search?text=' . rawurlencode($query) . '&size=20&from=' . (($page - 1) * 20));
        if (is_wp_error($data)) { return $data; }
        $items = [];
        foreach (($data['objects'] ?? []) as $entry) {
            $package = $entry['package'] ?? [];
            $items[] = ['name' => (string) ($package['name'] ?? ''), 'description' => (string) ($package['description'] ?? ''), 'latest_version' => (string) ($package['version'] ?? ''), 'vendor' => 'npm'];
        }
        return ['items' => $items, 'page' => $page, 'total' => (int) ($data['total'] ?? count($items))];
    }

    public function fetch(string $package, ?string $version = null): array|WP_Error {
        $package = trim($package);
        if (!preg_match('~^(?:@[a-zA-Z0-9._-]+/)?[a-zA-Z0-9._-]+$~', $package)) { return new WP_Error('projectpress_npm_name', 'Invalid npm package name.'); }
        $data = $this->request('https://<scrubbed-url-domain>' . rawurlencode($package));
        if (is_wp_error($data)) { return $data; }
        $resolved = $version ?: (string) ($data['dist-tags']['latest'] ?? '');
        $release = $data['versions'][$resolved] ?? null;
        if (!is_array($release)) { return new WP_Error('projectpress_npm_version', 'Requested version was not found.'); }
        return [
            'vendor' => 'npm', 'package_manager' => 'npm', 'package_name' => (string) ($data['name'] ?? $package),
            'name' => (string) ($data['name'] ?? $package), 'description' => (string) ($data['description'] ?? ''),
            'version' => $resolved, 'licence_expression' => is_string($release['license'] ?? null) ? $release['license'] : '',
            'homepage_url' => (string) ($release['homepage'] ?? ''), 'dependencies' => (array) ($release['dependencies'] ?? []),
            'dev_dependencies' => (array) ($release['devDependencies'] ?? []), 'optional_dependencies' => (array) ($release['optionalDependencies'] ?? []),
            'download_url' => (string) ($release['dist']['tarball'] ?? ''), 'checksum' => (string) ($release['dist']['shasum'] ?? ''),
            'release_date' => (string) ($data['time'][$resolved] ?? ''), 'source_method' => 'public_api',
        ];
    }
}
