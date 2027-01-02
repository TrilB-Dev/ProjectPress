<?php
/** Registers SBOM import, export and entitlement AJAX controllers. */
namespace ProjectPress\Includes\Project\Composition\Import;
use ProjectPress\Includes\Project\Composition\ComponentLibraryRepository;
use ProjectPress\Includes\Project\Composition\ComponentVersionRepository;
use ProjectPress\Includes\Project\Composition\ComponentService;
use ProjectPress\Includes\Project\Composition\ProjectComponentRepository;
use ProjectPress\Includes\Project\Composition\ComponentDependencyRepository;
use ProjectPress\Includes\Project\Core\ProjectRepository;
use ProjectPress\Includes\Project\Core\ProjectPermissions;
if (!defined('ABSPATH')) { exit; }
final class ImportBootstrap {
    private static bool $registered = false;
    public static function register(): void {
        if (self::$registered) { return; }
        self::$registered = true;
        CanonicalIdentityAjaxController::register();
        (new EntitlementAjaxController())->register();
        (new SubscriptionRenewalAjaxController())->register();
        (new ProjectSPDXExportAjaxController())->register();
        $jobs = new ImportJobStore();
        $components = new ComponentLibraryRepository();
        $versions = new ComponentVersionRepository();
        $npm = new NpmRegistryAdapter();
        $packagist = new PackagistRegistryAdapter();
        (new ImportAjaxController($jobs, new ManifestAnalyser()))->register();
        (new PersistentManifestAjaxController())->register();
        (new PersistentManifestMatchAjaxController())->register();
        (new ManifestItemRetryAjaxController())->register();
        (new VendorAjaxController())->register();
        (new RegistryAjaxController($npm, $packagist))->register();
        (new ImportMatchAjaxController($jobs, new ImportMatchPlanner($components, $versions)))->register();
        $service = new ComponentService($components, $versions, new ProjectComponentRepository(), new ComponentDependencyRepository(), new ProjectRepository(), new ProjectPermissions());
        $importer = new ComponentImportService($components, $versions, $service);
        (new ImportCommitAjaxController($jobs, $importer, $npm, $packagist))->register();
        (new PersistentBatchAjaxController(new PersistentManifestProcessor(new PersistentManifestQueue(), $importer, $npm, $packagist)))->register();
    }
}
