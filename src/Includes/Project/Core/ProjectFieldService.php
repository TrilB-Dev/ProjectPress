<?php
/**
 * Project field validation and mutation service.
 *
 * @package ProjectPress\Includes\Project\Core
 * @since 1.0.0
 */

namespace ProjectPress\Includes\Project\Core;

use ProjectPress\Includes\Functions\Helpers\PermissionHelper;
use WP_Error;

if (!defined("ABSPATH")) {
    exit();
}

/**
 * Applies global project field and project value rules.
 *
 * @since 1.0.0
 */
final class ProjectFieldService {
    /**
     * Project field repository.
     *
     * @var ProjectFieldRepository
     * @since 1.0.0
     */
    private ProjectFieldRepository $repository;
    /**
     * Project repository.
     *
     * @var ProjectRepository
     * @since 1.0.0
     */
    private ProjectRepository $projects;
    /**
     * Project permissions.
     *
     * @var ProjectPermissions
     * @since 1.0.0
     */
    private ProjectPermissions $permissions;

    /**
     * Initialise the field service.
     *
     * @param ProjectFieldRepository $repository Field repository.
     * @param ProjectRepository      $projects Project repository.
     * @param ProjectPermissions     $permissions Project permissions.
     * @since 1.0.0
     */
    public function __construct(
        ProjectFieldRepository $repository,
        ProjectRepository $projects,
        ProjectPermissions $permissions,
    ) {
        /*
         * Initialise the repository.
         *
         * @since 1.0.0
         */
        $this->repository = $repository;
        /*
         * Initialise the project repository.
         *
         * @since 1.0.0
         */
        $this->projects = $projects;
        /*
         * Initialise the project permissions.
         *
         * @since 1.0.0
         */
        $this->permissions = $permissions;
    }

    /**
     * Returns the allowed field types.
     *
     * @return array
     * @since 1.0.0
     */
    public static function types(): array {
        return [
            "text",
            "textarea",
            "number",
            "color",
            "date",
            "time",
            "datetime",
            "switch",
            "checkbox",
            "radio",
            "select",
            "multi_select",
            "user_select",
            "url",
            "email",
        ];
    }

    /**
     * Creates a new global project field.
     *
     * @param array $input
     * @return array|WP_Error
     * @since 1.0.0
     */
    public function create(array $input) {
        if (!$this->can_manage()) {
            return new WP_Error(
                "projectpress_fields_forbidden",
                __("You do not have permission to manage global fields.", "projectpress"),
            );
        }
        $name = sanitize_text_field($input["name"] ?? "");
        $key = sanitize_key($input["key"] ?? $name);
        $type = sanitize_key($input["type"] ?? "text");
        if ("" === $name || "" === $key) {
            return new WP_Error(
                "projectpress_field_required",
                __("A field name and key are required.", "projectpress"),
            );
        }
        if (!in_array($type, self::types(), true)) {
            return new WP_Error("projectpress_field_type_invalid", __("The field type is invalid.", "projectpress"));
        }
        $now = current_time("mysql", true);
        $id = $this->repository->create([
            "field_key" => $key,
            "field_name" => $name,
            "field_description" => sanitize_textarea_field($input["description"] ?? ""),
            "field_type" => $type,
            "configuration" => wp_json_encode(is_array($input["configuration"] ?? null) ? $input["configuration"] : []),
            "is_required" => empty($input["required"]) ? 0 : 1,
            "is_enabled" => array_key_exists("enabled", $input) ? (empty($input["enabled"]) ? 0 : 1) : 1,
            "sort_order" => absint($input["sort_order"] ?? 0),
            "created_by" => get_current_user_id(),
            "created_at" => $now,
            "updated_by" => get_current_user_id(),
            "updated_at" => $now,
        ]);
        return false === $id
            ? new WP_Error(
                "projectpress_field_create_failed",
                __("The global field could not be created.", "projectpress"),
            )
            : $this->repository->find((int) $id);
    }

    /**
     * Updates an existing global project field.
     *
     * @param int $id Field ID.
     * @param array $input Field input.
     * @return array|WP_Error
     * @since 1.0.0
     */
    public function update(int $id, array $input) {
        if (!$this->can_manage()) {
            return new WP_Error(
                "projectpress_fields_forbidden",
                __("You do not have permission to manage global fields.", "projectpress"),
            );
        }
        $field = $this->repository->find(absint($id));
        if (!$field) {
            return new WP_Error("projectpress_field_not_found", __("The global field was not found.", "projectpress"));
        }
        $name = sanitize_text_field($input["name"] ?? "");
        $key = sanitize_key($input["key"] ?? $name);
        $type = sanitize_key($input["type"] ?? "text");
        if ("" === $name || "" === $key) {
            return new WP_Error(
                "projectpress_field_required",
                __("A field name and key are required.", "projectpress"),
            );
        }
        if (!in_array($type, self::types(), true)) {
            return new WP_Error("projectpress_field_type_invalid", __("The field type is invalid.", "projectpress"));
        }
        $updated = $this->repository->update(absint($id), [
            "field_key" => $key,
            "field_name" => $name,
            "field_description" => sanitize_textarea_field($input["description"] ?? ""),
            "field_type" => $type,
            "configuration" => wp_json_encode(is_array($input["configuration"] ?? null) ? $input["configuration"] : []),
            "is_required" => empty($input["required"]) ? 0 : 1,
            "is_enabled" => array_key_exists("enabled", $input) ? (empty($input["enabled"]) ? 0 : 1) : 1,
            "sort_order" => absint($input["sort_order"] ?? 0),
            "updated_by" => get_current_user_id(),
            "updated_at" => current_time("mysql", true),
        ]);
        if (!$updated) {
            return new WP_Error(
                "projectpress_field_update_failed",
                __("The global field could not be updated.", "projectpress"),
            );
        }
        do_action("projectpress_project_field_updated", absint($id));
        return $this->repository->find(absint($id));
    }

