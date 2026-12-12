<?php

/**
 * Business services for ProjectPress quality records.
 *
 * @package ProjectPress\Includes\Project\Quality
 * @since 1.0.0
 */

namespace ProjectPress\Includes\Project\Quality;

use ProjectPress\Includes\Project\Core\ProjectPermissions;
use ProjectPress\Includes\Project\Core\ProjectRepository;
use ProjectPress\Includes\Project\Core\ProjectClassificationRegistry;
use WP_Error;

if (!defined("ABSPATH")) {
    exit();
}
/**
 * Quality Service domain component.
 *
 * @since 1.0.0
 */
final class QualityService {
    /**
     * Type.
     *
     * @var string
     * @since 1.0.0
     */
    private string $type;
    /**
     * Records.
     *
     * @var QualityRepository
     * @since 1.0.0
     */
    private QualityRepository $records;
    /**
     * Projects.
     *
     * @var ProjectRepository
     * @since 1.0.0
     */
    private ProjectRepository $projects;
    /**
     * Permissions.
     *
     * @var ProjectPermissions
     * @since 1.0.0
     */
    private ProjectPermissions $permissions;
    /**
     * Construct.
     *
     * @param string $type Type.
     * @param QualityRepository $records Records.
     * @param ProjectRepository $projects Projects.
     * @param ProjectPermissions $permissions Permissions.
     * @return void
     * @since 1.0.0
     */
    public function __construct(
        string $type,
        QualityRepository $records,
        ProjectRepository $projects,
        ProjectPermissions $permissions,
    ) {
        $this->type = $type;
        $this->records = $records;
        $this->projects = $projects;
        $this->permissions = $permissions;
    }
    /**
     * Create.
     *
     * @param int $id Id.
     * @param array $input Input.
     * @return mixed
     * @since 1.0.0
     */
    public function create(int $id, array $input) {
        $project = $this->projects->find($id);
        if (!$project) {
            return new WP_Error("projectpress_project_not_found", __("Project not found.", "projectpress"));
        }
        if (!$this->permissions->can_edit($project)) {
            return new WP_Error(
                "projectpress_quality_forbidden",
                __("You cannot change quality records for this project.", "projectpress"),
            );
        }
        $data = $this->validate($input);
        return is_wp_error($data) ? $data : $this->records->create($id, $data);
    }
    /**
     * Update.
     *
     * @param mixed $record Record.
     * @param array $input Input.
     * @return mixed
     * @since 1.0.0
     */
    public function update($record, array $input) {
        $project = $this->projects->find($record->get_project_id());
        if (!$project || !$this->permissions->can_edit($project)) {
            return new WP_Error(
                "projectpress_quality_forbidden",
                __("You cannot change quality records for this project.", "projectpress"),
            );
        }
        $data = $this->validate($input);
        if (is_wp_error($data)) {
            return $data;
        }
        return $this->records->update($record, $data) ? $this->records->find($record->get_id()) : false;
    }
    /**
     * Delete.
     *
     * @param mixed $record Record.
     * @return mixed
     * @since 1.0.0
     */
    public function delete($record) {
        $project = $this->projects->find($record->get_project_id());
        if (!$project || !$this->permissions->can_edit($project)) {
            return new WP_Error(
                "projectpress_quality_forbidden",
                __("You cannot change quality records for this project.", "projectpress"),
            );
        }
        return $this->records->delete($record);
    }
    /**
     * Validate.
     *
     * @param array $input Input.
     * @return mixed
     * @since 1.0.0
     */
    private function validate(array $input) {
        $title = sanitize_text_field((string) ($input["title"] ?? ""));
        if ("" === $title) {
            return new WP_Error("projectpress_quality_title_required", __("A title is required.", "projectpress"));
        }
        $status = sanitize_key((string) ($input["status"] ?? ("bug" === $this->type ? "open" : "pending")));
        $status_taxonomy = "bug" === $this->type ? "pp_status" : ("test_case" === $this->type ? "pp_status" : ("test_cycle" === $this->type ? "pp_status" : ""));
        $status_module = "bug" === $this->type ? "bug" : ("test_case" === $this->type ? "test_case" : ("test_cycle" === $this->type ? "test_cycle" : "quality"));
        $status_choices = "" !== $status_taxonomy ? ProjectClassificationRegistry::choices($status_taxonomy, $status_module) : [];
        if (!empty($status_choices) && !array_key_exists($status, $status_choices)) {
            return new WP_Error("projectpress_quality_status_invalid", __("The quality status is invalid.", "projectpress"));
        }
        $severity = sanitize_key((string) ($input["severity"] ?? "normal"));
        $severity_choices = "bug" === $this->type ? ProjectClassificationRegistry::choices("pp_bug_severity", "bug") : [];
        if (!empty($severity_choices) && !array_key_exists($severity, $severity_choices)) {
            return new WP_Error("projectpress_quality_severity_invalid", __("The quality severity is invalid.", "projectpress"));
        }
        return [
            "title" => $title,
            "description" => sanitize_textarea_field((string) ($input["description"] ?? "")),
            "status" => $status,
            "severity" => $severity,
            "target_type" => sanitize_key((string) ($input["target_type"] ?? "")),
            "target_id" => absint($input["target_id"] ?? 0),
        ];
    }
}
