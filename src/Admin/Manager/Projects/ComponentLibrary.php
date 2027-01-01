<?php
/**
 * Global reusable component library workspace.
 *
 * @package ProjectPress
 * @subpackage Admin/Manager/Projects
 * @since 1.0.0
 */

namespace ProjectPress\Admin\Manager\Projects;

use ProjectPress\Includes\Functions\Helpers\DataTablesHelper;
use ProjectPress\Includes\Functions\Helpers\FormFieldHelper;
use ProjectPress\Includes\Functions\Helpers\WizardHelper;
use ProjectPress\Includes\Functions\Helpers\RequestHelper;
use ProjectPress\Includes\Project\Composition\ComponentLibraryRepository;
use ProjectPress\Includes\Project\Composition\ComponentVersionRepository;
use ProjectPress\Includes\Project\Composition\ComponentService;
use ProjectPress\Includes\Project\Composition\ProjectComponentRepository;
use ProjectPress\Includes\Project\Core\ProjectPermissions;
use ProjectPress\Includes\Project\Core\ProjectRepository;

if (!defined("ABSPATH")) {
	exit();
}

final class ComponentLibrary {
	private ComponentLibraryRepository $components;
	private ComponentVersionRepository $versions;
	private ProjectComponentRepository $assignments;
	private ComponentService $service;

	public function __construct() {
		$this->components = new ComponentLibraryRepository();
		$this->versions = new ComponentVersionRepository();
		$this->assignments = new ProjectComponentRepository();
		$this->service = new ComponentService(
			$this->components,
			$this->versions,
			$this->assignments,
			new \ProjectPress\Includes\Project\Composition\ComponentDependencyRepository(),
			new ProjectRepository(),
			new ProjectPermissions(),
		);
	}

	public function render(): void {
		$components = $this->components->all();
		$rows = [];
		foreach ($components as $component) {
			$versions = $this->versions->all_for_component($component->get_id());
			$latest = $versions[0] ?? null;
			$rows[] = [
				"name" => esc_html($component->get_name()),
				"type" => esc_html($component->get_type() ?: "—"),
				"latest" => esc_html($latest ? $latest->get_version() : "—"),
				"licence" => esc_html($latest ? $latest->get_license_expression() : "—"),
				"supplier" => esc_html((string) $component->get("supplier", "—")),
				"projects" => esc_html((string) $this->components->count_projects($component->get_id())),
				"status" => esc_html(ucwords(str_replace("_", " ", $component->get_status()))),
				"actions" => '<button type="button" class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#projectpress-component-edit-' . esc_attr((string) $component->get_id()) . '">' . esc_html__("Edit", "projectpress") . '</button>',
			];
		}
		?>
		<section class="card border-0 shadow-sm pp-component-library" data-component-library>
			<div class="card-header bg-transparent border-bottom py-3 d-flex align-items-center justify-content-between gap-3">
				<div>
					<h2 class="h4 mb-1"><?php esc_html_e("Component Library", "projectpress"); ?></h2>
					<p class="text-secondary mb-0"><?php esc_html_e("Reusable software components and assets shared between projects.", "projectpress"); ?></p>
				</div>
				<button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#projectpress-component-create">
					<?php esc_html_e("Add Component", "projectpress"); ?>
				</button>
			</div>
			<div class="card-body p-3">
				<?php echo DataTablesHelper::table(
					"projectpress-component-library-table",
					[
						["field" => "name", "title" => __("Component", "projectpress"), "escape" => false, "defaultContent" => ""],
						["field" => "type", "title" => __("Type", "projectpress"), "defaultContent" => ""],
						["field" => "latest", "title" => __("Latest Version", "projectpress"), "defaultContent" => ""],
						["field" => "licence", "title" => __("Licence", "projectpress"), "defaultContent" => ""],
						["field" => "supplier", "title" => __("Supplier", "projectpress"), "defaultContent" => ""],
						["field" => "projects", "title" => __("Projects", "projectpress"), "defaultContent" => ""],
						["field" => "status", "title" => __("Status", "projectpress"), "defaultContent" => ""],
						["field" => "actions", "title" => __("Actions", "projectpress"), "escape" => false, "searchable" => false, "defaultContent" => ""],
					],
					$rows,
					[
						"class" => "table table-hover align-middle mb-0",
						"pageLength" => 25,
						"responsive" => true,
						"order" => [[0, "asc"]],
					],
				); ?>
			</div>
		</section>
		<?php
		$this->render_create_modal();
		foreach ($components as $component) {
			$this->render_edit_modal($component);
		}
	}

