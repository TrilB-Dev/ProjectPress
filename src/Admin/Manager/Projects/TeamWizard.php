<?php
/**
 * Project team creation and edit wizard.
 *
 * @package ProjectPress
 * @subpackage Admin/Manager/Projects
 * @since 1.0.0
 */
//prettier-ignore
namespace ProjectPress\Admin\Manager\Projects;

use ProjectPress\Includes\Functions\Helpers\WizardHelper;

if (!defined("ABSPATH")) {
	exit();
}

final class TeamWizard {
	public static function render(int $project_id, array $parents, array $managers, array $users, array $options = []): void {
		if ($project_id < 1 || empty($options["can_create"])) {
			return;
		}

		$team = is_array($options["team"] ?? null) ? $options["team"] : null;
		$editing = null !== $team;
		$team_id = $editing ? absint($team["id"] ?? 0) : 0;
		$id = $editing ? "pp-team-wizard-edit-" . $team_id : "pp-team-wizard-" . $project_id;
		$parents = array_merge(
			[0 => __("No Parent Team", "projectpress")],
			$parents,
		);
		$managers = ["" => __("Select a manager", "projectpress")] + $managers;
		$selected_manager = $editing
			? absint($team["owner_id"] ?? 0)
			: absint($options["selected_manager"] ?? 0);
		$selected_parent = $editing ? absint($team["parent_id"] ?? 0) : 0;
		$team_member_ids = array_values(array_unique(array_filter(array_map(
			"absint",
			(array) ($options["member_ids"] ?? []),
		))));
		$parent_member_ids = (array) ($options["parent_member_ids"] ?? []);
		$action = $editing
			? "projectpress_team_wizard_update"
			: "projectpress_team_wizard_create";
		$nonce_action = $editing
			? "projectpress_team_wizard_update_" . $project_id . "_" . $team_id
			: "projectpress_team_wizard_create_" . $project_id;

		WizardHelper::render([
			"id" => $id,
			"title" => $editing ? __("Manage Team", "projectpress") : __("Create Team Wizard", "projectpress"),
			"description" => $editing
				? __("Update the team details and membership.", "projectpress")
				: __("Set up a team, then select its members.", "projectpress"),
			"mode" => $editing ? "edit" : "create",
			"size" => "xl",
			"action" => (string) ($options["action_url"] ?? admin_url("admin-post.php")),
			"nonce_action" => $nonce_action,
			"submit_label" => $editing ? __("Update Team", "projectpress") : __("Create Team", "projectpress"),
			"hidden" => [
				"action" => $action,
				"project_id" => (string) $project_id,
				"team_id" => $editing ? (string) $team_id : "",
				"parent_member_map" => (string) wp_json_encode($parent_member_ids),
			],
			"attributes" => [
				"data-pp-team-wizard" => "",
			],
			"sections" => [
				[
					"label" => __("Team Information", "projectpress"),
					"icon" => "fa-solid fa-users",
					"description" => __("Enter the details for your team.", "projectpress"),
					"fields" => [
						[
							"name" => "name",
							"type" => "text",
							"label" => __("Team Name", "projectpress"),
							"value" => $editing ? (string) ($team["team_name"] ?? "") : "",
							"required" => true,
							"col" => 6,
							"config" => ["id" => $id . "-name", "maxlength" => 200, "class" => "w-100"],
						],
						[
							"name" => "parent_id",
							"type" => "bootstrap_select",
							"label" => __("Team Parent", "projectpress"),
							"value" => (string) $selected_parent,
							"col" => 6,
							"config" => [
								"id" => $id . "-parent",
								"data" => $parents,
								"live_search" => true,
								"width" => "100%",
								"container" => "body",
							],
						],
						[
							"name" => "description",
							"type" => "textarea",
							"label" => __("Description", "projectpress"),
							"value" => $editing ? (string) ($team["team_description"] ?? "") : "",
							"col" => 6,
							"config" => [
								"id" => $id . "-description",
								"rows" => 5,
								"placeholder" => __("Enter team description", "projectpress"),
								"class" => "w-100",
							],
						],
						[
							"name" => "manager_id",
							"type" => "bootstrap_select",
							"label" => __("Team leader", "projectpress"),
							"value" => (string) $selected_manager,
							"required" => true,
							"col" => 6,
							"config" => [
								"id" => $id . "-manager",
								"data" => $managers,
								"live_search" => true,
								"width" => "100%",
								"container" => "body",
							],
						],
					],
				],
				[
					"label" => __("Team Members", "projectpress"),
					"icon" => "fa-solid fa-user-group",
					"description" => __("Select users to add. The manager is included automatically.", "projectpress"),
					"fields" => [
						[
							"name" => "members",
							"type" => "custom",
							"col" => 12,
							"render" => static function (array $field, string $wizard_id) use ($users, $id, $parent_member_ids, $editing, $team_member_ids): void {
								$roles = [];
								foreach ($users as $user) {
									foreach ((array) ($user["roles"] ?? []) as $role) {
										$roles[(string) $role] = true;
									}
								}
								?>
								<div class="pp-team-wizard-filters d-flex flex-wrap gap-2 align-items-center mb-3">
									<label class="visually-hidden" for="<?php echo esc_attr($id . "-search"); ?>"><?php esc_html_e("Search users", "projectpress"); ?></label>
									<input type="search" class="form-control" id="<?php echo esc_attr($id . "-search"); ?>" data-user-search placeholder="<?php esc_attr_e("Search name or email...", "projectpress"); ?>">
									<label class="visually-hidden" for="<?php echo esc_attr($id . "-role"); ?>"><?php esc_html_e("Role", "projectpress"); ?></label>
									<select class="form-select" id="<?php echo esc_attr($id . "-role"); ?>" data-role-filter>
										<option value=""><?php esc_html_e("All roles", "projectpress"); ?></option>
										<?php foreach (array_keys($roles) as $role): ?>
											<option value="<?php echo esc_attr($role); ?>"><?php echo esc_html($role); ?></option>
										<?php endforeach; ?>
									</select>
									<button type="button" class="btn btn-link btn-sm" data-select-all><?php esc_html_e("Select All", "projectpress"); ?></button>
									<button type="button" class="btn btn-link btn-sm" data-deselect-all><?php esc_html_e("Deselect All", "projectpress"); ?></button>
								</div>
								<div class="row g-2 pp-team-user-grid" data-user-grid>
									<?php foreach ($users as $user):
										$uid = absint($user["id"] ?? 0);
										if (!$uid) continue;
										$name = (string) ($user["name"] ?? "");
										$email = (string) ($user["email"] ?? "");
										$user_roles = (array) ($user["roles"] ?? []);
										$teams = (array) ($user["teams"] ?? []);
										$eligible_parent_ids = ["0"];
										foreach ($parent_member_ids as $parent_id => $member_ids) {
											if (isset($member_ids[$uid])) {
												$eligible_parent_ids[] = (string) absint($parent_id);
											}
										}
										?>
										<div class="col-12 col-lg-6" data-user-item
											data-user-name="<?php echo esc_attr(strtolower($name . " " . $email)); ?>"
											data-user-roles="<?php echo esc_attr("|" . implode("|", array_map("strval", $user_roles)) . "|"); ?>"
											data-user-parent-ids="<?php echo esc_attr("|" . implode("|", array_values(array_unique($eligible_parent_ids))) . "|"); ?>">
											<label class="pp-team-user-card">
												<input type="checkbox" class="form-check-input" name="member_ids[]" value="<?php echo esc_attr((string) $uid); ?>" data-member-checkbox <?php checked($editing && in_array($uid, $team_member_ids, true)); ?>>
												<span class="pp-team-user-avatar"><?php echo get_avatar($uid, 42); ?></span>
												<span class="pp-team-user-info">
													<strong><?php echo esc_html($name); ?></strong>
													<span class="pp-team-user-roles"><?php echo esc_html(implode(", ", $user_roles)); ?></span>
													<small><?php echo esc_html($email); ?></small>
													<small><?php esc_html_e("Teams:", "projectpress"); ?> <?php echo esc_html($teams ? implode(", ", $teams) : "None"); ?></small>
												</span>
											</label>
										</div>
									<?php endforeach; ?>
								</div>
								<p class="small text-secondary mt-3 mb-0" data-selection-count aria-live="polite">0 users selected</p>
								<?php
							},
						],
					],
				],
			],
		]);
	}
}
