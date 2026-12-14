<?php
/**
 * Global project field administration.
 *
 * @package ProjectPress
 * @subpackage Admin\Manager\Projects
 */
//prettier-ignore
namespace ProjectPress\Admin\Manager\Projects;

use ProjectPress\Includes\Functions\Helpers\DataTablesHelper;
use ProjectPress\Includes\Functions\Helpers\FormFieldHelper;
use ProjectPress\Includes\Functions\Helpers\RequestHelper;
use ProjectPress\Includes\Functions\Helpers\SanitizationHelper;
use ProjectPress\Includes\Plugins\FontAwesome\Includes\Functions\Helpers\FAHelper;
use ProjectPress\Includes\Project\Core\ProjectFieldRepository;
use ProjectPress\Includes\Project\Core\ProjectFieldService;
use ProjectPress\Includes\Project\Core\ProjectPermissions;
use ProjectPress\Includes\Project\Core\ProjectRepository;

if (!defined("ABSPATH")) {
    exit();
}

final class Fields {
    /**
     * Project field repository
     *
     * @var ProjectFieldRepository
     * @since 1.0.0
     */
    private ProjectFieldRepository $repository;
    /**
     * Project field service
     *
     * @var ProjectFieldService
     * @since 1.0.0
     */
    private ProjectFieldService $service;
    /**
     * Constructor
     *
     * @return void
     * @since 1.0.0
     */
    public function __construct() {
        $this->repository = new ProjectFieldRepository();
        $this->service = new ProjectFieldService(
            $this->repository,
            new ProjectRepository(),
            new ProjectPermissions(),
        );
    }
    /**
     * Render the global fields administration interface.
     *
     * @return void
     * @since 1.0.0
     */
    public function render(): void {
        $fields = $this->repository->all();
        $rows = [];
        foreach ($fields as $field) {
            $field_id = (int) $field["id"];
            $rows[] = [
                "name" => "<strong>" . esc_html($field["field_name"]) . "</strong>",
                "key" => "<code>" . esc_html($field["field_key"]) . "</code>",
                "type" => esc_html($this->humanise_type((string) $field["field_type"])),
                "enabled" => !empty($field["is_enabled"])
                    ? '<span class="badge text-bg-success">' . esc_html__("Enabled", "projectpress") . "</span>"
                    : '<span class="badge text-bg-secondary">' . esc_html__("Disabled", "projectpress") . "</span>",
                "actions" => $this->field_actions($field),
            ];
        }

        if (!empty($_GET["field_saved"])) {
            echo '<div class="alert alert-success">' . esc_html__("The global field was saved.", "projectpress") . "</div>";
        }
        if (!empty($_GET["field_deleted"])) {
            echo '<div class="alert alert-success">' . esc_html__("The global field was deleted.", "projectpress") . "</div>";
        }
        if (!empty($_GET["field_error"])) {
            echo '<div class="alert alert-danger">' . esc_html(wp_unslash((string) $_GET["field_error"])) . "</div>";
        }
        ?>
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-transparent border-bottom py-3">
                <div class="d-flex align-items-center justify-content-between gap-3">
                    <div>
                        <h2 class="h4 mb-1"><?php esc_html_e("Global Fields", "projectpress"); ?></h2>
                        <p class="text-secondary mb-0"><?php esc_html_e("Manage reusable fields available across projects.", "projectpress"); ?></p>
                    </div>
                    <?php if (current_user_can("manage_options") || current_user_can("projectpress_fields_manage")): ?>
                        <?php echo FormFieldHelper::button(
                            FAHelper::icon("plus") . " " . __("Add New Field", "projectpress"),
                            [
                                "type" => "button",
                                "class" => "btn btn-primary",
                                "raw" => true,
                                "data-bs-toggle" => "modal",
                                "data-bs-target" => "#projectpress-field-create-modal",
                            ],
                        ); ?>
                    <?php endif; ?>
                </div>
            </div>
            <div class="card-body p-0">
                <div class="p-3">
                    <?php echo DataTablesHelper::table(
                        "projectpress-global-fields-table",
                        [
                            [
                                "field" => "name", 
                                "title" => __("Field Name", "projectpress"), 
                                "escape" => false, 
                                "defaultContent" => ""
                            ],
                            [
                                "field" => "key", 
                                "title" => __("Key", "projectpress"), 
                                "escape" => false, 
                                "defaultContent" => ""
                            ],
                            [
                                "field" => "type", 
                                "title" => __("Field Type", "projectpress"), 
                                "escape" => false, 
                                "defaultContent" => ""
                            ],
                            [
                                "field" => "enabled", 
                                "title" => __("Enabled", "projectpress"), 
                                "escape" => false, 
                                "defaultContent" => ""
                            ],
                            [
                                "field" => "actions", 
                                "title" => __("Actions", "projectpress"), 
                                "escape" => false, 
                                "searchable" => false, 
                                "orderable" => false, 
                                "className" => "text-end", 
                                "defaultContent" => ""
                            ],
                        ],
                        $rows,
                        [
                            "class" => "table align-middle mb-0", 
                            "pageLength" => 25, 
                            "responsive" => true
                        ],
                    ); ?>
                </div>
            </div>
        </div>
        <?php
        $this->render_field_modal(null);
        foreach ($fields as $field) {
            $this->render_field_modal($field);
        }
        $this->render_delete_modal();
    }
    /**
     * Generate the action buttons for a field.
     *
     * @param array $field The field data.
     * @return string The HTML for the action buttons.
     * @since 1.0.0
     */
    private function field_actions(array $field): string {
        $field_id = (int) $field["id"];
        $actions =
            '<div class="btn-group" role="group" aria-label="' . esc_attr__("Field actions", "projectpress") . '">' .
            FormFieldHelper::button(
                FAHelper::icon("pen-to-square"),
                [
                    "type" => "button",
                    "class" => "btn btn-outline-primary btn-sm",
                    "raw" => true,
                    "title" => __("Edit", "projectpress"),
                    "data-bs-toggle" => "modal",
                    "data-bs-target" => "#projectpress-field-edit-modal-" . $field_id,
                ],
            ) .
            FormFieldHelper::button(
                FAHelper::icon("trash"),
                [
                    "type" => "button",
                    "class" => "btn btn-outline-danger btn-sm",
                    "raw" => true,
                    "title" => __("Delete", "projectpress"),
                    "data-bs-toggle" => "modal",
                    "data-bs-target" => "#projectpress-field-delete-modal",
                    "data-field-id" => (string) $field_id,
                    "data-field-name" => (string) $field["field_name"],
                ],
            ) .
            "</div>";
        return $actions;
    }
    /**
     * Render the modal for creating or editing a field.
     *
     * @param array|null $field The field data, or null for creating a new field.
     * @return void
     * @since 1.0.0
     */
    private function render_field_modal(?array $field): void {
        $field_id = $field ? (int) $field["id"] : 0;
        $modal_id = $field ? "projectpress-field-edit-modal-" . $field_id : "projectpress-field-create-modal";
        $title_id = $modal_id . "-title";
        $type_options = [];
        foreach (ProjectFieldService::types() as $type) {
            $type_options[$type] = $this->humanise_type($type);
        }
        $configuration = $field ? json_decode((string) ($field["configuration"] ?? ""), true) : [];
        if (!is_array($configuration)) {
            $configuration = [];
        }
        $configured_options = $configuration["options"] ?? [];
        if (is_array($configured_options)) {
            $option_lines = [];
            foreach ($configured_options as $option_value => $option_label) {
                $option_lines[] = (string) $option_value . ":" . (string) $option_label;
            }
            $options_text = implode("\n", $option_lines);
        } else {
            $options_text = "";
        }
        ?>
        <div class="modal fade" id="<?php echo esc_attr($modal_id); ?>" tabindex="-1" aria-labelledby="<?php echo esc_attr($title_id); ?>" aria-hidden="true">
            <div class="modal-dialog modal-lg modal-dialog-centered">
                <div class="modal-content">
                    <form method="post" action="<?php echo esc_url(admin_url("admin-post.php")); ?>">
                        <?php echo FormFieldHelper::input("action", "projectpress_field_save", ["type" => "hidden"]); ?>
                        <?php echo FormFieldHelper::input("field_id", (string) $field_id, ["type" => "hidden"]); ?>
                        <?php wp_nonce_field("projectpress_field_save"); ?>
                        <div class="modal-header">
                            <h5 class="modal-title" id="<?php echo esc_attr($title_id); ?>">
                                <?php echo $field ? esc_html__("Edit Field", "projectpress") : esc_html__("Add New Field", "projectpress"); ?>
                            </h5>
                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="<?php esc_attr_e("Close", "projectpress"); ?>"></button>
                        </div>
                        <div class="modal-body">
                            <table class="form-table table align-middle mb-0" role="presentation">
                                <tbody>
                                    <tr>
                                        <th scope="row">
                                            <?php echo FormFieldHelper::label(
                                                $modal_id . "-name", 
                                                __("Field Name", "projectpress")
                                            ); ?>
                                        </th>
                                        <td>
                                            <?php echo FormFieldHelper::text_input(
                                                "name", 
                                                $field["field_name"] ?? "", 
                                                [
                                                    "id" => $modal_id . "-name", 
                                                    "class" => "w-100", 
                                                    "required" => true
                                                ]
                                            ); ?>
                                        </td>
                                    </tr>
                                    <tr>
                                        <th scope="row">
                                            <?php echo FormFieldHelper::label(
                                                $modal_id . "-key", 
                                                __("Field Key", "projectpress")
                                            ); ?>
                                        </th>
                                        <td>
                                            <?php echo FormFieldHelper::text_input(
                                                "key", 
                                                $field["field_key"] ?? "", 
                                                [
                                                    "id" => $modal_id . "-key", 
                                                    "class" => "w-100", 
                                                    "required" => true
                                                ]
                                            ); ?>
                                        </td>
                                    </tr>
                                    <tr>
                                        <th scope="row">
                                            <?php echo FormFieldHelper::label(
                                                $modal_id . "-description", 
                                                __("Description", "projectpress")
                                            ); ?>
                                        </th>
                                        <td>
                                            <?php echo FormFieldHelper::textarea(
                                                "description", 
                                                $field["field_description"] ?? "", 
                                                [
                                                    "id" => $modal_id . "-description", 
                                                    "class" => "w-100", 
                                                    "rows" => 3
                                                ]
                                            ); ?>
                                        </td>
                                    </tr>
                                    <tr>
                                        <th scope="row">
                                            <?php echo FormFieldHelper::label(
                                                $modal_id . "-type",
                                                __("Field Type", "projectpress")
                                            ); ?>
                                        </th>
                                        <td>
                                            <?php echo FormFieldHelper::bootstrap_select(
                                                "type", 
                                                [
                                                    "id" => $modal_id . "-type", 
                                                    "data" => $type_options, 
                                                    "selected" => $field["field_type"] ?? "text", 
                                                    "live_search" => true, 
                                                    "width" => "100%"
                                                ]
                                            ); ?>
                                        </td>
                                    </tr>
                                    <tr>
                                        <th scope="row"><?php esc_html_e("Options", "projectpress"); ?></th>
                                        <td class="d-flex flex-wrap gap-4">
                                            <?php echo FormFieldHelper::checkbox("required", "1", __("Required", "projectpress"), ["id" => $modal_id . "-required", "checked" => !empty($field["is_required"])]); ?>
                                            <?php echo FormFieldHelper::switch("enabled", "1", __("Enabled", "projectpress"), ["id" => $modal_id . "-enabled", "checked" => $field ? !empty($field["is_enabled"]) : true]); ?>
                                        </td>
                                    </tr>
                                    <tr
                                        id="<?php echo esc_attr($modal_id); ?>-options-row"
                                        data-field-options-row
                                        class="d-none"
                                    >
                                        <th scope="row">
                                            <?php echo FormFieldHelper::label($modal_id . "-options", __("Field Options", "projectpress")); ?>
                                        </th>
                                        <td>
                                            <?php echo FormFieldHelper::textarea(
                                                "options",
                                                $options_text,
                                                [
                                                    "id" => $modal_id . "-options",
                                                    "class" => "w-100",
                                                    "rows" => 6,
                                                ],
                                            ); ?>
                                            <small class="text-secondary"><?php esc_html_e("Enter one option per line as value:Label. If no value is supplied, the label is used as the value.", "projectpress"); ?></small>
                                        </td>
                                    </tr>
                                    <tr>
                                        <th scope="row"><?php echo FormFieldHelper::label($modal_id . "-sort-order", __("Sort Order", "projectpress")); ?></th>
                                        <td><?php echo FormFieldHelper::input("sort_order", (string) ($field["sort_order"] ?? 0), ["id" => $modal_id . "-sort-order", "type" => "number", "min" => 0, "step" => 1, "class" => "w-100"]); ?></td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                        <div class="modal-footer">
                            <?php echo FormFieldHelper::button(__("Cancel", "projectpress"), ["type" => "button", "class" => "btn btn-outline-secondary", "data-bs-dismiss" => "modal"]); ?>
                            <?php echo FormFieldHelper::button($field ? __("Update Field", "projectpress") : __("Create Field", "projectpress"), ["type" => "submit", "class" => "btn btn-primary"]); ?>
                        </div>
                    </form>
                </div>
            </div>
        </div>
        <?php
    }
    /**
     * Render the modal for deleting a field.
     *
     * @return void
     * @since 1.0.0
     */
    private function render_delete_modal(): void {
        ?>
        <div class="modal fade" id="projectpress-field-delete-modal" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content">
                    <form method="post" action="<?php echo esc_url(admin_url("admin-post.php")); ?>">
                        <?php echo FormFieldHelper::input("action", "projectpress_field_delete", ["type" => "hidden"]); ?>
                        <?php echo FormFieldHelper::input("field_id", "0", ["type" => "hidden", "attributes" => ["data-field-id" => ""]]); ?>
                        <?php wp_nonce_field("projectpress_field_delete"); ?>
                        <div class="modal-header">
                            <h5 class="modal-title"><?php esc_html_e("Delete Global Field", "projectpress"); ?></h5>
                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="<?php esc_attr_e("Close", "projectpress"); ?>"></button>
                        </div>
                        <div class="modal-body">
                            <p><?php esc_html_e("This field and all saved project values for it will be permanently deleted.", "projectpress"); ?></p>
                            <p class="mb-0"><strong data-field-name></strong></p>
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
    /**
     * Handle saving a field.
     *
     * @return void
     * @since 1.0.0
     */
    public function handle_save(): void {
        check_admin_referer("projectpress_field_save");
        $field_id = RequestHelper::integer($_POST, "field_id", 0);
        $configuration = [];
        $existing = $field_id > 0 ? $this->repository->find($field_id) : null;
        if ($existing) {
            $saved_configuration = json_decode((string) ($existing["configuration"] ?? ""), true);
            $configuration = is_array($saved_configuration) ? $saved_configuration : [];
        }
        $option_lines = preg_split('/\R/', SanitizationHelper::textarea(RequestHelper::text($_POST, "options", "")));
        $configuration["options"] = [];
        foreach (is_array($option_lines) ? $option_lines : [] as $option_line) {
            $option_line = trim($option_line);
            if ("" === $option_line) {
                continue;
            }
            $parts = explode(":", $option_line, 2);
            $option_value = sanitize_key(trim($parts[0]));
            $option_label = sanitize_text_field(trim(count($parts) === 2 ? $parts[1] : $parts[0]));
            if ("" === $option_label) {
                continue;
            }
            if ("" === $option_value) {
                $option_value = sanitize_key($option_label);
            }
            $configuration["options"][$option_value] = $option_label;
        }
        $input = [
            "name" => RequestHelper::text($_POST, "name", ""),
            "key" => RequestHelper::key($_POST, "key", ""),
            "description" => RequestHelper::text($_POST, "description", ""),
            "type" => RequestHelper::key($_POST, "type", "text"),
            "required" => RequestHelper::boolean($_POST, "required", false),
            "enabled" => RequestHelper::boolean($_POST, "enabled", false),
            "sort_order" => RequestHelper::integer($_POST, "sort_order", 0),
            "configuration" => $configuration,
        ];
        $result = $field_id > 0 ? $this->service->update($field_id, $input) : $this->service->create($input);
        $url = admin_url("admin.php?page=projectpress&group=project-manager&tab=fields");
        $url = is_wp_error($result)
            ? add_query_arg("field_error", rawurlencode($result->get_error_message()), $url)
            : add_query_arg("field_saved", "1", $url);
        wp_safe_redirect($url);
        exit;
    }

    /**
     * Handle deleting a field.
     *
     * @return void
     * @since 1.0.0
     */
    public function handle_delete(): void {
        check_admin_referer("projectpress_field_delete");
        $field_id = RequestHelper::integer($_POST, "field_id", 0);
        $result = $field_id > 0
            ? $this->service->delete($field_id)
            : new \WP_Error("projectpress_field_not_found", __("The global field was not found.", "projectpress"));
        $url = admin_url("admin.php?page=projectpress&group=project-manager&tab=fields");
        $url = is_wp_error($result)
            ? add_query_arg("field_error", rawurlencode($result->get_error_message()), $url)
            : add_query_arg("field_deleted", "1", $url);
        wp_safe_redirect($url);
        exit;
    }
    /**
     * Humanise the field type for display purposes.
     *
     * @param string $type The field type.
     * @return string The humanised field type.
     * @since 1.0.0
     */
    private function humanise_type(string $type): string {
        return ucwords(str_replace("_", " ", $type));
    }
}