    /**
     * Deletes a global project field.
     *
     * @param int $id Field ID.
     * @return bool|WP_Error
     * @since 1.0.0
     */
    public function delete(int $id) {
        if (!$this->can_manage()) {
            return new WP_Error(
                "projectpress_fields_forbidden",
                __("You do not have permission to manage global fields.", "projectpress"),
            );
        }
        if (!$this->repository->find(absint($id))) {
            return new WP_Error("projectpress_field_not_found", __("The global field was not found.", "projectpress"));
        }
        if (!$this->repository->delete(absint($id))) {
            return new WP_Error(
                "projectpress_field_delete_failed",
                __("The global field could not be deleted.", "projectpress"),
            );
        }
        do_action("projectpress_project_field_deleted", absint($id));
        return true;
    }

    /**
     * Saves the values of all global fields for a given project.
     *
     * @param int $project_id
     * @param array $values
     * @return bool|WP_Error
     * @since 1.0.0
     */
    public function save_project_values(int $project_id, array $values) {
        $project = $this->projects->find($project_id);
        if (!$project) {
            return new WP_Error("projectpress_project_not_found", __("Project not found.", "projectpress"));
        }
        if (!$this->permissions->can_edit($project)) {
            return new WP_Error(
                "projectpress_fields_project_forbidden",
                __("You do not have permission to edit this project.", "projectpress"),
            );
        }
        foreach ($this->repository->all(true) as $field) {
            $id = (int) $field["id"];
            $raw = $values[$id] ?? null;
            $normalised = $this->normalise_value($field, $raw);
            if (is_wp_error($normalised)) {
                return $normalised;
            }
            if (null === $normalised) {
                $this->repository->delete_value($project_id, $id);
                continue;
            }
            if (!$this->repository->save_value($project_id, $id, $normalised)) {
                return new WP_Error(
                    "projectpress_field_value_failed",
                    __("A project field value could not be saved.", "projectpress"),
                );
            }
        }
        do_action("projectpress_project_fields_saved", $project_id);
        return true;
    }

    /**
     * Displays the value of a specific field for a given project.
     *
     * @param array $field
     * @param array|null $row
     * @return string
     * @since 1.0.0
     */
    public function display_value(array $field, ?array $row) {
        if (!$row) {
            return "";
        }
        $type = $field["field_type"];
        if (in_array($type, ["number", "switch", "checkbox", "user_select"], true)) {
            return (string) ($row["value_number"] ?? "");
        }
        if (in_array($type, ["date", "time", "datetime"], true)) {
            return (string) ($row["value_date"] ?? "");
        }
        if (in_array($type, ["textarea", "multi_select"], true)) {
            return (string) ($row["value_longtext"] ?? "");
        }
        return (string) ($row["value_text"] ?? "");
    }

    /**
     * Normalises a raw field value according to its type.
     *
     * @param array $field
     * @param mixed $raw
     * @return array|WP_Error|null
     * @since 1.0.0
     */
    private function normalise_value(array $field, $raw) {
        $type = (string) $field["field_type"];
        $required = !empty($field["is_required"]);
        if (null === $raw || "" === $raw || [] === $raw) {
            return $required
                ? new WP_Error(
                    "projectpress_field_value_required",
                    sprintf(__("A value is required for %s.", "projectpress"), $field["field_name"]),
                )
                : null;
        }
        switch ($type) {
            case "number":
                return is_numeric($raw)
                    ? ["value_number" => (float) $raw]
                    : new WP_Error(
                        "projectpress_field_number_invalid",
                        __("A numeric field contains an invalid value.", "projectpress"),
                    );
            case "switch":
            case "checkbox":
                return ["value_number" => empty($raw) ? 0 : 1];
            case "date":
            case "time":
            case "datetime":
                $time = strtotime((string) $raw);
                return false === $time
                    ? new WP_Error(
                        "projectpress_field_date_invalid",
                        __("A date field contains an invalid value.", "projectpress"),
                    )
                    : ["value_date" => "time" === $type
                        ? gmdate("H:i:s", $time)
                        : ("date" === $type ? gmdate("Y-m-d", $time) : gmdate("Y-m-d H:i:s", $time))];
            case "email":
                $value = sanitize_email((string) $raw);
                return is_email($value)
                    ? ["value_text" => $value]
                    : new WP_Error(
                        "projectpress_field_email_invalid",
                        __("An email field contains an invalid value.", "projectpress"),
                    );
            case "url":
                return ["value_text" => esc_url_raw((string) $raw)];
            case "user_select":
                $id = absint($raw);
                return $id > 0 && get_user_by("id", $id)
                    ? ["value_number" => $id]
                    : new WP_Error(
                        "projectpress_field_user_invalid",
                        __("A user field references an invalid user.", "projectpress"),
                    );
            case "textarea":
                return ["value_longtext" => sanitize_textarea_field((string) $raw)];
            case "multi_select":
                return [
                    "value_longtext" => wp_json_encode(array_values(array_map("sanitize_text_field", (array) $raw))),
                ];
            default:
                return ["value_text" => sanitize_text_field((string) $raw)];
        }
    }

    /**
     * Checks if the current user can manage project fields.
     *
     * @return bool
     * @since 1.0.0
     */
    private function can_manage(): bool {
        return PermissionHelper::can_any(["projectpress_fields_manage", "manage_options"]);
    }
}
