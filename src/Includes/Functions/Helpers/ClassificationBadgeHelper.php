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
		$term = self::resolve_term($taxonomy, $slug);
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

	private static function resolve_term(string $taxonomy, string $slug): ?\WP_Term {
		if (ctype_digit($slug)) {
			$term = get_term(absint($slug), $taxonomy);
			if ($term instanceof \WP_Term) {
				return $term;
			}
		}
		$candidates = array_values(array_unique([
			$slug,
			str_replace("_", "-", $slug),
			str_replace("-", "_", $slug),
			sanitize_title($slug),
		]));
		foreach ($candidates as $candidate) {
			$term = get_term_by("slug", $candidate, $taxonomy);
			if ($term instanceof \WP_Term) {
				return $term;
			}
		}
		$terms = get_terms([
			"taxonomy" => $taxonomy,
			"hide_empty" => false,
		]);
		if (is_wp_error($terms) || !is_array($terms)) {
			return null;
		}
		$normalized = strtolower(preg_replace("/[^a-z0-9]+/", "", $slug) ?: "");
		foreach ($terms as $term) {
			if (!($term instanceof \WP_Term)) {
				continue;
			}
			$comparisons = [
				$term->slug,
				$term->name,
			];
			foreach ($comparisons as $comparison) {
				$comparison_normalized = strtolower(preg_replace("/[^a-z0-9]+/", "", $comparison) ?: "");
				if ($normalized !== "" && $normalized === $comparison_normalized) {
					return $term;
				}
			}
		}
		return null;
	}
}
