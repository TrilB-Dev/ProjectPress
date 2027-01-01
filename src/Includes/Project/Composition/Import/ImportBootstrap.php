<?php
/** Registers the SBOM import read-only AJAX controllers using the existing repositories. */
namespace ProjectPress\Includes\Project\Composition\Import;

use ProjectPress\Includes\Project\Composition\ComponentLibraryRepository;
use ProjectPress\Includes\Project\Composition\ComponentVersionRepository;

if (!defined('ABSPATH')) { exit; }

final class ImportBootstrap {
    private static bool $registered = false;

    /** Invoke once from ProjectManager's existing constructor/bootstrap. */
    public static function register(): void {
        if (self::$registered) { return; }
        self::$registered = true;

        $jobs = new ImportJobStore();
        $components = new ComponentLibraryRepository();
        $versions = new ComponentVersionRepository();

        (new ImportAjaxController($jobs, new ManifestAnalyser()))->register();
        (new RegistryAjaxController(new NpmRegistryAdapter(), new PackagistRegistryAdapter()))->register();
        (new ImportMatchAjaxController($jobs, new ImportMatchPlanner($components, $versions)))->register();
    }
}
