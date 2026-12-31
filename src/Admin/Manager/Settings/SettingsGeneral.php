<?php
/**
 * General settings fields for ProjectPress.
 *
 * @package ProjectPress
 * @subpackage Admin\Settings
 * @since 1.0.0
 */
//prettier-ignore
namespace ProjectPress\Admin\Manager\Settings;

use ProjectPress\Includes\Functions\Helpers\FormFieldHelper;
use ProjectPress\Includes\Functions\Helpers\SanitizationHelper;
use ProjectPress\Includes\Plugins\FontAwesome\Includes\Functions\Helpers\FAHelper;

if (!defined("ABSPATH")) {
    exit();
}

/**
 * Render the ProjectPress General settings page.
 *
 * @since 1.0.0
 */
final class SettingsGeneral {
    /**
     * Render the general ProjectPress settings fields.
     *
     * @param array<string, mixed> $values Current settings.
     * @return void
     * @since 1.0.0
     */
    public function render(array $values): void {
        $can_edit = current_user_can("manage_options") || current_user_can("projectpress_settings_general_edit");
        $root_name = SanitizationHelper::text((string) ($values["root_name"] ?? "ProjectPress"), "ProjectPress");
        $root_description = SanitizationHelper::textarea((string) ($values["root_description"] ?? ""));
        $enable_frontend = in_array($values["enable_frontend"] ?? false, [true, 1, "1"], true);
        $frontend_page_id = absint($values["frontend_page_id"] ?? 0);
        $archive_title = SanitizationHelper::text(
            (string) ($values["archive_title"] ?? __("Projects", "projectpress")),
        );
        $archive_description = SanitizationHelper::textarea((string) ($values["archive_description"] ?? ""));
        $root_slug = SanitizationHelper::slug((string) ($values["root_slug"] ?? "projects"), "projects");
        $category_slug = SanitizationHelper::slug(
            (string) ($values["category_slug"] ?? "project-category"),
            "project-category",
        );
        $tag_slug = SanitizationHelper::slug((string) ($values["tag_slug"] ?? "project-tag"), "project-tag");
        $type_slug = SanitizationHelper::slug((string) ($values["type_slug"] ?? "project-type"), "project-type");
        $permalink = SanitizationHelper::text((string) ($values["permalink"] ?? "%project_root%/%project_slug%"));
        $frontend_allow_indexing = in_array($values["frontend_allow_indexing"] ?? false, [true, 1, "1"], true);
        $frontend_include_in_sitemap = in_array($values["frontend_include_in_sitemap"] ?? false, [true, 1, "1"], true);
        $frontend_enable_structured_metadata = in_array(
            $values["frontend_enable_structured_metadata"] ?? false,
            [true, 1, "1"],
            true,
        );
        $frontend_page_options = [];
        foreach (get_pages(["sort_column" => "post_title", "sort_order" => "ASC"]) as $page) {
            $frontend_page_options[(int) $page->ID] = $page->post_title;
        }
        ?>
		<?php if ($can_edit): ?>
		<form method="post" action="<?php echo esc_url(admin_url("admin-post.php")); ?>" class="projectpress-settings-form">
			<input type="hidden" name="action" value="projectpress_save_general_settings" />
			<input type="hidden" name="projectpress_tab" value="general" />
			<?php wp_nonce_field("projectpress_save_general_settings"); ?>
		<?php endif; ?>

		<div class="card border-0 shadow-sm">
			<div class="card-header bg-transparent border-bottom py-3">
				<div class="d-flex align-items-center gap-3">
					<span class="d-inline-flex align-items-center justify-content-center rounded-3 bg-primary-subtle text-primary p-3">
						<?php echo FAHelper::icon("sliders", ["aria-hidden" => "true"]); ?>
					</span>
					<div>
						<h2 class="h5 mb-1">
                            <?php esc_html_e("General", "projectpress"); ?>
                        </h2>
						<p class="text-secondary mb-0">
                            <?php esc_html_e(
                                "Configure general plugin identity, URL settings, and public discoverability.",
                                "projectpress",
                            ); ?>
                        </p>
					</div>
				</div>
			</div>
			<div class="card-body p-0">
				<table class="form-table table align-middle mb-0" role="presentation">
					<tbody>
						<tr>
							<th colspan="2">
								<h2>
									<?php esc_html_e("Identity", "projectpress"); ?>
								</h2>
							</th>
						</tr>
						<tr>
							<th scope="row">
								<?php echo FormFieldHelper::label(
                                    "projectpress-root-name", 
                                    __("ProjectPress Display Name", "projectpress"), 
                                    [
                                        "description" => __("The name displayed for the project-management area.", "projectpress"),
                                    ]
                                ); ?>
							</th>
							<td>
								<?php echo FormFieldHelper::text_input(
                                    "projectpress_general[root_name]", 
                                    $root_name, 
                                    [
                                        "id" => "projectpress-root-name",
                                        "class" => "w-100",
                                        "disabled" => !$can_edit,
                                    ]
                                ); ?>
							</td>
						</tr>
						<tr>
							<th scope="row">
								<?php echo FormFieldHelper::label(
                                    "projectpress-root-description", 
                                    __("ProjectPress Description", "projectpress"), 
                                    [
                                        "description" => __("The description displayed for the project-management area.", "projectpress"),
                                    ]
                                ); ?>
							</th>
							<td>
								<?php echo FormFieldHelper::textarea(
                                    "projectpress_general[root_description]", 
                                    $root_description, 
                                    [
                                        "id" => "projectpress-root-description",
                                        "rows" => 3,
                                        "class" => "w-100",
                                        "disabled" => !$can_edit,
                                    ]
                                ); ?>
							</td>
						</tr>
						<tr>
							<th colspan="2">
								<h2>
									<?php esc_html_e("Frontend and Permalinks", "projectpress"); ?>
								</h2>
							</th>
						</tr>
						<tr>
							<th scope="row">
								<?php echo FormFieldHelper::label(
                                    "projectpress-enable-frontend", 
                                    __("Frontend Interface", "projectpress")
                                ); ?>
							</th>
							<td>
								<input type="hidden" name="projectpress_general[enable_frontend]" value="0" />
								<?php echo FormFieldHelper::switch(
                                    "projectpress_general[enable_frontend]",
                                    true,
                                    __("Enable the frontend interface", "projectpress"),
                                    [
                                        "id" => "projectpress-enable-frontend",
                                        "checked" => $enable_frontend,
                                        "disabled" => !$can_edit,
                                    ],
                                ); ?>
							</td>
						</tr>
						<tr>
							<th scope="row">
								<?php echo FormFieldHelper::label(
                                    "projectpress-frontend-page", 
                                    __("Frontend Landing Page", "projectpress")
                                ); ?>
							</th>
							<td>
								<?php echo FormFieldHelper::select(
                                    "projectpress_general[frontend_page_id]",
                                    [
                                        0 => __("Select a page", "projectpress"),
                                    ] + $frontend_page_options,
                                    $frontend_page_id,
                                    [
                                        "id" => "projectpress-frontend-page",
                                        "class" => "w-100",
                                        "disabled" => !$can_edit,
                                    ],
                                ); ?>
							</td>
						</tr>
						<tr>
							<th scope="row">
								<?php echo FormFieldHelper::label(
                                    "projectpress-archive-title", 
                                    __("Project Directory Title", "projectpress")
                                ); ?>
							</th>
							<td>
								<?php echo FormFieldHelper::text_input(
                                    "projectpress_general[archive_title]", 
                                    $archive_title, 
                                    [
                                        "id" => "projectpress-archive-title",
                                        "class" => "w-100",
                                        "disabled" => !$can_edit,
                                    ]
                                ); ?>
							</td>
						</tr>
						<tr>
							<th scope="row">
								<?php echo FormFieldHelper::label(
                                    "projectpress-archive-description",
                                    __("Project Directory Description", "projectpress"),
                                ); ?>
							</th>
							<td>
								<?php echo FormFieldHelper::textarea(
                                    "projectpress_general[archive_description]", 
                                    $archive_description, 
                                    [
                                        "id" => "projectpress-archive-description",
                                        "rows" => 3,
                                        "class" => "w-100",
                                        "disabled" => !$can_edit,
                                    ]
                                ); ?>
							</td>
						</tr>
						<tr>
							<th scope="row">
								<?php echo FormFieldHelper::label(
                                    "projectpress-root-slug", 
                                    __("Frontend Base Path", "projectpress")
                                ); ?>
							</th>
							<td>
								<?php echo FormFieldHelper::text_input(
                                    "projectpress_general[root_slug]", 
                                    $root_slug, 
                                    [
                                        "id" => "projectpress-root-slug",
                                        "class" => "w-100",
                                        "disabled" => !$can_edit,
                                    ]
                                ); ?>
							</td>
						</tr>
						<tr>
							<th scope="row">
								<?php echo FormFieldHelper::label(
                                    "projectpress-permalink", 
                                    __("Project Permalink Structure", "projectpress")
                                ); ?>
							</th>
							<td>
								<?php echo FormFieldHelper::text_input(
                                    "projectpress_general[permalink]", 
                                    $permalink, 
                                    [
                                        "id" => "projectpress-permalink",
                                        "data-permalink-field" => "permalink",
                                        "class" => "w-100",
                                        "disabled" => !$can_edit,
                                    ]
                                ); ?>
							</td>
						</tr>
						<tr>
							<th scope="row">
								<?php echo FormFieldHelper::label(
                                    "projectpress-category-slug", 
                                    __("Project Category Base", "projectpress")
                                ); ?>
							</th>
							<td>
								<?php echo FormFieldHelper::text_input(
                                    "projectpress_general[category_slug]", 
                                    $category_slug, 
                                    [
                                        "id" => "projectpress-category-slug",
                                        "class" => "w-100",
                                        "disabled" => !$can_edit,
                                    ]
                                ); ?>
							</td>
						</tr>
						<tr>
							<th scope="row">
								<?php echo FormFieldHelper::label(
                                    "projectpress-tag-slug", 
                                    __("Project Tag Base", "projectpress")
                                ); ?>
							</th>
							<td>
								<?php echo FormFieldHelper::text_input(
                                    "projectpress_general[tag_slug]", 
                                    $tag_slug, 
                                    [
                                        "id" => "projectpress-tag-slug",
                                        "class" => "w-100",
                                        "disabled" => !$can_edit,
                                    ]
                                ); ?>
							</td>
						</tr>
						<tr>
							<th scope="row">
								<?php echo FormFieldHelper::label(
                                    "projectpress-type-slug", 
                                    __("Project Type Base", "projectpress")
                                ); ?>
							</th>
							<td>
								<?php echo FormFieldHelper::text_input(
                                    "projectpress_general[type_slug]", 
                                    $type_slug, 
                                    [
                                        "id" => "projectpress-type-slug",
                                        "class" => "w-100",
                                        "disabled" => !$can_edit,
                                    ]
                                ); ?>
							</td>
						</tr>

						<tr>
							<th colspan="2">
								<h2><?php esc_html_e("Frontend Discoverability", "projectpress"); ?></h2>
							</th>
						</tr>
						<tr>
							<th scope="row">
								<?php echo FormFieldHelper::label(
                                    "projectpress-allow-indexing", 
                                    __("Search-engine Indexing", "projectpress")
                                ); ?>
							</th>
							<td>
								<input type="hidden" name="projectpress_general[frontend_allow_indexing]" value="0" />
								<?php echo FormFieldHelper::checkbox(
                                    "projectpress_general[frontend_allow_indexing]",
                                    "1",
                                    __("Allow indexing of public project pages", "projectpress"),
                                    [
                                        "id" => "projectpress-allow-indexing",
                                        "checked" => $frontend_allow_indexing,
                                        "disabled" => !$can_edit,
                                    ],
                                ); ?>
							</td>
						</tr>
						<tr>
							<th scope="row">
								<?php echo FormFieldHelper::label(
                                    "projectpress-include-sitemap", 
                                    __("Project Sitemap", "projectpress")
                                ); ?>
							</th>
							<td>
								<input type="hidden" name="projectpress_general[frontend_include_in_sitemap]" value="0" />
								<?php echo FormFieldHelper::checkbox(
                                    "projectpress_general[frontend_include_in_sitemap]",
                                    "1",
                                    __("Include public projects in the sitemap", "projectpress"),
                                    [
                                        "id" => "projectpress-include-sitemap",
                                        "checked" => $frontend_include_in_sitemap,
                                        "disabled" => !$can_edit,
                                    ],
                                ); ?>
							</td>
						</tr>
						<tr>
							<th scope="row">
								<?php echo FormFieldHelper::label(
                                    "projectpress-structured-metadata",
                                    __("Frontend Structured Metadata", "projectpress"),
                                ); ?>
							</th>
							<td>
								<input type="hidden" name="projectpress_general[frontend_enable_structured_metadata]" value="0" />
								<?php echo FormFieldHelper::checkbox(
                                    "projectpress_general[frontend_enable_structured_metadata]",
                                    "1",
                                    __("Output supported structured metadata for public project pages", "projectpress"),
                                    [
                                        "id" => "projectpress-structured-metadata",
                                        "checked" => $frontend_enable_structured_metadata,
                                        "disabled" => !$can_edit,
                                    ],
                                ); ?>
							</td>
						</tr>
					</tbody>
				</table>
			</div>
		</div>

		<?php if ($can_edit): ?>
			<div class="projectpress-settings-actions d-flex justify-content-end mt-4 pt-3 border-top">
				<?php echo FormFieldHelper::button(
                    FAHelper::icon("floppy-disk", ["class" => "me-2", "aria-hidden" => "true"]) .
                        __("Save General Settings", "projectpress"),
                    [
                        "type" => "submit",
                        "name" => "submit",
                        "class" => "btn-primary",
                        "raw" => true,
                    ],
                ); ?>
			</div>
		</form>
		<?php endif; ?>

		<?php
    }
}