	private function render_create_modal(): void {
		WizardHelper::render([
			"id" => "projectpress-component-create",
			"title" => __("Add Component", "projectpress"),
			"description" => __("Create a reusable component and its initial recorded version.", "projectpress"),
			"mode" => "create",
			"size" => "xl",
			"action" => admin_url("admin-post.php"),
			"nonce_action" => "projectpress_component_save",
			"submit_label" => __("Create Component", "projectpress"),
			"hidden" => ["action" => "projectpress_component_save", "component_id" => "0"],
			"sections" => [
				[
					"label" => __("General", "projectpress"),
					"icon" => "fa-solid fa-cube",
					"description" => __("Define the reusable component identity.", "projectpress"),
					"fields" => [
						["name" => "name", "type" => "text", "label" => __("Name", "projectpress"), "required" => true, "col" => 6, "config" => ["maxlength" => 191, "class" => "w-100"]],
						["name" => "slug", "type" => "text", "label" => __("Slug", "projectpress"), "col" => 6, "config" => ["maxlength" => 191, "class" => "w-100"]],
						["name" => "description", "type" => "textarea", "label" => __("Description", "projectpress"), "col" => 12, "config" => ["rows" => 3, "class" => "w-100"]],
						["name" => "type", "type" => "text", "label" => __("Type", "projectpress"), "col" => 6, "config" => ["maxlength" => 64, "placeholder" => "library, package, framework", "class" => "w-100"]],
						["name" => "category", "type" => "text", "label" => __("Category", "projectpress"), "col" => 6, "config" => ["maxlength" => 64, "class" => "w-100"]],
						["name" => "status", "type" => "bootstrap_select", "label" => __("Status", "projectpress"), "value" => "active", "col" => 12, "config" => ["data" => ["active" => __("Active", "projectpress"), "archived" => __("Archived", "projectpress")], "width" => "100%"]],
					],
				],
				[
					"label" => __("Package", "projectpress"),
					"icon" => "fa-solid fa-box",
					"description" => __("Record the initial package/version identity.", "projectpress"),
					"fields" => [
						["name" => "version", "type" => "text", "label" => __("Version", "projectpress"), "required" => true, "col" => 6, "config" => ["maxlength" => 191, "class" => "w-100"]],
						["name" => "package_manager", "type" => "text", "label" => __("Package Manager", "projectpress"), "col" => 6, "config" => ["maxlength" => 64, "placeholder" => "npm, nuget, pip, maven", "class" => "w-100"]],
						["name" => "package_name", "type" => "text", "label" => __("Package Name", "projectpress"), "col" => 6, "config" => ["maxlength" => 191, "class" => "w-100"]],
						["name" => "purl", "type" => "text", "label" => __("Package URL", "projectpress"), "col" => 6, "config" => ["maxlength" => 512, "class" => "w-100"]],
					],
				],
				[
					"label" => __("Ownership", "projectpress"),
					"icon" => "fa-solid fa-building",
					"description" => __("Supplier, author and source information.", "projectpress"),
					"fields" => [
						["name" => "supplier", "type" => "text", "label" => __("Supplier", "projectpress"), "col" => 6, "config" => ["maxlength" => 191, "class" => "w-100"]],
						["name" => "author", "type" => "text", "label" => __("Author", "projectpress"), "col" => 6, "config" => ["maxlength" => 191, "class" => "w-100"]],
						["name" => "publisher", "type" => "text", "label" => __("Publisher", "projectpress"), "col" => 6, "config" => ["maxlength" => 191, "class" => "w-100"]],
						["name" => "homepage_url", "type" => "url", "label" => __("Homepage", "projectpress"), "col" => 6, "config" => ["class" => "w-100"]],
						["name" => "repository_url", "type" => "url", "label" => __("Repository", "projectpress"), "col" => 12, "config" => ["class" => "w-100"]],
					],
				],
				[
					"label" => __("Licensing", "projectpress"),
					"icon" => "fa-solid fa-scale-balanced",
					"description" => __("Licence and copyright information.", "projectpress"),
					"fields" => [
						["name" => "licence_expression", "type" => "text", "label" => __("Licence Expression", "projectpress"), "col" => 6, "config" => ["maxlength" => 191, "placeholder" => "MIT, Apache-2.0", "class" => "w-100"]],
						["name" => "copyright_text", "type" => "textarea", "label" => __("Copyright", "projectpress"), "col" => 12, "config" => ["rows" => 3, "class" => "w-100"]],
					],
				],
			],
		]);
	}

