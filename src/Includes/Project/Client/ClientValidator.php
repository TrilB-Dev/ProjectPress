<?php
/**
 * Project client validation.
 *
 * @package ProjectPress
 */
namespace ProjectPress\Includes\Project\Client;

use ProjectPress\Includes\Settings\Settings;
use WP_Error;

if (!defined("ABSPATH")) {
    exit();
}

final class ClientValidator {
    /**
     * Validates client input data.
     *
     * @param array $input Client input data.
     * @return array|WP_Error Sanitized client data or WP_Error on validation failure.
     * @since 1.0.0
     */
    public function validate(array $input): array|WP_Error {
        $fname = sanitize_text_field((string) ($input["fname"] ?? ""));
        $lname = sanitize_text_field((string) ($input["lname"] ?? ""));
        $organisation = sanitize_text_field((string) ($input["orgname"] ?? ""));
        $name = trim(implode(" ", array_filter([$fname, $lname])));
        $name = "" !== $name ? $name : $organisation;
        if ("" === $name) {
            return new WP_Error(
                "projectpress_client_name_required",
                __("A client name or organisation is required.", "projectpress"),
            );
        }

        $email = trim((string) ($input["email"] ?? ""));
        $email = function_exists("sanitize_email")
            ? sanitize_email($email)
            : (string) filter_var($email, FILTER_SANITIZE_EMAIL);
        $email_valid = function_exists("is_email")
            ? is_email($email)
            : false !== filter_var($email, FILTER_VALIDATE_EMAIL);
        if ("" !== $email && !$email_valid) {
            return new WP_Error(
                "projectpress_client_email_invalid",
                __("The client email address is invalid.", "projectpress"),
            );
        }

        $type = sanitize_key((string) ($input["type"] ?? "individual"));
        if (!in_array($type, ["individual", "organisation", "agency", "supplier", "partner", "internal"], true)) {
            $type = "individual";
        }
        $status = sanitize_key((string) ($input["status"] ?? "active"));
        if (!in_array($status, ["active", "inactive", "archived", "prospect"], true)) {
            $status = "active";
        }

        return [
            "fname" => $fname,
            "lname" => $lname,
            "type" => $type,
            "orgname" => $organisation,
            "email" => $email,
            "phone" => sanitize_text_field((string) ($input["phone"] ?? "")),
            "phone_country_code" => sanitize_text_field((string) ($input["phone_country_code"] ?? "")),
            "website" => esc_url_raw((string) ($input["website"] ?? "")),
            "tax_number" => sanitize_text_field((string) ($input["tax_number"] ?? "")),
            "account_number" => sanitize_text_field((string) ($input["account_number"] ?? "")),
            "currency" => strtoupper(sanitize_text_field((string) (
                $input["currency"] ??
                (Settings::get_group("finance", [])["default_currency"] ?? "GBP")
            ))),
            "address1" => sanitize_text_field((string) ($input["address1"] ?? "")),
            "address2" => sanitize_text_field((string) ($input["address2"] ?? "")),
            "town" => sanitize_text_field((string) ($input["town"] ?? "")),
            "city" => sanitize_text_field((string) ($input["city"] ?? "")),
            "county" => sanitize_text_field((string) ($input["county"] ?? "")),
            "postcode" => sanitize_text_field((string) ($input["postcode"] ?? "")),
            "country" => sanitize_text_field((string) ($input["country"] ?? "")),
            "status" => $status,
            "notes" => sanitize_textarea_field((string) ($input["notes"] ?? "")),
        ];
    }
}
