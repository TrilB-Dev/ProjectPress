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
			$colour = self::canonical_colour($taxonomy, $slug);
		}
		$background = self::hex_alpha($colour, 12);
		$border = self::hex_alpha($colour, 28);
		return '<span class="badge pp-classification-badge" data-pp-classification="' . esc_attr($taxonomy) . '" data-pp-value="' . esc_attr($slug) . '" data-pp-colour="' . esc_attr($colour) . '" style="--pp-badge-colour:' . esc_attr($colour) . ';background-color:' . esc_attr($background) . ';border-color:' . esc_attr($border) . ';color:' . esc_attr($colour) . ';">'
			. esc_html($label)
			. '</span>';
	}

	private static function rgba(string $hex_colour, float $alpha): string {
		return self::hex_alpha($hex_colour, (int) round($alpha * 100));
	}

	private static function hex_alpha(string $hex_colour, int $opacity_percent): string {
		$hex = ltrim(sanitize_hex_color($hex_colour) ?: "#6c757d", "#");
		if (3 === strlen($hex)) {
			$hex = $hex[0] . $hex[0] . $hex[1] . $hex[1] . $hex[2] . $hex[2];
		}
		$opacity = max(0, min(100, $opacity_percent));
		$alpha = (int) round((255 * $opacity) / 100);
		return "#" . strtolower($hex) . str_pad(strtoupper(dechex($alpha)), 2, "0", STR_PAD_LEFT);
	}

	private static function canonical_colour(string $taxonomy, string $slug): string {
		$slug = strtolower(preg_replace("/[^a-z0-9]+/", "_", $slug) ?: "");
		$status_colours = [
			"planning" => "#64748b",
			"pending" => "#b45309",
			"active" => "#2563eb",
			"on_hold" => "#c2410c",
			"in_review" => "#7c3aed",
			"completed" => "#15803d",
			"cancelled" => "#475569",
			"archived" => "#475569",
			"todo" => "#64748b",
			"in_progress" => "#2563eb",
			"blocked" => "#dc2626",
			"done" => "#15803d",
			"planned" => "#64748b",
			"draft" => "#64748b",
			"approved" => "#15803d",
			"rejected" => "#dc2626",
			"backlog" => "#64748b",
			"ready" => "#0f766e",
			"open" => "#2563eb",
			"monitoring" => "#b45309",
			"mitigated" => "#15803d",
			"resolved" => "#15803d",
			"closed" => "#475569",
		];
		$priority_colours = [
			"low" => "#475569",
			"normal" => "#2563eb",
			"high" => "#b45309",
			"urgent" => "#dc2626",
		];
		if ("pp_status" === $taxonomy) {
			return $status_colours[$slug] ?? "#6c757d";
		}
		if ("pp_priority" === $taxonomy) {
			return $priority_colours[$slug] ?? "#6c757d";
		}
		return "#6c757d";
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