	private function render_edit_modal($component): void {
		$versions = $this->versions->all_for_component($component->get_id());
		$latest = $versions[0] ?? null;
		WizardHelper::render([
			"id" => "projectpress-component-edit-" . $component->get_id(),
			"title" => __("Edit Component", "projectpress"),
			"mode" => "edit",
			"size" => "xl",
			"action" => admin_url("admin-post.php"),
			"nonce_action" => "projectpress_component_save",
			"submit_label" => __("Save & Exit", "projectpress"),
			"hidden" => ["action" => "projectpress_component_save", "component_id" => (string) $component->get_id()],
			"sections" => [
				[
					"label" => __("General", "projectpress"),
					"icon" => "fa-solid fa-cube",
					"description" => __("Update component identity and status.", "projectpress"),
					"fields" => [
						["name" => "name", "type" => "text", "label" => __("Name", "projectpress"), "value" => $component->get_name(), "required" => true, "col" => 6, "config" => ["maxlength" => 191, "class" => "w-100"]],
						["name" => "slug", "type" => "text", "label" => __("Slug", "projectpress"), "value" => $component->get_slug(), "col" => 6, "config" => ["maxlength" => 191, "class" => "w-100"]],
						["name" => "description", "type" => "textarea", "label" => __("Description", "projectpress"), "value" => (string) $component->get("description", ""), "col" => 12, "config" => ["rows" => 3, "class" => "w-100"]],
						["name" => "type", "type" => "text", "label" => __("Type", "projectpress"), "value" => $component->get_type(), "col" => 6, "config" => ["maxlength" => 64, "class" => "w-100"]],
						["name" => "category", "type" => "text", "label" => __("Category", "projectpress"), "value" => (string) $component->get("category", ""), "col" => 6, "config" => ["maxlength" => 64, "class" => "w-100"]],
						["name" => "status", "type" => "bootstrap_select", "label" => __("Status", "projectpress"), "value" => $component->get_status(), "col" => 12, "config" => ["data" => ["active" => __("Active", "projectpress"), "archived" => __("Archived", "projectpress")], "width" => "100%"]],
					],
				],
				[
					"label" => __("Ownership", "projectpress"),
					"icon" => "fa-solid fa-building",
					"description" => __("Supplier and source information.", "projectpress"),
					"fields" => [
						["name" => "supplier", "type" => "text", "label" => __("Supplier", "projectpress"), "value" => (string) $component->get("supplier", ""), "col" => 6, "config" => ["maxlength" => 191, "class" => "w-100"]],
						["name" => "author", "type" => "text", "label" => __("Author", "projectpress"), "value" => (string) $component->get("author", ""), "col" => 6, "config" => ["maxlength" => 191, "class" => "w-100"]],
						["name" => "publisher", "type" => "text", "label" => __("Publisher", "projectpress"), "value" => (string) $component->get("publisher", ""), "col" => 6, "config" => ["maxlength" => 191, "class" => "w-100"]],
						["name" => "homepage_url", "type" => "url", "label" => __("Homepage", "projectpress"), "value" => (string) $component->get("homepage_url", ""), "col" => 6, "config" => ["class" => "w-100"]],
						["name" => "repository_url", "type" => "url", "label" => __("Repository", "projectpress"), "value" => (string) $component->get("repository_url", ""), "col" => 12, "config" => ["class" => "w-100"]],
					],
				],
				[
					"label" => __("Version", "projectpress"),
					"icon" => "fa-solid fa-code-branch",
					"description" => __("Add a new version without changing existing project assignments.", "projectpress"),
					"fields" => [
						["name" => "version", "type" => "text", "label" => __("New Version", "projectpress"), "col" => 6, "config" => ["maxlength" => 191, "placeholder" => $latest ? __("Leave blank to keep latest", "projectpress") : "", "class" => "w-100"]],
						["name" => "purl", "type" => "text", "label" => __("Package URL", "projectpress"), "value" => $latest ? $latest->get_purl() : "", "col" => 6, "config" => ["maxlength" => 512, "class" => "w-100"]],
						["name" => "licence_expression", "type" => "text", "label" => __("Licence Expression", "projectpress"), "value" => $latest ? $latest->get_license_expression() : "", "col" => 12, "config" => ["maxlength" => 191, "class" => "w-100"]],
					],
				],
			],
		]);
	}

