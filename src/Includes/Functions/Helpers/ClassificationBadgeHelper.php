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
		$taxonomy = sanitize_key($taxonomy);
		$term = get_term_by("slug", $slug, $taxonomy);
		if (!$term instanceof \WP_Term) {
			$term = get_term_by("slug", str_replace("_", "-", $slug), $taxonomy);
		}
		if (!$term instanceof \WP_Term) {
			$name = ucwords(str_replace("_", " ", $slug));
			$term = get_term_by("name", $name, $taxonomy);
		}
		$label = $term instanceof \WP_Term
			? $term->name
			: ($fallback !== "" ? $fallback : ucwords(str_replace("_", " ", $slug)));
		$colour = $term instanceof \WP_Term
			? sanitize_hex_color((string) get_term_meta($term->term_id, "_pp_colour", true))
			: "";
		if ("" === $colour) {
			$colour = "#6c757d";
		}
		$background = self::rgba($colour, 0.12);
		$border = self::rgba($colour, 0.28);
		return '<span class="badge pp-classification-badge" style="--pp-badge-colour:' . esc_attr($colour) . ';background-color:' . esc_attr($background) . ';border-color:' . esc_attr($border) . ';color:' . esc_attr($colour) . ';">'
			. esc_html($label)
			. '</span>';
	}

	private static function rgba(string $hex_colour, float $alpha): string {
		$hex = ltrim(sanitize_hex_color($hex_colour) ?: "#6c757d", "#");
		if (3 === strlen($hex)) {
			$hex = $hex[0] . $hex[0] . $hex[1] . $hex[1] . $hex[2] . $hex[2];
		}
		$rgb = sscanf($hex, "%02x%02x%02x");
		if (!is_array($rgb) || 3 !== count($rgb)) {
			return "rgba(108,117,125," . $alpha . ")";
		}
		return "rgba(" . absint($rgb[0]) . "," . absint($rgb[1]) . "," . absint($rgb[2]) . "," . $alpha . ")";
	}
}
