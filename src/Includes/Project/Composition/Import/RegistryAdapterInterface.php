<?php
/** Public, read-only registry metadata adapter contract. */
namespace ProjectPress\Includes\Project\Composition\Import;

use WP_Error;

if (!defined('ABSPATH')) { exit; }

interface RegistryAdapterInterface {
    /** @return array|WP_Error Normalised search results with items and page. */
    public function search(string $query, int $page = 1): array|WP_Error;

    /** @return array|WP_Error Normalised package and version metadata. */
    public function fetch(string $package, ?string $version = null): array|WP_Error;
}
