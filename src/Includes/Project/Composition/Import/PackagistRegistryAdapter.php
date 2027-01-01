<?php
/** Read-only public Packagist registry adapter. */
namespace ProjectPress\Includes\Project\Composition\Import;

use WP_Error;

if (!defined('ABSPATH')) { exit; }

final class PackagistRegistryAdapter implements RegistryAdapterInterface {
    private function request(string $url): array|WP_Error {
        $response = wp_safe_remote_get($url, ['timeout' => 12, 'redirection' => 2, 'headers' => ['Accept' => 'application/json', 'User-Agent' => 'ProjectPress SBOM (WordPress plugin)']]);
        if (is_wp_error($response)) { return $response; }
        if (wp_remote_retrieve_response_code($response) !== 200) { return new WP_Error('projectpress_packagist_http', 'Packagist request failed.'); }
        $body = wp_remote_retrieve_body($response);
        if (strlen($body) > 5 * 1024 * 1024) { return new WP_Error('projectpress_packagist_size', 'Registry response is too large.'); }
        $data = json_decode($body, true);
        return is_array($data) ? $data : new WP_Error('projectpress_packagist_json', 'Invalid registry JSON.');
    }

    public function search(string $query, int $page = 1): array|WP_Error {
        $query = trim($query);
        if ($query === '') { return new WP_Error('projectpress_packagist_query', 'Search term required.'); }
        $page = max(1, min(100, $page));
        $data = $this->request('https://<scrubbed-url-domain>/search.json?q=' . rawurlencode($query) . '&per_page=20&page=' . $page);
        if (is_wp_error($data)) { return $data; }
        $items = [];
        foreach (($data['results'] ?? []) as $item) {
            $items[] = ['name' => (string) ($item['name'] ?? ''), 'description' => (string) ($item['description'] ?? ''), 'vendor' => 'packagist'];
        }
        return ['items' => $items, 'page' => $page, 'total' => (int) ($data['total'] ?? count($items))];
    }

    public function fetch(string $package, ?string $version = null): array|WP_Error {
        $package = trim($package);
        if (!preg_match('~^[a-zA-Z0-9._-]+/[a-zA-Z0-9._-]+$~', $package)) { return new WP_Error('projectpress_packagist_name', 'Invalid Composer package name.'); }
        $data = $this->request('https://<scrubbed-url-domain>/packages/' . $package . '.json');
        if (is_wp_error($data)) { return $data; }
        $versions = $data['package']['versions'] ?? [];
        if (!$version) {
            foreach ($versions as $candidate => $details) {
                if (is_array($details) && !str_starts_with((string) $candidate, 'dev-')) { $version = (string) $candidate; break; }
            }
        }
        $release = $versions[$version ?? ''] ?? null;
        if (!is_array($release)) { return new WP_Error('projectpress_packagist_version', 'Requested version was not found.'); }
        return [
            'vendor' => 'packagist', 'package_manager' => 'composer', 'package_name' => $package,
            'name' => $package, 'description' => (string) ($release['description'] ?? ''), 'version' => (string) $version,
            'licence_expression' => implode(' OR ', array_filter((array) ($release['license'] ?? []), 'is_string')),
            'homepage_url' => (string) ($release['homepage'] ?? ''), 'dependencies' => (array) ($release['require'] ?? []),
            'dev_dependencies' => (array) ($release['require-dev'] ?? []), 'optional_dependencies' => [],
            'download_url' => (string) ($release['dist']['url'] ?? ''), 'checksum' => (string) ($release['dist']['shasum'] ?? ''),
            'release_date' => (string) ($release['time'] ?? ''), 'source_method' => 'public_api',
        ];
    }
}
