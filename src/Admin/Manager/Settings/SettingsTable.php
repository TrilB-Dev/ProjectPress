<?php
/**
 * Shared table presentation for global core settings.
 *
 * @package ProjectPress
 * @subpackage Admin\Settings
 */

namespace ProjectPress\Admin\Manager\Settings;

use ProjectPress\Includes\Functions\Helpers\FormFieldHelper;
use ProjectPress\Includes\Functions\Helpers\PermissionHelper;

if (!defined("ABSPATH")) {
    exit();
}

final class SettingsTable {
    /**
     * Render a global page using existing field helpers.
     *
     * @param string $group Owning settings group.
     * @param array  $values Current values.
     * @param array  $sections Section titles and field definitions.
     * @return void
     */
    public static function render(string $group, array $values, array $sections): void {
        $can_edit = PermissionHelper::can_any(["manage_options", "projectpress_settings_" . $group . "_edit"]);
        if ("access" === $group) {
            $can_edit = current_user_can("manage_options");
        }
        $editable = false;
        foreach ($sections as $fields) {
            foreach ($fields as $field) {
                $editable = $editable || empty($field["disabled"]);
            }
        }
        $can_save = $can_edit && $editable;
        $action = "projectpress_save_" . $group . "_settings";
        if ($can_save) {
            echo '<form method="post" action="' .
                esc_url(admin_url("admin-post.php")) .
                '" class="projectpress-settings-form">';
            echo FormFieldHelper::input("action", $action, ["type" => "hidden"]);
            wp_nonce_field($action);
        }
        foreach ($sections as $title => $fields) {
            echo '<section class="projectpress-settings-section mb-4">';
            echo '<h2 class="h5">' . esc_html($title) . "</h2>";
            echo '<table class="table projectpress-settings-table"><tbody>';
            foreach ($fields as $key => $field) {
                $id = "projectpress-" . $group . "-" . $key;
                $help_id = $id . "-description";
                $type = $field["type"] ?? "switch";
                $disabled = !$can_edit || !empty($field["disabled"]);
                $options = ["id" => $id, "disabled" => $disabled, "aria-describedby" => $help_id];
                $value = $values[$key] ?? "";
                $name = "projectpress_" . $group . "[" . $key . "]";
                echo '<tr role="row" class="d-flex flex-column flex-md-row"><th scope="row" role="rowheader" class="col-md-4 fw-normal">';
                echo FormFieldHelper::label("read" === $type ? "" : $id, $field["label"], [
                    "description" => $field["description"],
                    "description_id" => $help_id,
                    "tooltip" => $field["tooltip"],
                    "class" => "fw-semibold",
                ]);
                echo '</th><td role="cell" class="col-md-8">';
                switch ($type) {
                    case "text":
                        echo FormFieldHelper::text_input($name, (string) $value, $options);
                        break;
                    case "textarea":
                        echo FormFieldHelper::textarea($name, (string) $value, array_merge($options, ["rows" => 3]));
                        break;
                    case "number":
                        echo FormFieldHelper::input(
                            $name,
                            (string) $value,
                            array_merge($options, ["type" => "number", "min" => 1, "max" => 100, "step" => 1]),
                        );
                        break;
                    case "select":
                        $choices = $field["options"];
                        if (!array_key_exists((string) $value, $choices)) {
                            echo '<p class="text-danger" role="alert">' .
                                esc_html__(
                                    "The stored value is invalid. Select an allowed value before saving.",
                                    "projectpress",
                                ) .
                                "</p>";
                            $choices = ["" => __("Select a value", "projectpress")] + $choices;
                            $value = "";
                        }
                        echo FormFieldHelper::select($name, $choices, $value, $options);
                        break;
                    case "roles":
                        echo FormFieldHelper::select(
                            $name . "[]",
                            $field["options"],
                            (array) $value,
                            array_merge($options, ["multiple" => true, "size" => min(6, count($field["options"]))]),
                        );
                        break;
                    case "read":
                        echo '<span id="' . esc_attr($id) . '">' . esc_html($field["value"]) . "</span>";
                        break;
                    default:
                        echo FormFieldHelper::switch(
                            $name,
                            "1",
                            __("Enabled", "projectpress"),
                            array_merge($options, ["checked" => !empty($value)]),
                        );
                        break;
                }
                echo "</td></tr>";
            }
            echo "</tbody></table></section>";
        }
        if ($can_save) {
            echo FormFieldHelper::button(__("Save Settings", "projectpress"), [
                "type" => "submit",
                "class" => "btn-primary",
            ]);
            echo "</form>";
        }
    }
}