	public function handle_save(): void {
		check_admin_referer("projectpress_component_save");
		$component_id = RequestHelper::integer($_POST, "component_id", 0);
		$input = [
			"name" => RequestHelper::text($_POST, "name", ""),
			"slug" => RequestHelper::key($_POST, "slug", ""),
			"description" => RequestHelper::text($_POST, "description", ""),
			"type" => RequestHelper::key($_POST, "type", ""),
			"category" => RequestHelper::key($_POST, "category", ""),
			"status" => RequestHelper::key($_POST, "status", "active"),
			"version" => RequestHelper::text($_POST, "version", ""),
			"package_manager" => RequestHelper::key($_POST, "package_manager", ""),
			"package_name" => RequestHelper::text($_POST, "package_name", ""),
			"purl" => RequestHelper::text($_POST, "purl", ""),
			"download_url" => RequestHelper::text($_POST, "download_url", ""),
			"release_date" => RequestHelper::text($_POST, "release_date", ""),
			"licence_expression" => RequestHelper::text($_POST, "licence_expression", ""),
			"copyright_text" => RequestHelper::text($_POST, "copyright_text", ""),
			"supplier" => RequestHelper::text($_POST, "supplier", ""),
			"author" => RequestHelper::text($_POST, "author", ""),
			"publisher" => RequestHelper::text($_POST, "publisher", ""),
			"homepage_url" => RequestHelper::text($_POST, "homepage_url", ""),
			"repository_url" => RequestHelper::text($_POST, "repository_url", ""),
		];
		if ($component_id > 0) {
			$component = $this->components->find($component_id);
			$result = $component
				? $this->service->update_component($component, $input)
				: new \WP_Error("projectpress_component_not_found", __("Component not found.", "projectpress"));
		} else {
			$result = $this->service->create_component($input);
		}
		if (!is_wp_error($result) && $component_id > 0 && "" !== $input["version"]) {
			$result_component = $result instanceof \ProjectPress\Includes\Project\Composition\ComponentLibrary ? $result : null;
			if ($result_component) {
				$version_result = $this->service->create_version($result_component, $input);
				if (is_wp_error($version_result)) {
					$result = $version_result;
				}
			}
		} elseif (!is_wp_error($result) && $result instanceof \ProjectPress\Includes\Project\Composition\ComponentLibrary && "" !== $input["version"]) {
			$version_result = $this->service->create_version($result, $input);
			if (is_wp_error($version_result)) {
				$result = $version_result;
			}
		}
		$url = add_query_arg(
			[
				"page" => "projectpress",
				"group" => "project-manager",
				"tab" => "components",
			],
			admin_url("admin.php"),
		);
		$url = is_wp_error($result)
			? add_query_arg("project_error", rawurlencode($result->get_error_message()), $url)
			: add_query_arg("project_saved", "1", $url);
		wp_safe_redirect($url);
		exit();
	}
}
