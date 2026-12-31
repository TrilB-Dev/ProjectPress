<?php
/**
 * ProjectPress financial currency resolution.
 *
 * @package ProjectPress\Includes\Project\Financial
 * @since 1.0.0
 */

namespace ProjectPress\Includes\Project\Financial;

use ProjectPress\Includes\Project\Client\ClientRepository;
use ProjectPress\Includes\Settings\Settings;

if (!defined("ABSPATH")) {
	exit();
}

final class FinancialCurrency {
	public static function system(): string {
		$finance = Settings::get_group("finance", []);
		return self::normalize((string) ($finance["default_currency"] ?? "GBP"), "GBP");
	}

	public static function for_client(int $client_id): string {
		if ($client_id > 0) {
			$client = (new ClientRepository())->find($client_id);
			if ($client) {
				return self::normalize($client->get_currency(), self::system());
			}
		}
		return self::system();
	}

	public static function normalize(string $currency, string $fallback = ""): string {
		$currency = strtoupper(trim(sanitize_text_field($currency)));
		if (preg_match('/^[A-Z]{3}$/', $currency)) {
			return $currency;
		}
		$fallback = strtoupper(trim(sanitize_text_field($fallback)));
		if (preg_match('/^[A-Z]{3}$/', $fallback)) {
			return $fallback;
		}
		return self::system();
	}

	public static function invoice(int $invoice_id): string {
		$invoice = (new FinancialRepository())->find_invoice($invoice_id);
		return $invoice ? $invoice->get_currency() : self::system();
	}
}
