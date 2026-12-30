<?php
/**
 * Reusable modal wizard renderer.
 *
 * @package ProjectPress
 * @subpackage Includes\Functions\Helpers
 * @since 1.0.0
 */
//prettier-ignore
namespace ProjectPress\Includes\Functions\Helpers;

use ProjectPress\Assets\Assets;

if (!defined("ABSPATH")) {
	exit();
}

final class WizardHelper {
	/**
	 * Render the wizard modal.
	 *
	 * @param array $options The wizard options.
	 * @return void
	 * @since 1.0.0
	 */
	public static function render(array $options): void {
		$id = sanitize_html_class((string) ($options["id"] ?? ""));
		$sections = array_values((array) ($options["sections"] ?? []));
		if (!$id || !$sections) {
			return;
		}

		$mode = ($options["mode"] ?? "create") === "edit" ? "edit" : "create";
		$size = (string) ($options["size"] ?? "lg");
		if (!in_array($size, ["sm", "md", "lg", "xl"], true)) {
			$size = "lg";
		}
		$dialog_size = "md" === $size ? "" : "modal-" . $size;
		$title = (string) ($options["title"] ?? __("Wizard", "projectpress"));
		$action = (string) ($options["action"] ?? admin_url("admin-post.php"));
		$nonce_action = (string) ($options["nonce_action"] ?? "");
		if (!$nonce_action) {
			return;
		}
		?>
		<div class="modal fade pp-wizard" id="<?php echo esc_attr($id); ?>" tabindex="-1"
			aria-labelledby="<?php echo esc_attr($id . "-title"); ?>" aria-hidden="true"
			data-pp-wizard data-mode="<?php echo esc_attr($mode); ?>"<?php foreach ((array) ($options["attributes"] ?? []) as $attribute => $attribute_value): ?> <?php echo esc_attr((string) $attribute); ?><?php if ((string) $attribute_value !== ""): ?>="<?php echo esc_attr((string) $attribute_value); ?>"<?php endif; ?><?php endforeach; ?>>
			<div class="modal-dialog modal-dialog-centered modal-dialog-scrollable <?php echo esc_attr($dialog_size); ?>">
				<div class="modal-content">
					<form method="post" action="<?php echo esc_url($action); ?>" data-pp-wizard-form novalidate>
						<div class="modal-header">
							<div>
								<h2 class="modal-title fs-5" id="<?php echo esc_attr($id . "-title"); ?>"><?php echo esc_html($title); ?></h2>
								<?php if (!empty($options["description"])): ?>
									<p class="text-secondary small mb-0"><?php echo esc_html((string) $options["description"]); ?></p>
								<?php endif; ?>
							</div>
							<button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="<?php esc_attr_e("Close", "projectpress"); ?>"></button>
						</div>
						<nav class="pp-wizard-steps" aria-label="<?php esc_attr_e("Wizard steps", "projectpress"); ?>">
							<?php foreach ($sections as $index => $section): ?>
								<button type="button"
									class="pp-wizard-step<?php echo 0 === $index ? " is-active" : ""; ?>"
									data-wizard-go="<?php echo esc_attr((string) $index); ?>"
									aria-current="<?php echo 0 === $index ? "step" : "false"; ?>">
									<span class="pp-wizard-step-number"><?php echo esc_html((string) ($index + 1)); ?></span>
									<span class="pp-wizard-step-name"><?php echo esc_html((string) ($section["label"] ?? "Step " . ($index + 1))); ?></span>
								</button>
							<?php endforeach; ?>
						</nav>
						<div class="modal-body">
							<?php foreach ((array) ($options["hidden"] ?? []) as $name => $value): ?>
								<?php echo FormFieldHelper::input((string) $name, (string) $value, ["type" => "hidden"]); ?>
							<?php endforeach; ?>
							<?php wp_nonce_field($nonce_action); ?>
							<?php foreach ($sections as $index => $section): ?>
								<section data-wizard-panel="<?php echo esc_attr((string) $index); ?>" <?php echo 0 !== $index ? "hidden" : ""; ?>>
									<div class="row g-4">
										<div class="col-12 col-md-3">
											<div class="pp-wizard-intro">
												<?php if (!empty($section["icon"])): ?>
													<i class="<?php echo esc_attr((string) $section["icon"]); ?>" aria-hidden="true"></i>
												<?php endif; ?>
												<h3 class="h6 mt-2"><?php echo esc_html((string) ($section["label"] ?? "")); ?></h3>
												<p class="small mb-0"><?php echo esc_html((string) ($section["description"] ?? "")); ?></p>
											</div>
										</div>
										<div class="col-12 col-md-9">
											<div class="row g-3">
												<?php foreach ((array) ($section["fields"] ?? []) as $field): ?>
													<?php if (is_array($field)) self::field($id, $field); ?>
												<?php endforeach; ?>
											</div>
										</div>
									</div>
								</section>
							<?php endforeach; ?>
							<div class="alert alert-danger mt-3" data-wizard-error role="alert" aria-live="polite" hidden></div>
						</div>
						<div class="modal-footer gap-2">
							<?php echo FormFieldHelper::button(
								(string) ($options["cancel_label"] ?? __("Cancel", "projectpress")),
								[
									"type" => "button",
									"class" => "btn-outline-secondary me-auto",
									"data-bs-dismiss" => "modal",
								],
							); ?>
							<?php echo FormFieldHelper::button(
								__("Previous", "projectpress"),
								[
									"type" => "button",
									"class" => "btn-outline-secondary",
									"data-wizard-prev" => true,
									"hidden" => true,
								],
							); ?>
							<?php if ("edit" === $mode): ?>
								<?php echo FormFieldHelper::button(
									(string) ($options["save_exit_label"] ?? __("Save & Exit", "projectpress")),
									[
										"type" => "submit",
										"class" => "btn-outline-primary",
										"data-wizard-save-exit" => true,
									],
								); ?>
							<?php endif; ?>
							<?php echo FormFieldHelper::button(
								__("Next", "projectpress"),
								[
									"type" => "button",
									"class" => "btn-primary",
									"data-wizard-next" => true,
								],
							); ?>
							<?php echo FormFieldHelper::button(
								(string) ($options["submit_label"] ?? ("edit" === $mode ? __("Save Changes", "projectpress") : __("Create", "projectpress"))),
								[
									"type" => "submit",
									"class" => "btn-success",
									"data-wizard-submit" => true,
									"hidden" => true,
								],
							); ?>
						</div>
					</form>
				</div>
			</div>
		</div>
		<?php
	}
	/**
	 * Render a wizard field.
	 *
	 * @param string $wizard_id The wizard ID.
	 * @param array  $field     The field configuration.
	 * @return void
	 * @since 1.0.0
	 */
	private static function field(string $wizard_id, array $field): void {
		$name = (string) ($field["name"] ?? "");
		$type = (string) ($field["type"] ?? "text");
		if (!$name && "custom" !== $type) {
			return;
		}
		$col = (int) ($field["col"] ?? 12);
		if (!in_array($col, range(1, 12), true)) {
			$col = 12;
		}
		$config = (array) ($field["config"] ?? []);
		$config["id"] = $config["id"] ?? sanitize_html_class($wizard_id . "-" . $name);
		if (!empty($field["required"])) {
			$config["required"] = true;
		}
		$value = $field["value"] ?? "";
		?>
		<div class="col-12 col-md-<?php echo esc_attr((string) $col); ?>" data-wizard-field>
			<?php if (!in_array($type, ["hidden", "custom", "checkbox", "radio", "switch"], true)): ?>
				<?php echo FormFieldHelper::label(
					(string) $config["id"], 
					(string) ($field["label"] ?? $name),
					[
						"tooltip" => $field["tooltip"] ?? ""
					]
			); ?>
				<?php if (!empty($field["required"])): ?><span class="text-danger" aria-hidden="true"> *</span><?php endif; ?>
				<?php if (!empty($field["tooltip"])): ?>
					<span class="ms-1 text-secondary" title="<?php echo esc_attr((string) $field["tooltip"]); ?>" aria-label="<?php echo esc_attr((string) $field["tooltip"]); ?>">&#9432;</span>
				<?php endif; ?>
			<?php endif; ?>
			<?php
			switch ($type) {
				case "textarea":
					echo FormFieldHelper::textarea(
						$name, 
						(string) $value, 
						$config
					);
					break;
				case "bootstrap_select":
					echo FormFieldHelper::bootstrap_select(
						$name, 
						array_merge(
							$config, 
							[
								"selected" => $config["selected"] ?? $value
							]
						)
					);
					break;
				case "bootstrap_multiselect":
					echo FormFieldHelper::bootstrap_multiselect(
						$name, 
						array_merge(
							$config, 
							[
								"selected" => $config["selected"] ?? $value
							]
						)
					);
					break;
				case "select":
					echo FormFieldHelper::select(
						$name, 
						(array) ($config["options"] ?? []), 
						$value, 
						$config
					);
					break;
				case "checkbox":
					echo FormFieldHelper::checkbox(
						$name, 
						(string) ($config["value"] ?? "1"), 
						(string) ($field["label"] ?? ""), 
						$config
					);
					break;
				case "radio":
					echo FormFieldHelper::radio(
						$name, 
						(string) ($config["value"] ?? "1"), 
						(string) ($field["label"] ?? ""), 
						$config
					);
					break;
				case "switch":
					echo FormFieldHelper::switch(
						$name, 
						(string) ($config["value"] ?? "1"), 
						(string) ($field["label"] ?? ""), 
						$config
					);
					break;
				case "custom":
					if (isset($field["render"]) && is_callable($field["render"])) {
						call_user_func($field["render"], $field, $wizard_id);
					}
					break;
				case "hidden":
					echo FormFieldHelper::input(
						$name, 
						is_scalar($value) ? (string) $value : "", 
						array_merge(
							$config, 
							[
								"type" => "hidden"
							]
						)
					);
					break;
				case "text":
					echo FormFieldHelper::text_input(
						$name, 
						(string) $value, 
						$config
					);
					break;
				default:
					echo FormFieldHelper::input(
						$name, 
						is_scalar($value) ? (string) $value : "", 
						array_merge(
							$config, 
							[
								"type" => $type
							]
						)
					);
			}
			?>
			<?php if (!empty($field["description"])): ?>
				<?php echo FormFieldHelper::form_text(
					(string) $field["description"]
				); ?>
			<?php endif; ?>
			<?php if (!empty($field["error"])): ?>
				<div class="invalid-feedback d-block">
					<?php echo esc_html((string) $field["error"]); ?>
				</div>
			<?php endif; ?>
		</div>
		<?php
	}
	/**
	 * Register the assets for the wizard.
	 *
	 * @param Assets $assets The assets manager.
	 * @param string $scope  The scope of the assets (tab, group, project).
	 * @param string $key    The key for the assets bundle.
	 *
	 * @return void
	 * @since 1.0.0
	 */
	public static function register_assets(Assets $assets, string $scope = "tab", string $key = "wizard"): void {
		$bundle = [
			"styles" => [],
			"scripts" => [
				[
					"handle" => "projectpress-admin-wizard",
					"src" => PROJECTPRESS_ASSETS_URL . "/dist/js/admin.wizard.js",
					"deps" => ["projectpress-admin-ui", "projectpress-bootstrap", "projectpress-bootstrap-select"],
					"in_footer" => true,
					"version" => PROJECTPRESS_VERSION,
				],
			],
		];
		if ("group" === $scope) {
			$assets->register_group($key, $bundle);
		} elseif ("p" === $scope) {
			$assets->register_project($key, $bundle);
		} else {
			$assets->register_tab($key, $bundle);
		}
	}
}
