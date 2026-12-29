<?php
/**
 * ProjectPress classification badge rendering.
 *
 * @package ProjectPress\Includes\Functions\Helpers
 * @since 1.0.0
 */

namespace ProjectPress\Includes\Functions\Helpers;

if (!defined("ABSPATH")) {
	exit();
}

final class ClassificationBadgeHelper {
	public static function render(string $taxonomy, string $slug, string $fallback = ""): string {
		$slug = sanitize_key($slug);
		$term = get_term_by("slug", $slug, sanitize_key($taxonomy));
		$label = $term instanceof \WP_Term
			? $term->name
			: ($fallback !== "" ? $fallback : ucwords(str_replace("_", " ", $slug)));
		$colour = $term instanceof \WP_Term
			? sanitize_hex_color((string) get_term_meta($term->term_id, "_pp_colour", true))
			: "";
		if ("" === $colour) {
			$colour = "#6c757d";
		}
		$text_colour = self::text_colour($colour);
		return '<span class="badge" style="background-color:' . esc_attr($colour) . ';color:' . esc_attr($text_colour) . ';">'
			. esc_html($label)
			. '</span>';
	}

	private static function text_colour(string $hex_colour): string {
		$hex = ltrim(sanitize_hex_color($hex_colour) ?: "#6c757d", "#");
		if (3 === strlen($hex)) {
			$hex = $hex[0] . $hex[0] . $hex[1] . $hex[1] . $hex[2] . $hex[2];
		}
		$rgb = sscanf($hex, "%02x%02x%02x");
		if (!is_array($rgb) || 3 !== count($rgb)) {
			return "#fff";
		}
		$brightness = (($rgb[0] * 299) + ($rgb[1] * 587) + ($rgb[2] * 114)) / 1000;
		return $brightness >= 150 ? "#212529" : "#fff";
	}
}
