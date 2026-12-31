<?php
/**
 * Project client value object.
 *
 * @package ProjectPress
 */
namespace ProjectPress\Includes\Project\Client;

use ProjectPress\Includes\Project\Core\ProjectRecord;
use ProjectPress\Includes\Settings\Settings;

if (!defined("ABSPATH")) {
    exit();
}

/**
 * Represents a ProjectPress client record.
 */
final class Client extends ProjectRecord {
    /**
     * Constructs a new Client object.
     *
     * @param array|int $data  Client data array or ID.
     * @param string    $name  Client's name (used if $data is an ID).
     * @param string    $email Client's email (used if $data is an ID).
     * @since 1.0.0
     */
    public function __construct(array|int $data = [], string $name = "", string $email = "") {
        if (is_int($data)) {
            $data = [
                "id" => $data,
                "orgname" => $name,
                "email" => $email,
            ];
        } else {
            unset($data["client_name"], $data["name"]);
        }
        parent::__construct($data);
    }
    /**
     * Gets the client's full name.
     *
     * @return string Client's full name.
     * @see get_first_name()
     * @see get_last_name()
     * @see get_organization_name()
     * @since 1.0.0
     */
    public function get_name(): string {
        $name = trim(implode(" ", array_filter([(string) $this->get("fname", ""), (string) $this->get("lname", "")])));
        return "" !== $name ? $name : (string) $this->get("orgname", "");
    }
    /**
     * Gets the client's first name.
     *
     * @return string Client's first name.
     * @since 1.0.0
     */
    public function get_first_name(): string {
        return sanitize_text_field((string) $this->get("fname", ""));
    }
    /**
     * Gets the client's last name.
     *
     * @return string Client's last name.
     * @since 1.0.0
     */
    public function get_last_name(): string {
        return sanitize_text_field((string) $this->get("lname", ""));
    }
    /**
     * Gets the client's organization name.
     *
     * @return string Client's organization name.
     * @since 1.0.0
     */
    public function get_organization_name(): string {
        return sanitize_text_field((string) $this->get("orgname", ""));
    }
    /**
     * Gets the client's address line 1.
     *
     * @return string Client's address line 1.
     * @since 1.0.0
     */
    public function get_address1(): string {
        return sanitize_text_field((string) $this->get("address1", ""));
    }
    /**
     * Gets the client's address line 2.
     *
     * @return string Client's address line 2.
     * @since 1.0.0
     */
    public function get_address2(): string {
        return sanitize_text_field((string) $this->get("address2", ""));
    }
    /**
     * Gets the client's town.
     *
     * @return string Client's town.
     * @since 1.0.0
     */
    public function get_town(): string {
        return sanitize_text_field((string) $this->get("town", ""));
    }
    /**
     * Gets the client's city.
     *
     * @return string Client's city.
     * @since 1.0.0
     */
    public function get_city(): string {
        return sanitize_text_field((string) $this->get("city", ""));
    }
    /**
     * Gets the client's county.
     *
     * @return string Client's county.
     * @since 1.0.0
     */
    public function get_county(): string {
        return sanitize_text_field((string) $this->get("county", ""));
    }
    /**
     * Gets the client's post code.
     *
     * @return string Client's post code.
     * @since 1.0.0
     */
    public function get_post_code(): string {
        return sanitize_text_field((string) $this->get("postcode", ""));
    }
    /**
     * Gets the client's country.
     *
     * @return string Client's country.
     * @since 1.0.0
     */
    public function get_country(): string {
        return sanitize_text_field((string) $this->get("country", ""));
    }
    /**
     * Gets the client's website URL.
     *
     * @return string Client's website URL.
     * @since 1.0.0
     */
    public function get_website(): string {
        return esc_url((string) $this->get("website", ""));
    }
    /**
     * Gets the client's email address.
     *
     * @return string Client's email address.
     * @since 1.0.0
     */
    public function get_email(): string {
        $email = trim((string) $this->get("email", ""));
        return function_exists("sanitize_email")
            ? sanitize_email($email)
            : (string) filter_var($email, FILTER_SANITIZE_EMAIL);
    }
    /**
     * Gets the client's status.
     *
     * @return string Client's status.
     * @since 1.0.0
     */
    public function get_status(): string {
        return sanitize_key((string) $this->get("status", "active"));
    }
    /**
     * Gets the client's type.
     *
     * @return string Client's type.
     * @since 1.0.0
     */
    public function get_type(): string {
        return sanitize_key((string) $this->get("type", "individual"));
    }
    /**
     * Gets the client's phone number.
     *
     * @return string Client's phone number.
     * @since 1.0.0
     */
    public function get_phone(): string {
        return sanitize_text_field((string) $this->get("phone", ""));
    }
    /**
     * Gets the client's phone country code.
     *
     * @return string Client's phone country code.
     * @since 1.0.0
     */
    public function get_phone_country_code(): string {
        return sanitize_text_field((string) $this->get("phone_country_code", ""));
    }
    /**
     * Gets the client's organisation name.
     *
     * @return string Client's organisation name.
     * @since 1.0.0
     */
    public function get_organisation(): string {
        return sanitize_text_field((string) $this->get("orgname", ""));
    }
    /**
     * Gets the client's currency.
     *
     * @return string Client's currency.
     * @since 1.0.0
     */
    public function get_currency(): string {
        $system_currency = strtoupper((string) (Settings::get_group("finance", [])["default_currency"] ?? "GBP"));
        return strtoupper(sanitize_text_field((string) $this->get("currency", $system_currency)));
    }
    /**
     * Gets the client's account number.
     *
     * @return string Client's account number.
     * @since 1.0.0
     */
    public function get_account_number(): string {
        return sanitize_text_field((string) $this->get("account_number", ""));
    }
    /**
     * Gets the client's tax number.
     *
     * @return string Client's tax number.
     * @since 1.0.0
     */
    public function get_tax_number(): string {
        return sanitize_text_field((string) $this->get("tax_number", ""));
    }
    /**
     * Gets the client's full address.
     *
     * @return string Client's full address.
     * @since 1.0.0
     */
    public function get_full_address(): string {
        $parts = [
            (string) $this->get("address1", ""),
            (string) $this->get("address2", ""),
            (string) $this->get("town", ""),
            (string) $this->get("city", ""),
            (string) $this->get("county", ""),
            (string) $this->get("postcode", ""),
            (string) $this->get("country", ""),
        ];
        return trim(implode("\n", array_filter(array_map("trim", $parts))));
    }
}
