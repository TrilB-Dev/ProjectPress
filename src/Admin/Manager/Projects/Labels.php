<?php
/**
 * Project label administration.
 *
 * @package ProjectPress
 * @subpackage Admin\Manager\Projects
 * @since 1.0.0
 */
//prettier-ignore
namespace ProjectPress\Admin\Manager\Projects;

use ProjectPress\Includes\Functions\Helpers\DataTablesHelper;
use ProjectPress\Includes\Functions\Helpers\FormFieldHelper;
use ProjectPress\Includes\Project\Core\ProjectClassificationRegistry;
use ProjectPress\Includes\Project\Core\ProjectClassificationRepository;
use ProjectPress\Includes\Plugins\FontAwesome\Includes\Functions\Helpers\FAHelper;

if (!defined("ABSPATH")) {
    exit();
}

final class Labels extends Classifications {
    /**
     * Constructor.
     *
     * @since 1.0.0
     */
    public function __construct() {
        parent::__construct("pp_project_label", __("Labels", "projectpress"));
    }
    /**
     * Render the label delete modal.
     *
     * @since 1.0.0
     */
    public function render(string $active_taxonomy = ""): void {
        /**
         * Active taxonomy key.
         *
         * @var string
         * @since 1.0.0
         */
        $tabs = ProjectClassificationRegistry::tab_groups();
        /**
         * Active taxonomy key.
         *
         * @var string
         * @since 1.0.0
         */
        $active_taxonomy = $active_taxonomy;
        /**
         * Registered modules.
         *
         * @var array<string, callable>
         * @since 1.0.0
         */
        $modules = ProjectClassificationRegistry::modules();
        /**
         * Project classification repository.
         *
         * @var ProjectClassificationRepository
         * @since 1.0.0
         */
        $repository = new ProjectClassificationRepository();
        /**
         * First taxonomy key.
         *
         * @var string
         * @since 1.0.0
         */
        $first_taxonomy = "";
        /**
         * Iterate through groups to find the first taxonomy.
         *
         * @since 1.0.0
         */
        foreach ($tabs as $taxonomies) {
            foreach ($taxonomies as $taxonomy => $label) {
                if ("" === $first_taxonomy) {
                    $first_taxonomy = $taxonomy;
                }
                break 2;
            }
        }
        if (!array_key_exists($active_taxonomy, ProjectClassificationRegistry::taxonomies())) {
            $active_taxonomy = $first_taxonomy;
        }
        ?>
        <div class="card border-0 shadow-sm projectpress-labels-page">
            <div class="card-header bg-transparent border-bottom py-3">
                <div class="d-flex align-items-center gap-3">
                    <span class="d-inline-flex align-items-center justify-content-center rounded-3 bg-primary-subtle text-primary p-3">
                        <?php echo FAHelper::icon("tags", ["aria-hidden" => "true"]); ?>
                    </span>
                    <div class="flex-grow-1">
                        <h2 class="h4 mb-1"><?php esc_html_e("Labels &amp; Classifications", "projectpress"); ?></h2>
                        <p class="text-secondary mb-0"><?php esc_html_e("Manage shared terms and control where each term is available.", "projectpress"); ?></p>
                    </div>
                </div>
            </div>
            <div class="card-body p-0">
                <div class="navbar">
                    <ul class="nav nav-tabs px-3 pt-3" role="tablist">
                        <?php
                        $primary_taxonomies = [];
                        $overflow_taxonomies = [];
                        $overflow_started = false;
                        foreach ($tabs as $taxonomies) {
                            foreach ($taxonomies as $taxonomy => $label) {
                                if ($overflow_started) {
                                    $overflow_taxonomies[$taxonomy] = $label;
                                } else {
                                    $primary_taxonomies[$taxonomy] = $label;
                                }
                                if ("pp_content_tag" === $taxonomy) {
                                    $overflow_started = true;
                                }
                            }
                        }
                        foreach ($primary_taxonomies as $taxonomy => $label):
                            $definition = ProjectClassificationRegistry::get($taxonomy);
                            $icon = sanitize_key((string) ($definition["icon"] ?? "tag"));
                            ?>
                            <li class="nav-item" role="presentation">
                                <button
                                    type="button"
                                    class="nav-link d-inline-flex align-items-center gap-2 <?php echo $taxonomy === $active_taxonomy ? "active" : ""; ?>"
                                    id="projectpress-label-tab-<?php echo esc_attr(sanitize_key($taxonomy)); ?>"
                                    data-bs-toggle="tab"
                                    data-bs-target="#projectpress-label-pane-<?php echo esc_attr(sanitize_key($taxonomy)); ?>"
                                    role="tab"
                                    aria-selected="<?php echo $taxonomy === $active_taxonomy ? "true" : "false"; ?>"
                                >
                                    <?php echo FAHelper::icon($icon ?: "tag", ["aria-hidden" => "true"]); ?>
                                    <?php echo esc_html($label); ?>
                                </button>
                            </li>
                        <?php endforeach; ?>
                        <?php if (!empty($overflow_taxonomies)): ?>
                            <?php
                            $overflow_active = array_key_exists($active_taxonomy, $overflow_taxonomies);
                            ?>
                            <li class="nav-item dropdown" role="presentation">
                                <button
                                    type="button"
                                    class="nav-link dropdown-toggle <?php echo $overflow_active ? "active" : ""; ?>"
                                    data-bs-toggle="dropdown"
                                    aria-expanded="false"
                                    aria-label="<?php esc_attr_e("More label types", "projectpress"); ?>"
                                >
                                    <?php echo FAHelper::icon("ellipsis", ["aria-hidden" => "true"]); ?>
                                </button>
                                <ul class="dropdown-menu">
                                    <?php foreach ($overflow_taxonomies as $taxonomy => $label):
                                        $definition = ProjectClassificationRegistry::get($taxonomy);
                                        $icon = sanitize_key((string) ($definition["icon"] ?? "tag"));
                                        ?>
                                        <li>
                                            <button
                                                type="button"
                                                class="dropdown-item d-flex align-items-center gap-2 <?php echo $taxonomy === $active_taxonomy ? "active" : ""; ?>"
                                                id="projectpress-label-tab-<?php echo esc_attr(sanitize_key($taxonomy)); ?>"
                                                data-bs-toggle="tab"
                                                data-bs-target="#projectpress-label-pane-<?php echo esc_attr(sanitize_key($taxonomy)); ?>"
                                                role="tab"
                                                aria-selected="<?php echo $taxonomy === $active_taxonomy ? "true" : "false"; ?>"
                                            >
                                                <?php echo FAHelper::icon($icon ?: "tag", ["aria-hidden" => "true"]); ?>
                                                <?php echo esc_html($label); ?>
                                            </button>
                                        </li>
                                    <?php endforeach; ?>
                                </ul>
                            </li>
                        <?php endif; ?>
                    </ul>
                </div>
                <div class="tab-content p-3">
                    <?php foreach ($tabs as $group => $taxonomies): ?>
                        <?php foreach ($taxonomies as $taxonomy => $label): ?>
                            <?php
                            $terms = $repository->terms($taxonomy);
                            $rows = [];
                            foreach ($terms as $term) {
                                $colour = sanitize_hex_color((string) get_term_meta($term->term_id, "_pp_colour", true));
                                $icon = sanitize_key((string) get_term_meta($term->term_id, "_pp_icon", true));
                                $enabled_value = (string) get_term_meta($term->term_id, "_pp_enabled", true);
                                $enabled = "" === $enabled_value || in_array($enabled_value, [true, 1, "1"], true);
                                $available = (array) get_term_meta($term->term_id, "_pp_available", true);
                                $available_labels = [];
                                foreach ($available as $module) {
                                    if (isset($modules[$module])) {
                                        $available_labels[] = $modules[$module];
                                    }
                                }
                                $rows[] = [
                                    "checkbox" => FormFieldHelper::checkbox(
                                        "classification_ids[]",
                                        (string) $term->term_id,
                                        "",
                                        ["id" => "classification-select-" . $term->term_id, "class" => "projectpress-row-checkbox"],
                                    ),
                                    "name" => "<strong>" . esc_html($term->name) . "</strong>",
                                    "slug" => "<code>" . esc_html($term->slug) . "</code>",
                                    "colour" => $colour
                                        ? '<span class="d-inline-block rounded-circle border" style="width:1.25rem;height:1.25rem;background:' . esc_attr($colour) . '"></span>'
                                        : "",
                                    "icon" => $icon,
                                    "enabled" => $enabled ? esc_html__("Enabled", "projectpress") : esc_html__("Disabled", "projectpress"),
                                    "available" => $available_labels ? esc_html(implode(", ", $available_labels)) : esc_html__("No modules", "projectpress"),
                                    "actions" => $this->label_actions($taxonomy, $term),
                                ];
                            }
                            ?>
                            <div
                                class="tab-pane fade <?php echo $taxonomy === $active_taxonomy ? "show active" : ""; ?>"
                                id="projectpress-label-pane-<?php echo esc_attr(sanitize_key($taxonomy)); ?>"
                                role="tabpanel"
                                aria-labelledby="projectpress-label-tab-<?php echo esc_attr(sanitize_key($taxonomy)); ?>"
                            >
                                <div class="align-items-right justify-content-between gap-3 mb-3">
                                    <h3 class="h5 mb-0"><?php echo esc_html($label); ?></h3>
                                    <div class="d-flex align-items-center gap-2 justify-content-end">
                                        <?php if (in_array($taxonomy, ["pp_status", "pp_priority"], true)): ?>
                                            <?php echo FormFieldHelper::bootstrap_select(
                                                "projectpress_" . sanitize_key($taxonomy) . "_available_filter",
                                                [
                                                    "id" => "projectpress-" . sanitize_key($taxonomy) . "-availability-filter",
                                                    "data" => ["" => __("All modules", "projectpress")] + $modules,
                                                    "selected" => "",
                                                    "live_search" => true,
                                                    "dropup_auto" => true,
                                                    "container" => "body",
                                                    "width" => "240px",
                                                    "data_projectpress_available_filter" => $taxonomy,
                                                ],
                                            ); ?>
                                        <?php endif; ?>
                                        <button
                                            type="button"
                                            class="btn btn-primary"
                                            data-bs-toggle="modal"
                                            data-bs-target="#projectpress-label-create-<?php echo esc_attr(sanitize_key($taxonomy)); ?>"
                                        >
                                            <?php echo FAHelper::icon("plus") .' '. esc_html_e("Add", "projectpress"); ?>
                                        </button>
                                    </div>
                                </div>
                                <?php echo DataTablesHelper::table(
                                    "projectpress-" . sanitize_html_class($taxonomy) . "-table",
                                    [
                                        [
                                            "field" => "checkbox", 
                                            "title" => "", 
                                            "searchable" => false, 
                                            "orderable" => false, 
                                            "defaultContent" => ""
                                        ],
                                        [
                                            "field" => "name", 
                                            "title" => __("Name", "projectpress"), 
                                            "escape" => false, 
                                            "defaultContent" => ""
                                        ],
                                        [
                                            "field" => "slug", 
                                            "title" => __("Slug", "projectpress"), 
                                            "escape" => false, 
                                            "defaultContent" => ""
                                        ],
                                        [
                                            "field" => "colour", 
                                            "title" => __("Colour", "projectpress"), 
                                            "escape" => false, 
                                            "defaultContent" => ""
                                        ],
                                        [
                                            "field" => "icon", 
                                            "title" => __("Icon", "projectpress"), 
                                            "defaultContent" => ""
                                        ],
                                        [
                                            "field" => "enabled", 
                                            "title" => __("Status", "projectpress"), 
                                            "defaultContent" => ""
                                        ],
                                        [
                                            "field" => "available", 
                                            "title" => __("Available To", "projectpress"), 
                                            "defaultContent" => ""
                                        ],
                                        [
                                            "field" => "actions", 
                                            "title" => __("Actions", "projectpress"), 
                                            "searchable" => false, 
                                            "orderable" => false, 
                                            "escape" => false, 
                                            "defaultContent" => ""
                                        ],
                                    ],
                                    $rows,
                                    [
                                        "class" => "table align-middle mb-0",
                                        "pageLength" => 25,
                                        "checkboxSelection" => true,
                                        "responsive" => true,
                                    ],
                                ); ?>
                            </div>
                        <?php endforeach; ?>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>

        <?php foreach ($tabs as $tab => $taxonomies): ?>
            <?php foreach ($taxonomies as $taxonomy => $label): ?>
                <?php $this->render_label_modal($taxonomy, $label, null, $modules); ?>
                <?php foreach ($repository->terms($taxonomy) as $term): ?>
                    <?php $this->render_label_modal($taxonomy, $label, $term, $modules); ?>
                <?php endforeach; ?>
            <?php endforeach; ?>
        <?php endforeach; ?>
        <?php $this->render_label_delete_modal(); ?>
        <?php
    }
    /**
     * Generate the action buttons for a label.
     *
     * @param string $taxonomy Taxonomy name.
     * @param \WP_Term $term Term for which to generate actions.
     * @return string HTML for the action buttons.
     * @since 1.0.0
     */
    private function label_actions(string $taxonomy, \WP_Term $term): string {
        $edit_id = "projectpress-label-edit-" . sanitize_key($taxonomy) . "-" . $term->term_id;
        return
            '<div class="btn-group" role="group">' .
            FormFieldHelper::button(
                __("Edit", "projectpress"),
                [
                    "type" => "button",
                    "class" => "btn btn-outline-primary btn-sm",
                    "data-bs-toggle" => "modal",
                    "data-bs-target" => "#" . $edit_id,
                ],
            ) .
            FormFieldHelper::button(
                __("Delete", "projectpress"),
                [
                    "type" => "button",
                    "class" => "btn btn-outline-danger btn-sm",
                    "data-bs-toggle" => "modal",
                    "data-bs-target" => "#projectpress-classification-delete-modal",
                    "data-classification-id" => (string) $term->term_id,
                    "data-classification-taxonomy" => $taxonomy,
                    "data-classification-name" => $term->name,
                ],
            ) .
            "</div>";
    }
    /**
     * Render the label modal.
     *
     * @param string $taxonomy Taxonomy name.
     * @param string $title Modal title.
     * @param \WP_Term|null $term Term being edited, or null for creation.
     * @param array $modules Modules associated with the label.
     * @since 1.0.0
     */
    private function render_label_modal(string $taxonomy, string $title, ?\WP_Term $term, array $modules): void {
        $term_id = $term ? (int) $term->term_id : 0;
        $modal_id = $term
            ? "projectpress-label-edit-" . sanitize_key($taxonomy) . "-" . $term_id
            : "projectpress-label-create-" . sanitize_key($taxonomy);
        $name = $term ? $term->name : "";
        $slug = $term ? $term->slug : "";
        $description = $term ? $term->description : "";
        $colour = $term ? sanitize_hex_color((string) get_term_meta($term_id, "_pp_colour", true)) : "#000000";
        $icon = $term ? sanitize_key((string) get_term_meta($term_id, "_pp_icon", true)) : "";
        $sort_order = $term ? absint(get_term_meta($term_id, "_pp_sort_order", true)) : 0;
        $enabled = $term
            ? in_array((string) get_term_meta($term_id, "_pp_enabled", true), ["", true, 1, "1"], true)
            : true;
        $definition = ProjectClassificationRegistry::get($taxonomy);
        $default_available = (array) ($definition["modules"] ?? []);
        $available = $term
            ? (array) get_term_meta($term_id, "_pp_available", true)
            : $default_available;
        if (empty($available)) {
            $available = $default_available;
        }
        ?>
        <div class="modal fade projectpress-label-modal" id="<?php echo esc_attr($modal_id); ?>" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered modal-lg modal-dialog-scrollable">
                <div class="modal-content">
                    <form class="d-flex flex-column overflow-hidden" method="post" action="<?php echo esc_url(admin_url("admin-post.php")); ?>">
                        <div class="modal-header">
                            <h5 class="modal-title">
                                <?php echo $term ? esc_html__("Edit", "projectpress") : esc_html__("Create", "projectpress"); ?>
                                <?php echo " " . esc_html($title); ?>
                            </h5>
                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="<?php esc_attr_e("Close", "projectpress"); ?>"></button>
                        </div>
                        <div class="modal-body flex-grow-1 overflow-y-auto">
                            <input type="hidden" name="action" value="projectpress_classification_save" />
                            <input type="hidden" name="taxonomy" value="<?php echo esc_attr($taxonomy); ?>" />
                            <input type="hidden" name="term_id" value="<?php echo esc_attr((string) $term_id); ?>" />
                            <?php wp_nonce_field("projectpress_classification_save"); ?>
                            <table class="form-table table align-middle mb-0" role="presentation">
                                <tbody>
                                    <tr>
                                        <th scope="row">
                                            <?php echo FormFieldHelper::label(
                                                $modal_id . "-name", 
                                                __("Name", "projectpress")
                                            ); ?>
                                        </th>
                                        <td>
                                            <?php echo FormFieldHelper::text_input(
                                                "name", 
                                                $name, 
                                                [
                                                    "id" => $modal_id . "-name", 
                                                    "required" => true, 
                                                    "class" => "w-100"
                                                ]
                                            ); ?>
                                        </td>
                                    </tr>
                                    <tr>
                                        <th scope="row"><?php echo FormFieldHelper::label($modal_id . "-slug", __("Slug", "projectpress")); ?></th>
                                        <td><?php echo FormFieldHelper::text_input("slug", $slug, ["id" => $modal_id . "-slug", "class" => "w-100"]); ?></td>
                                    </tr>
                                    <tr>
                                        <th scope="row"><?php echo FormFieldHelper::label($modal_id . "-description", __("Description", "projectpress")); ?></th>
                                        <td><?php echo FormFieldHelper::textarea("description", $description, ["id" => $modal_id . "-description", "rows" => 3, "class" => "w-100"]); ?></td>
                                    </tr>
                                    <tr>
                                        <th scope="row"><?php echo FormFieldHelper::label($modal_id . "-colour", __("Colour", "projectpress")); ?></th>
                                        <td><?php echo FormFieldHelper::input("colour", $colour, ["id" => $modal_id . "-colour", "type" => "color", "class" => "w-100"]); ?></td>
                                    </tr>
                                    <tr>
                                        <th scope="row"><?php echo FormFieldHelper::label($modal_id . "-icon", __("Icon", "projectpress")); ?></th>
                                        <td><?php echo FormFieldHelper::text_input("icon", $icon, ["id" => $modal_id . "-icon", "class" => "w-100"]); ?></td>
                                    </tr>
                                    <tr>
                                        <th scope="row"><?php echo FormFieldHelper::label($modal_id . "-sort-order", __("Sort Order", "projectpress")); ?></th>
                                        <td><?php echo FormFieldHelper::input("sort_order", (string) $sort_order, ["id" => $modal_id . "-sort-order", "type" => "number", "min" => 0, "step" => 1, "class" => "w-100"]); ?></td>
                                    </tr>
                                    <tr>
                                        <th scope="row"><?php echo FormFieldHelper::label($modal_id . "-enabled", __("Enabled", "projectpress")); ?></th>
                                        <td><?php echo FormFieldHelper::switch("enabled", "1", __("Available for use", "projectpress"), ["id" => $modal_id . "-enabled", "checked" => $enabled]); ?></td>
                                    </tr>
                                    <tr>
                                        <th scope="row"><?php echo esc_html__("Availability", "projectpress"); ?></th>
                                        <td>
                                            <?php foreach ($modules as $module => $module_label): ?>
                                                <div class="d-flex align-items-center justify-content-between border-bottom py-2">
                                                    <span><?php echo esc_html($module_label); ?></span>
                                                    <div>
                                                        <input type="hidden" name="available[<?php echo esc_attr($module); ?>]" value="0" />
                                                        <?php echo FormFieldHelper::switch(
                                                            "available[" . $module . "]",
                                                            "1",
                                                            "",
                                                            [
                                                                "id" => $modal_id . "-available-" . sanitize_html_class($module),
                                                                "checked" => in_array($module, $available, true),
                                                            ],
                                                        ); ?>
                                                    </div>
                                                </div>
                                            <?php endforeach; ?>
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                        <div class="modal-footer">
                            <?php echo FormFieldHelper::button(__("Cancel", "projectpress"), ["type" => "button", "class" => "btn btn-outline-secondary", "data-bs-dismiss" => "modal"]); ?>
                            <?php echo FormFieldHelper::button($term ? __("Update", "projectpress") : __("Create", "projectpress"), ["type" => "submit", "class" => "btn btn-primary"]); ?>
                        </div>
                    </form>
                </div>
            </div>
        </div>
        <?php
    }
    /**
     * Render the label delete modal.
     *
     * @since 1.0.0
     */ 
    private function render_label_delete_modal(): void {
        ?>
        <div class="modal fade" id="projectpress-classification-delete-modal" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content">
                    <form method="post" action="<?php echo esc_url(admin_url("admin-post.php")); ?>">
                        <div class="modal-header">
                            <h5 class="modal-title"><?php esc_html_e("Delete Classification", "projectpress"); ?></h5>
                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="<?php esc_attr_e("Close", "projectpress"); ?>"></button>
                        </div>
                        <div class="modal-body">
                            <p data-classification-delete-message><?php esc_html_e("Are you sure you want to delete this item?", "projectpress"); ?></p>
                            <input type="hidden" name="action" value="projectpress_classification_delete" />
                            <input type="hidden" name="taxonomy" value="" data-classification-taxonomy />
                            <input type="hidden" name="term_id" value="0" data-classification-term-id />
                            <?php wp_nonce_field("projectpress_classification_delete"); ?>
                        </div>
                        <div class="modal-footer">
                            <?php echo FormFieldHelper::button(__("Cancel", "projectpress"), ["type" => "button", "class" => "btn btn-outline-secondary", "data-bs-dismiss" => "modal"]); ?>
                            <?php echo FormFieldHelper::button(__("Delete", "projectpress"), ["type" => "submit", "class" => "btn btn-danger"]); ?>
                        </div>
                    </form>
                </div>
            </div>
        </div>
        <?php
    }
}
