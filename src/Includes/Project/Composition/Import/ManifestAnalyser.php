<?php
/** Read-only dependency manifest analyser. Does not resolve ranges or install packages. */
namespace ProjectPress\Includes\Project\Composition\Import;

use WP_Error;

if (!defined('ABSPATH')) { exit; }

final class ManifestAnalyser {
    /** @return array|WP_Error List of dependency records; exact_version is null without lock resolution. */
    public function analyse(string $filename, string $contents): array|WP_Error {
        $supported = ['package.json', 'package-lock.json', 'composer.json', 'composer.lock'];
        $filename = basename($filename);
        if (!in_array($filename, $supported, true)) {
            return new WP_Error('projectpress_import_manifest_type', 'Unsupported dependency manifest.');
        }
        if (strlen($contents) > 2 * 1024 * 1024) {
            return new WP_Error('projectpress_import_manifest_size', 'Manifest exceeds 2 MB.');
        }
        $data = json_decode($contents, true, 64);
        if (!is_array($data) || json_last_error() !== JSON_ERROR_NONE) {
            return new WP_Error('projectpress_import_manifest_json', 'Invalid manifest JSON.');
        }
        $items = [];
        if ($filename === 'package.json' || $filename === 'composer.json') {
            $ecosystem = $filename === 'package.json' ? 'npm' : 'composer';
            $groups = $ecosystem === 'npm'
                ? ['dependencies' => 'runtime', 'devDependencies' => 'development', 'optionalDependencies' => 'optional', 'peerDependencies' => 'peer']
                : ['require' => 'runtime', 'require-dev' => 'development'];
            foreach ($groups as $key => $scope) {
                foreach ((array) ($data[$key] ?? []) as $name => $constraint) {
                    if (!is_string($name) || !is_string($constraint) || ($ecosystem === 'composer' && ($name === 'php' || str_starts_with($name, 'ext-') || str_starts_with($name, 'lib-')))) { continue; }
                    $this->add($items, $ecosystem, $name, $scope, $constraint, null);
                }
            }
        } elseif ($filename === 'composer.lock') {
            foreach (['packages' => 'runtime', 'packages-dev' => 'development'] as $key => $scope) {
                foreach ((array) ($data[$key] ?? []) as $package) {
                    if (!is_array($package)) { continue; }
                    $name = (string) ($package['name'] ?? '');
                    $version = (string) ($package['version'] ?? '');
                    if ($name !== '' && $version !== '') { $this->add($items, 'composer', $name, $scope, null, $version); }
                }
            }
        } else {
            // npm lock v2/v3: packages entries are paths such as node_modules/@scope/name.
            if (is_array($data['packages'] ?? null)) {
                foreach ($data['packages'] as $path => $package) {
                    if (!is_array($package) || !is_string($path) || !str_contains($path, 'node_modules/')) { continue; }
                    $name = substr($path, strrpos($path, 'node_modules/') + strlen('node_modules/'));
                    $version = (string) ($package['version'] ?? '');
                    if ($name === '' || $version === '') { continue; }
                    $scope = !empty($package['dev']) ? 'development' : (!empty($package['optional']) ? 'optional' : 'runtime');
                    $this->add($items, 'npm', $name, $scope, null, $version);
                }
            } elseif (is_array($data['dependencies'] ?? null)) {
                // npm lock v1: nested tree must be traversed to retain transitive dependencies.
                $walk = function (array $tree, int $depth = 0) use (&$walk, &$items): void {
                    if ($depth > 32) { return; }
                    foreach ($tree as $name => $package) {
                        if (!is_array($package)) { continue; }
                        $version = (string) ($package['version'] ?? '');
                        if ($version !== '') { $this->add($items, 'npm', (string) $name, !empty($package['dev']) ? 'development' : 'runtime', null, $version); }
                        if (is_array($package['dependencies'] ?? null)) { $walk($package['dependencies'], $depth + 1); }
                    }
                };
                $walk($data['dependencies']);
            }
        }
        return ['source' => $filename, 'items' => array_values($items), 'count' => count($items)];
    }

    private function add(array &$items, string $ecosystem, string $name, string $scope, ?string $constraint, ?string $version): void {
        $name = trim($name);
        if ($name === '' || strlen($name) > 255 || count($items) >= 10000) { return; }
        $key = $ecosystem . ':' . $name . ':' . ($version ?? '') . ':' . $scope;
        $items[$key] = [
            'ecosystem' => $ecosystem, 'package_name' => $name, 'scope' => $scope,
            'requested_constraint' => $constraint, 'exact_version' => $version,
            'resolution_required' => $version === null,
        ];
    }
}
