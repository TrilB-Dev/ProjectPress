<?php
/**
 * Project members workspace section.
 *
 * @package ProjectPress
 * @subpackage Admin/Manager/Projects
 * @since 1.0.0
 */
//prettier-ignore
namespace ProjectPress\Admin\Manager\Projects;

use ProjectPress\Includes\Functions\Helpers\PermissionHelper;
use ProjectPress\Includes\Functions\Helpers\RequestHelper;
use ProjectPress\Includes\Functions\Helpers\FormFieldHelper;
use ProjectPress\Includes\Functions\Helpers\DataTablesHelper;
use ProjectPress\Includes\Plugins\FontAwesome\Includes\Functions\Helpers\FAHelper;
use ProjectPress\Includes\Project\Core\Project;
use ProjectPress\Includes\Project\Core\ProjectPermissions;
use ProjectPress\Includes\Project\Core\TeamRepository;
use ProjectPress\Includes\Project\Core\TeamService;
use ProjectPress\Includes\Project\ProjectManager as DomainProjectManager;
use WP_Error;

if ( !defined("ABSPATH") ) {
	exit();
}

final class Teams {
	/**
	 * Project manager service.
	 *
	 * @var DomainProjectManager
	 * @since 1.0.0
	 */
	private DomainProjectManager $projects;
	/**
	 * Project permission service.
	 *
	 * @var ProjectPermissions
	 * @since 1.0.0
	 */
	private ProjectPermissions $permissions;
	/**
	 * Team repository.
	 *
	 * @var TeamRepository
	 * @since 1.0.0
	 */
	private TeamRepository $teams;
	/**
	 * Team service.
	 *
	 * @var TeamService
	 * @since 1.0.0
	 */
	private TeamService $service;
	/**
	 * Constructor.
	 *
	 * @param DomainProjectManager|null $projects Project manager service.
	 * @param ProjectPermissions|null $permissions Project permission service.
	 * @return void
	 * @since 1.0.0
	 */
	public function __construct(?DomainProjectManager $projects = null, ?ProjectPermissions $permissions = null) {
		$this->projects = $projects ?? DomainProjectManager::get_instance();
		$this->permissions = $permissions ?? new ProjectPermissions();
		$this->teams = new TeamRepository();
		$this->service = new TeamService($this->teams, $this->projects->repository(), $this->permissions);
	}
	/**
	 * Render project team assignments.
	 *
	 * @param Project $project Project record.
	 * @return void
	 * @since 1.0.0
	 */
	public function render(Project $project): void {
        $project_id = $project->get_id();
        $assignments = $this->teams->for_project($project_id);
        $can_manage = $this->can_manage($project);
        $all = $this->teams->all();
        $indexed = [];
        foreach ($all as $team) { $indexed[(int)$team['id']] = $team; }
        $visible = [];
        foreach ($assignments as $assignment) {
            $id = (int)$assignment['team_id'];
            if (!isset($indexed[$id])) continue;
            $visible[$id] = true;
            // Include ancestors for a complete hierarchy, without exposing unrelated teams.
            $seen = [$id => true];
            $parent = (int)($indexed[$id]['parent_id'] ?? 0);
            while ($parent && isset($indexed[$parent]) && !isset($seen[$parent])) {
                $visible[$parent] = true;
                $seen[$parent] = true;
                $parent = (int)($indexed[$parent]['parent_id'] ?? 0);
            }
        }
        $teams = array_intersect_key($indexed, $visible);
        $children = [];
        foreach ($teams as $id => $team) {
            $parent = (int)($team['parent_id'] ?? 0);
            $children[isset($teams[$parent]) ? $parent : 0][] = $id;
        }
        $selected = RequestHelper::get_integer('team_id', 0);
        if (!isset($teams[$selected])) $selected = (int)(array_key_first($teams) ?? 0);
        $team = $teams[$selected] ?? null;
        $members = $selected ? $this->teams->members($selected) : [];
        $owner_id = $team ? absint($team['owner_id'] ?? 0) : 0;
        $parent_id = $team ? absint($team['parent_id'] ?? 0) : 0;
        $parent_member_ids = [];
        if ($parent_id > 0) {
            foreach ($this->teams->members($parent_id) as $member) {
                $parent_member_ids[absint($member['user_id'] ?? 0)] = true;
            }
            $parent_team = $this->teams->find($parent_id);
            $parent_owner_id = absint($parent_team['owner_id'] ?? 0);
            if ($parent_owner_id > 0) {
                $parent_member_ids[$parent_owner_id] = true;
            }
            $members = array_values(array_filter($members, static function(array $member) use ($parent_member_ids): bool {
                return isset($parent_member_ids[absint($member['user_id'] ?? 0)]);
            }));
        }
        $owner_member_exists = false;
        foreach ($members as $member) {
            if ($owner_id > 0 && absint($member['user_id'] ?? 0) === $owner_id) {
                $owner_member_exists = true;
                break;
            }
        }
        $owner_is_parent_member = $parent_id === 0 || isset($parent_member_ids[$owner_id]);
        if ($owner_id > 0 && !$owner_member_exists && $owner_is_parent_member) {
            array_unshift($members, [
                'team_id' => $selected,
                'user_id' => $owner_id,
                'member_role' => 'manager',
                'member_status' => 'active',
            ]);
        }
        $child_ids = $children[$selected] ?? [];
        $owner = $team ? get_user_by('id', (int)($team['owner_id'] ?? 0)) : false;
        $parent_team = $parent_id > 0 && isset($teams[$parent_id]) ? $teams[$parent_id] : null;
        $base = add_query_arg(['page'=>'projectpress','group'=>'project-manager','tab'=>'projects','id'=>$project_id,'p'=>'members'], admin_url('admin.php'));
        $team_wizard_id = 'pp-team-wizard-' . absint($project_id);
        ?>
        <section class="pp-teams-workspace" data-pp-teams>
            <div class="pp-teams-heading d-flex justify-content-between align-items-center flex-wrap gap-3 mb-3">
                <div>
					<h2 class="h4 mb-1">
						<?php esc_html_e('Teams','projectpress'); ?>
					</h2>
					<p class="text-secondary mb-0">
						<?php esc_html_e('Manage project teams, sub-teams and member roles.','projectpress'); ?>
					</p>
				</div>
                <div class="d-flex gap-2 flex-wrap">
					<?php echo FormFieldHelper::button(
						esc_html__('Expand All', 'projectpress'),
						[
							'type' => 'button',
							'class' => 'btn btn-outline-secondary btn-sm',
							'data-expand-all' => true,
						]
					); ?>
					<?php echo FormFieldHelper::button(
						esc_html__('Collapse All', 'projectpress'),
						[
							'type' => 'button',
							'class' => 'btn btn-outline-secondary btn-sm',
							'data-collapse-all' => true,
						]
					); ?>
                    <?php if ($can_manage): ?>
						<?php echo FormFieldHelper::button(
							esc_html__('+ New Team', 'projectpress'),
							[
								'type' => 'button',
								'class' => 'btn btn-primary',
								'data-bs-toggle' => 'modal',
								'data-bs-target' => '#' . $team_wizard_id,
							]
						); ?>
					<?php endif; ?>
                </div>
            </div>
            <div class="pp-teams-layout">
                <aside class="pp-teams-tree card p-1">
					<div class="card-body p-3">
						<h3 class="h6">
							<?php esc_html_e('Teams','projectpress'); ?>
						</h3>
						<label class="visually-hidden" for="pp-team-search">
							<?php esc_html_e('Search teams','projectpress'); ?>
						</label>
						<input id="pp-team-search" class="form-control form-control-sm mb-3" data-tree-search placeholder="Search teams…">
						<div class="pp-teams-tree-items">
							<?php foreach ($children[0] ?? [] as $root) $this->render_workspace_tree_node($root, $teams, $children, $selected, $base, []); ?>
								<?php if (!$teams): ?>
									<p class="text-secondary small">
										<?php esc_html_e('No teams assigned to this project.','projectpress'); ?>
									</p>
								<?php endif; ?>
						</div>
                	</div>
				</aside>
                <main class="pp-teams-detail card">
                    <?php if ($team): ?>
                        <div class="pp-teams-detail-head">
							<div>
								<h3 class="h5 mb-1">
									<?php echo esc_html((string)$team['team_name']); ?>
								</h3>
								<p class="small text-secondary mb-0">
									<?php echo esc_html((string)($team['team_description'] ?? '')); ?>
								</p>
							</div>
							<div class="d-flex gap-2 align-items-center flex-wrap">
								<span class="badge text-bg-light"><?php echo esc_html((string)count($members)); ?> members</span>
								<span class="badge text-bg-light"><?php echo esc_html((string)count($child_ids)); ?> sub-teams</span>
							</div>
						</div>
                        <div class="pp-teams-tabs" role="tablist" aria-label="Team details">
						    <?php foreach ([
								'members' => ['label' => 'Members', 'icon' => 'users'],
								'details' => ['label' => 'Details', 'icon' => 'circle-info'],
								'workload' => ['label' => 'Workload', 'icon' => 'gauge-high'],
								'permissions' => ['label' => 'Permissions', 'icon' => 'lock'],
							] as $slug => $tab): ?>
								<button type="button" role="tab" aria-selected="<?php echo $slug==='members'?'true':'false'; ?>" class="pp-teams-tab <?php echo $slug==='members'?'active':''; ?>" data-team-tab="<?php echo esc_attr($slug); ?>">
									<span class="d-inline-flex align-items-center gap-2">
										<?php echo FAHelper::icon($tab['icon'], ['size' => 'sm', 'aria_hidden' => true]); ?>
										<span><?php echo esc_html__($tab['label'], 'projectpress'); ?></span>
									</span>
								</button>
							<?php endforeach; ?>
                        </div>
                        <div class="pp-teams-tab-panel" data-team-panel="members">
							<div class="d-flex justify-content-between align-items-center gap-2 flex-wrap mb-3">
								<span class="text-secondary small"><?php echo esc_html((string)count($members)); ?> direct members</span>
							</div>
							<div class="table-responsive">
								<?php
								$member_rows = [];
								foreach ($members as $member) {
									$user = get_user_by('id', (int) ($member['user_id'] ?? 0));
									if (!$user) {
										continue;
									}
									$member_role = (string) ($member['member_role'] ?? 'member');
									$is_team_owner = $owner_id > 0 && absint($member['user_id'] ?? 0) === $owner_id;
									$member_role_label = $is_team_owner || 'manager' === $member_role
										? __('Team Leader', 'projectpress')
										: $this->humanise($member_role);
									$member_rows[] = [
										'member' =>
											'<div class="d-flex align-items-center gap-2">' .
											get_avatar($user->ID, 32) .
											'<div><strong>' . esc_html($user->display_name) . '</strong>' .
											'<small class="d-block text-secondary">' . esc_html($user->user_email) . '</small></div></div>',
										'role' =>
											'<span class="badge text-bg-light">' .
											esc_html($member_role_label) .
											'</span>',
										'status' => esc_html($this->humanise((string) ($member['member_status'] ?? 'active'))),
									];
								}
								echo DataTablesHelper::table(
									'projectpress-team-' . absint($selected) . '-members-table',
									[
										['field' => 'member', 'title' => __('Member', 'projectpress'), 'escape' => false, 'defaultContent' => ''],
										['field' => 'role', 'title' => __('Role', 'projectpress'), 'escape' => false, 'defaultContent' => ''],
										['field' => 'status', 'title' => __('Status', 'projectpress'), 'defaultContent' => ''],
									],
									$member_rows,
									[
										'class' => 'table table-hover align-middle mb-0',
										'pageLength' => 25,
										'responsive' => true,
									]
								);
								?>
							</div>
						</div>
                        <div class="pp-teams-tab-panel" data-team-panel="details" hidden>
							<dl class="row">
								<dt class="col-sm-2">
									<?php esc_html_e('Team name','projectpress'); ?>
								</dt>
								<dd class="col-sm-10">
									<?php echo esc_html((string)$team['team_name']); ?>
								</dd>
								<dt class="col-sm-2">
									<?php esc_html_e('Team leader','projectpress'); ?>
								</dt>
								<dd class="col-sm-10">
									<?php echo $owner ? esc_html($owner->display_name) : 'Unassigned'; ?>
								</dd>
								<?php if ($parent_team): ?>
									<dt class="col-sm-2">
										<?php esc_html_e('Parent team','projectpress'); ?>
									</dt>
									<dd class="col-sm-10">
										<?php echo esc_html((string) $parent_team['team_name']); ?>
									</dd>
								<?php endif; ?>
								<dt class="col-sm-2">
									<?php esc_html_e('Status','projectpress'); ?>
								</dt>
								<dd class="col-sm-10">
									<?php echo esc_html($this->humanise((string)($team['status'] ?? 'active'))); ?>
								</dd>
							</dl>
						</div>
                        <div class="pp-teams-tab-panel" data-team-panel="workload" hidden>
							<div class="alert alert-info mb-0">
								<?php esc_html_e('Task allocation and workload will appear once the existing task assignments are connected. No estimates are assumed.','projectpress'); ?>
							</div>
						</div>
                        <div class="pp-teams-tab-panel" data-team-panel="permissions" hidden>
							<div class="alert alert-info mb-0">
								<?php esc_html_e('Team permissions are enforced by ProjectPress services. Configure membership through existing team management actions.','projectpress'); ?>
							</div>
						</div>
                    <?php else: ?>
						<div class="card-body text-secondary">
							<?php esc_html_e('Select a team to view its members and sub-teams.','projectpress'); ?>
						</div>
					<?php endif; ?>
                </main>
                <aside class="pp-teams-aside">
					<div class="card card-body mb-3">
						<h3 class="h6"><?php esc_html_e('Team Overview','projectpress'); ?></h3>
						<div class="pp-team-stat">
							<span><?php esc_html_e('Team leader','projectpress'); ?></span>
							<strong><?php echo $owner ? esc_html($owner->display_name) : '—'; ?></strong>
						</div>
						<div class="pp-team-stat">
							<span><?php esc_html_e('Members','projectpress'); ?></span>
							<strong><?php echo count($members); ?></strong>
						</div>
						<?php if ($parent_team): ?>
							<div class="pp-team-stat">
								<span><?php esc_html_e('Parent team','projectpress'); ?></span>
								<strong><?php echo esc_html((string) $parent_team['team_name']); ?></strong>
							</div>
						<?php endif; ?>
						<div class="pp-team-stat">
							<span><?php esc_html_e('Sub-teams','projectpress'); ?></span>
							<strong><?php echo count($child_ids); ?></strong>
						</div>
					</div>
					<?php if ($can_manage): ?>
						<div class="card card-body">
							<h3 class="h6"><?php esc_html_e('Manage Teams','projectpress'); ?></h3>
							<?php if ($team): ?>
								<?php echo FormFieldHelper::button(
									esc_html__('Manage Team', 'projectpress'),
									[
										'type' => 'button',
										'class' => 'btn btn-primary',
										'data-bs-toggle' => 'modal',
										'data-bs-target' => '#pp-team-wizard-edit-' . absint($selected),
									]
								); ?>
							<?php else: ?>
								<span class="text-secondary small"><?php esc_html_e('Select a team to manage.', 'projectpress'); ?></span>
							<?php endif; ?>
						</div>
					<?php endif; ?>
				</aside>
			</div>
        </section>
        <?php if ($can_manage): ?>
        <?php
        if ($can_manage) {
            $parent_options = [];
            $root_ids = [];
            $children_by_parent = [];
            foreach ($teams as $candidate) {
                $candidate_id = absint($candidate['id']);
                $candidate_parent_id = absint($candidate['parent_id'] ?? 0);
                if ($candidate_parent_id === 0 || !isset($teams[$candidate_parent_id])) {
                    $root_ids[] = $candidate_id;
                } else {
                    $children_by_parent[$candidate_parent_id][] = $candidate;
                }
            }
            foreach ($root_ids as $root_id) {
                $root_team = $teams[$root_id];
                $group_options = [
                    $root_id => (string) $root_team['team_name'],
                ];
                $walk_children = function(int $parent_id, int $depth) use (&$walk_children, &$group_options, $children_by_parent): void {
                    foreach ($children_by_parent[$parent_id] ?? [] as $child_team) {
                        $child_id = absint($child_team['id']);
                        $group_options[$child_id] = str_repeat("\u{2014} ", $depth) . (string) $child_team['team_name'];
                        $walk_children($child_id, $depth + 1);
                    }
                };
                $walk_children($root_id, 1);
                $parent_options[] = [
                    'label' => (string) $root_team['team_name'],
                    'options' => $group_options,
                ];
            }
            $manager_options = []; $user_cards = [];
            $team_memberships = [];
            $parent_member_ids = [];
            foreach ($all as $existing_team) {
                $existing_team_id = absint($existing_team['id'] ?? 0);
                foreach ($this->teams->members($existing_team_id) as $membership) {
                    $uid = absint($membership['user_id'] ?? 0);
                    if ($uid) {
                        $parent_member_ids[$existing_team_id][$uid] = true;
                    }
                }
                $owner_id = absint($existing_team['owner_id'] ?? 0);
                if ($owner_id > 0) {
                    $parent_member_ids[$existing_team_id][$owner_id] = true;
                }
                foreach ($this->teams->members((int)$existing_team['id']) as $membership) {
                    $uid = (int)($membership['user_id'] ?? 0);
                    if ($uid) $team_memberships[$uid][] = (string)$existing_team['team_name'];
                }
            }
            foreach (get_users(['fields' => 'all']) as $wp_user) {
                $uid = (int)$wp_user->ID;
                $manager_options[$uid] = $wp_user->display_name;
                $user_cards[] = ['id'=>$uid, 'name'=>$wp_user->display_name, 'email'=>$wp_user->user_email,
                    'roles'=>(array)$wp_user->roles, 'teams'=>array_values(array_unique($team_memberships[$uid] ?? []))];
            }
            TeamWizard::render($project_id, $parent_options, $manager_options, $user_cards, [
                'can_create' => true,
                'parent_member_ids' => $parent_member_ids,
            ]);
            if ($team) {
                $team_member_ids = [];
                foreach ($members as $member) {
                    $team_member_ids[] = absint($member['user_id'] ?? 0);
                }
                TeamWizard::render($project_id, $parent_options, $manager_options, $user_cards, [
                    'can_create' => true,
                    'team' => $team,
                    'member_ids' => $team_member_ids,
                    'parent_member_ids' => $parent_member_ids,
                ]);
            }
        }
        ?>
        <?php endif; ?>
        <?php
    }
	/**
	 * Render a workspace tree node.
	 * 
	 * @param int $id The ID of the current team node.
	 * @param array $teams The array of all teams.
	 * @param array $children The array mapping parent IDs to their child team IDs.
	 * @param int $selected The ID of the currently selected team.
	 * @param string $base The base URL for team links.
	 * @param array $visited The array of visited team IDs to prevent recursion.
	 */
    private function render_workspace_tree_node(int $id,array $teams,array $children,int $selected,string $base,array $visited): void {
        if (isset($visited[$id]) || !isset($teams[$id])) return;
        $visited[$id]=true;
        $kids=$children[$id] ?? []; 
        echo '<div class="pp-team-tree-node" data-team-tree-node>';
        echo '<div class="pp-team-tree-line">';
        if ($kids) {
        	echo '<button type="button" class="pp-team-expand" data-team-expand aria-expanded="true" aria-label="Toggle sub-teams">'.FAHelper::icon('chevron-down', ['size' => 'xs', 'aria_hidden' => true]).'</button>';
		}
        else {
            echo '<span class="pp-team-expand-spacer"></span>';
        }
        echo '<a class="pp-team-tree-link p-1'.($selected===$id?' active':'').'" href="'.esc_url(add_query_arg('team_id',$id,$base)).'">'.esc_html((string)$teams[$id]['team_name']).'</a>';
        echo '<span class="badge text-bg-light">'.esc_html((string)count($this->teams->members($id))).'</span></div>';
        if ($kids) { 
			echo '<div class="pp-team-tree-children" data-team-children>'; 
			foreach ($kids as $child) {
				$this->render_workspace_tree_node(
					$child,
					$teams,
					$children,
					$selected,
					$base,
					$visited
				); 
			}
			echo '</div>'; 
		}
        echo '</div>';
    }
	/**
	 * Handle a team assignment request.
	 *
	 * @return void
	 * @since 1.0.0
	 */
	public function handle_assign(): void {
		check_admin_referer("projectpress_workspace_project_team_assign");
		$project_id = RequestHelper::integer($_POST, "project_id", 0);
		$team_id = RequestHelper::integer($_POST, "team_id", 0);
		$role = RequestHelper::key($_POST, "team_role", "contributor");
		$project = $this->projects->find($project_id);
		if (!$project || !$this->can_manage($project)) {
			$this->redirect(
				$project_id,
				new WP_Error(
					"projectpress_project_members_forbidden",
					__("You do not have permission to change project members.", "projectpress"),
				),
			);
		}
		$this->redirect($project_id, $this->service->assign_project($team_id, $project_id, $role));
	}
	/**
	 * Handle a team removal request.
	 *
	 * @return void
	 * @since 1.0.0
	 */
	public function handle_remove(): void {
		check_admin_referer("projectpress_workspace_project_team_remove");
		$project_id = RequestHelper::integer($_POST, "project_id", 0);
		$team_id = RequestHelper::integer($_POST, "team_id", 0);
		$project = $this->projects->find($project_id);
		if (!$project || !$this->can_manage($project)) {
			$this->redirect(
				$project_id,
				new WP_Error(
					"projectpress_project_members_forbidden",
					__("You do not have permission to change project members.", "projectpress"),
				),
			);
		}
		$this->redirect($project_id, $this->service->remove_project($team_id, $project_id));
	}
	/**
	 * Create a team from a project workspace and assign it to the project.
	 *
	 * @return void
	 * @since 1.0.0
	 */
	public function handle_project_team_create(): void {
		check_admin_referer("projectpress_workspace_project_team_create");
		$project_id = RequestHelper::integer($_POST, "project_id", 0);
		$project = $this->projects->find($project_id);
		if (!$project || !$this->can_manage($project)) {
			$this->redirect(
				$project_id,
				new WP_Error(
					"projectpress_project_members_forbidden",
					__("You do not have permission to change project members.", "projectpress"),
				),
			);
		}

		$result = $this->service->create([
			"name" => RequestHelper::text($_POST, "name", ""),
			"description" => RequestHelper::text($_POST, "description", ""),
			"owner_id" => get_current_user_id(),
			"parent_id" => RequestHelper::integer($_POST, "parent_id", 0),
			"status" => "active",
		]);
		if (is_wp_error($result)) {
			$this->redirect($project_id, $result);
		}
		$team_id = (int) ($result["id"] ?? 0);
		$this->redirect(
			$project_id,
			$team_id > 0
				? $this->service->assign_project($team_id, $project_id, "contributor")
				: new WP_Error("projectpress_team_create_failed", __("The team could not be created.", "projectpress")),
		);
	}
    /**
     * Save two-step team wizard using the existing TeamService API.
     *
     * @return void
     * @since 1.0.0
     */
    public function handle_team_wizard_create(): void {
        $project_id = isset($_POST['project_id']) ? absint(wp_unslash($_POST['project_id'])) : 0;
        check_admin_referer('projectpress_team_wizard_create_' . $project_id);
        $project = $this->projects->find($project_id);
        if (!$project || !$this->can_manage($project)) {
            $this->redirect($project_id, new WP_Error('team_forbidden', __('You cannot manage teams for this project.', 'projectpress')));
        }
        $name = sanitize_text_field(wp_unslash($_POST['name'] ?? ''));
        $description = sanitize_textarea_field(wp_unslash($_POST['description'] ?? ''));
        $parent_id = absint(wp_unslash($_POST['parent_id'] ?? 0));
        $manager_id = absint(wp_unslash($_POST['manager_id'] ?? 0));
        $raw_members = isset($_POST['member_ids']) && is_array($_POST['member_ids']) ? wp_unslash($_POST['member_ids']) : [];
        $member_ids = array_values(array_unique(array_filter(array_map('absint', $raw_members))));
        if (!$manager_id || !get_user_by('id', $manager_id)) {
            $this->redirect($project_id, new WP_Error('team_manager_invalid', __('Select a valid team manager.', 'projectpress')));
        }
        foreach ($member_ids as $uid) {
            if (!get_user_by('id', $uid)) {
                $this->redirect($project_id, new WP_Error('team_member_invalid', __('A selected user no longer exists.', 'projectpress')));
            }
        }
        if ($parent_id) {
            $assigned = array_column($this->teams->for_project($project_id), 'team_id');
            if (!in_array($parent_id, array_map('intval', $assigned), true)) {
                $this->redirect($project_id, new WP_Error('team_parent_invalid', __('The parent team is not assigned to this project.', 'projectpress')));
            }
            $allowed_member_ids = $this->parent_member_ids($parent_id);
            foreach (array_merge($member_ids, [$manager_id]) as $member_id) {
                if (!isset($allowed_member_ids[$member_id])) {
                    $this->redirect($project_id, new WP_Error(
                        'team_member_parent_invalid',
                        __('Child teams can only include members of their parent team.', 'projectpress')
                    ));
                }
            }
        }
        $created = $this->service->create(['name'=>$name, 'description'=>$description,
            'owner_id'=>$manager_id, 'parent_id'=>$parent_id, 'status'=>'active']);
        if (is_wp_error($created)) $this->redirect($project_id, $created);
        $team_id = absint($created['id'] ?? 0);
        if (!$team_id) $this->redirect($project_id, new WP_Error('team_create_failed', __('Team creation returned no ID.', 'projectpress')));
        $assignment = $this->service->assign_project($team_id, $project_id, 'contributor');
        if (is_wp_error($assignment) || $assignment === false) {
            $this->redirect($project_id, new WP_Error('team_assignment_failed', __('Team created, but project assignment failed. Review the team before retrying.', 'projectpress')), $team_id);
        }
        $members_to_add = array_values(array_unique(array_merge($member_ids, [$manager_id])));
        foreach ($members_to_add as $uid) {
            $added = $this->service->add_member($team_id, $uid, $uid === $manager_id ? 'manager' : 'member', 'active');
            if (is_wp_error($added) || $added === false) {
                $this->redirect($project_id, new WP_Error('team_members_partial', __('Team created, but some members could not be added. Review the team membership.', 'projectpress')), $team_id);
            }
        }
        $this->redirect($project_id, true, $team_id);
    }

    /**
     * Update a team using the existing TeamService API.
     *
     * @return void
     * @since 1.0.0
     */
    public function handle_team_wizard_update(): void {
        $project_id = isset($_POST['project_id']) ? absint(wp_unslash($_POST['project_id'])) : 0;
        $team_id = isset($_POST['team_id']) ? absint(wp_unslash($_POST['team_id'])) : 0;
        check_admin_referer('projectpress_team_wizard_update_' . $project_id . '_' . $team_id);
        $project = $this->projects->find($project_id);
        if (!$project || !$this->can_manage($project)) {
            $this->redirect($project_id, new WP_Error('team_forbidden', __('You cannot manage teams for this project.', 'projectpress')));
        }
        $team = $this->teams->find($team_id);
        $assignment_ids = array_map(
            'intval',
            array_column($this->teams->for_project($project_id), 'team_id')
        );
        if (!$team || !in_array($team_id, $assignment_ids, true)) {
            $this->redirect($project_id, new WP_Error('team_not_found', __('The team is not assigned to this project.', 'projectpress')));
        }

        $name = sanitize_text_field(wp_unslash($_POST['name'] ?? ''));
        $description = sanitize_textarea_field(wp_unslash($_POST['description'] ?? ''));
        $parent_id = absint(wp_unslash($_POST['parent_id'] ?? 0));
        $manager_id = absint(wp_unslash($_POST['manager_id'] ?? 0));
        $raw_members = isset($_POST['member_ids']) && is_array($_POST['member_ids']) ? wp_unslash($_POST['member_ids']) : [];
        $member_ids = array_values(array_unique(array_filter(array_map('absint', $raw_members))));
        if ('' === $name) {
            $this->redirect($project_id, new WP_Error('team_name_required', __('A team name is required.', 'projectpress')));
        }
        if (!$manager_id || !get_user_by('id', $manager_id)) {
            $this->redirect($project_id, new WP_Error('team_manager_invalid', __('Select a valid team manager.', 'projectpress')));
        }
        if ($parent_id && !in_array($parent_id, $assignment_ids, true)) {
            $this->redirect($project_id, new WP_Error('team_parent_invalid', __('The parent team is not assigned to this project.', 'projectpress')));
        }
        if ($parent_id) {
            $allowed_member_ids = $this->parent_member_ids($parent_id);
            foreach (array_merge($member_ids, [$manager_id]) as $member_id) {
                if (!isset($allowed_member_ids[$member_id])) {
                    $this->redirect($project_id, new WP_Error(
                        'team_member_parent_invalid',
                        __('Child teams can only include members of their parent team.', 'projectpress')
                    ));
                }
            }
        }

        $updated = $this->service->update($team_id, [
            'name' => $name,
            'slug' => (string) ($team['team_slug'] ?? ''),
            'description' => $description,
            'owner_id' => $manager_id,
            'parent_id' => $parent_id,
            'status' => (string) ($team['status'] ?? 'active'),
        ]);
        if (is_wp_error($updated)) {
            $this->redirect($project_id, $updated, $team_id);
        }

        $target_ids = array_values(array_unique(array_merge($member_ids, [$manager_id])));
        foreach ($this->teams->members($team_id) as $member) {
            $member_id = absint($member['user_id'] ?? 0);
            if ($member_id && !in_array($member_id, $target_ids, true)) {
                $removed = $this->service->remove_member($team_id, $member_id);
                if (is_wp_error($removed)) {
                    $this->redirect($project_id, $removed, $team_id);
                }
            }
        }
        foreach ($target_ids as $member_id) {
            $saved = $this->service->add_member(
                $team_id,
                $member_id,
                $member_id === $manager_id ? 'manager' : 'member',
                'active'
            );
            if (is_wp_error($saved) || false === $saved) {
                $this->redirect($project_id, new WP_Error(
                    'team_members_partial',
                    __('Team updated, but some members could not be saved. Review the team membership.', 'projectpress')
                ), $team_id);
            }
        }
        $this->redirect($project_id, true, $team_id);
    }

	/**
	 * Determine whether the current user can manage project teams.
	 *
	 * @param Project $project Project record.
	 * @return bool
	 * @since 1.0.0
	 */
	private function can_manage(Project $project): bool {
		return $this->permissions->can_edit($project) &&
			PermissionHelper::can_any(["projectpress_teams_manage", "manage_options"]);
	}

	/**
	 * Get direct members and owner for a parent team.
	 *
	 * @param int $parent_id Parent team ID.
	 * @return array<int,bool>
	 * @since 1.0.0
	 */
	private function parent_member_ids(int $parent_id): array {
		$member_ids = [];
		foreach ($this->teams->members($parent_id) as $member) {
			$member_ids[absint($member['user_id'] ?? 0)] = true;
		}
		$parent = $this->teams->find($parent_id);
		$owner_id = absint($parent['owner_id'] ?? 0);
		if ($owner_id > 0) {
			$member_ids[$owner_id] = true;
		}
		return $member_ids;
	}
	/**
	 * Convert a machine value to a human-readable label.
	 *
	 * @param string $value Machine value.
	 * @return string
	 * @since 1.0.0
	 */
	private function humanise(string $value): string {
		return ucwords(str_replace("_", " ", $value));
	}
	/**
	 * Redirect to the members workspace tab.
	 *
	 * @param int $project_id Project identifier.
	 * @param mixed $result Operation result.
	 * @return void
	 * @since 1.0.0
	 */
	private function redirect(int $project_id, $result, int $team_id = 0): void {
		$url = add_query_arg(
			[
				"page" => "projectpress",
				"group" => "project-manager",
				"id" => absint($project_id),
				"tab" => "projects",
				"p" => "members",
			],
			admin_url("admin.php"),
		);
		if ($team_id > 0) {
			$url = add_query_arg("team_id", absint($team_id), $url);
		}
		$url = is_wp_error($result)
			? add_query_arg("project_error", rawurlencode($result->get_error_message()), $url)
			: add_query_arg("project_saved", "1", $url);
		wp_safe_redirect($url);
		exit();
	}
    /**
     * Renders the teams management interface.
     *
     * @return void
     * @since 1.0.0
     */
    public function render_global(): void {
        $teams = $this->teams->all();
        $rows = [];
        foreach ($teams as $team) {
            $team_id = (int) $team["id"];
            $rows[] = [
                "checkbox" => FormFieldHelper::checkbox(
                    "team_ids[]",
                    (string) $team_id,
                    "",
                    [
						"id" => "team-select-" . $team_id, 
						"class" => "projectpress-row-checkbox"
					],
                ),
                "name" => '<strong>' . esc_html($team["team_name"]) . '</strong>',
                "owner" => $this->team_owner_name((int) ($team["owner_id"] ?? 0)),
                "members" => (string) count($this->teams->members($team_id)),
                "projects" => (string) count($this->teams->projects($team_id)),
                "status" => ucwords(str_replace("_", " ", (string) ($team["status"] ?? "active"))),
                "actions" => $this->team_actions($team),
            ];
        }
        ?>
		<section class="ppw-page" data-ppw-page="teams" data-ppw-default-view="list">
			<div class="card card-body">
			<div class="ppw-heading">
				<div>
					<h2>
						<?php esc_html_e("Teams", "projectpress"); ?>
					</h2>
					<p>
						<?php esc_html_e("Manage project teams and members", "projectpress"); ?>
					</p>
				</div>
			</div>
			<div class="ppw-toolbar">
				<div class="ppw-view-switch" role="group" aria-label="<?php esc_attr_e("Display view", "projectpress"); ?>">
					<button type="button" class="ppw-view-button is-active" data-ppw-switch="list" aria-pressed="true"><?php esc_html_e("List", "projectpress"); ?></button>
					<button type="button" class="ppw-view-button" data-ppw-switch="cards" aria-pressed="false"><?php esc_html_e("Cards", "projectpress"); ?></button>
				</div>
				<label class="ppw-search">
					<span class="screen-reader-text"><?php esc_html_e("Search records", "projectpress"); ?></span>
					<input class="form-control" type="search" data-ppw-search placeholder="<?php esc_attr_e("Search…", "projectpress"); ?>">
				</label>
			</div>
			<div class="ppw-panel" data-ppw-panel="list">
				<div class="d-flex align-items-center justify-content-between gap-3 mb-3">
					<h2 class="h4 mb-0"><?php esc_html_e("Teams", "projectpress"); ?></h2>
					<?php echo FormFieldHelper::button(
						__( "Create Team", "projectpress" ),
						[
							"type" => "button",
							"class" => "btn btn-primary",
							"data-bs-toggle" => "modal",
							"data-bs-target" => "#projectpress-team-create-modal",
						]
					); ?>
				</div>
				<?php
				$by_parent = [];
				foreach ($teams as $team) {
					$by_parent[absint($team["parent_id"] ?? 0)][] = $team;
				}
				?>
				<div class="accordion mb-4" id="projectpress-global-team-hierarchy">
					<?php if (empty($teams)): ?>
						<p class="text-secondary mb-0"><?php esc_html_e("No teams have been created.", "projectpress"); ?></p>
					<?php endif; ?>
					<?php foreach ($by_parent[0] ?? [] as $root_index => $root_team): ?>
						<?php
						$root_id = (int) $root_team["id"];
						$collapse_id = "projectpress-team-tree-" . $root_id;
						$root_members = $this->teams->members($root_id);
						?>
						<div class="accordion-item">
							<h3 class="accordion-header">
								<button class="accordion-button <?php echo $root_index > 0 ? "collapsed" : ""; ?>" type="button" data-bs-toggle="collapse" data-bs-target="#<?php echo esc_attr($collapse_id); ?>" aria-expanded="<?php echo $root_index === 0 ? "true" : "false"; ?>">
									<span class="me-2"><?php echo esc_html($root_team["team_name"]); ?></span>
									<small class="text-secondary"><?php echo esc_html(count($root_members)); ?> <?php esc_html_e("members", "projectpress"); ?></small>
								</button>
							</h3>
							<div id="<?php echo esc_attr($collapse_id); ?>" class="accordion-collapse collapse <?php echo $root_index === 0 ? "show" : ""; ?>" data-bs-parent="#projectpress-global-team-hierarchy">
								<div class="accordion-body">
									<?php $this->render_team_hierarchy_children($root_id, $by_parent); ?>
								</div>
							</div>
						</div>
					<?php endforeach; ?>
				</div>
				<div class="table-responsive">
					<?php echo DataTablesHelper::table(
						"projectpress-teams-table",
						[
							[
								"field" => "checkbox", 
								"title" => "", 
								"searchable" => false, 
								"orderable" => false, 
								"defaultContent" => ""
							],
							[
								"field" => "name", 
								"title" => __("Name", "projectpress"), 
								"escape" => false, 
								"defaultContent" => ""
							],
							[
								"field" => "owner", 
								"title" => __("Owner", "projectpress"), 
								"defaultContent" => ""
							],
							[
								"field" => "members", 
								"title" => __("Members", "projectpress"), 
								"defaultContent" => ""
							],
							[
								"field" => "projects", 
								"title" => __("Projects", "projectpress"), 
								"defaultContent" => ""
							],
							[
								"field" => "status", 
								"title" => __("Status", "projectpress"), 
								"defaultContent" => ""
							],
							[
								"field" => "actions", 
								"title" => __("Actions", "projectpress"), 
								"searchable" => false, 
								"orderable" => false, 
								"escape" => false, 
								"defaultContent" => ""
							],
						],
						$rows,
						[
							"class" => "table align-middle mb-0",
							"pageLength" => 25,
							"checkboxSelection" => true,
							"responsive" => true,
						]
					); ?>
				</div>
			</div>
			<div class="ppw-panel" data-ppw-panel="cards" hidden>
				<div class="ppw-cards">
					<?php foreach ($teams as $team): ?>
						<?php $members = $this->teams->members((int) $team["id"]); ?>
						<article class="ppw-record-card" data-ppw-record>
							<div class="ppw-record-icon"><i class="fa-solid fa-users" aria-hidden="true"></i></div>
							<div>
								<h3><?php echo esc_html($team["team_name"]); ?></h3>
								<p><?php echo esc_html($team["team_description"]); ?></p>
								<small><?php echo esc_html(count($members)); ?> <?php esc_html_e("members", "projectpress"); ?> · <?php echo esc_html($this->humanise((string) ($team["status"] ?? "active"))); ?></small>
							</div>
						</article>
					<?php endforeach; ?>
					<?php if (empty($teams)): ?>
						<p class="ppw-empty"><?php esc_html_e("No records to display yet.", "projectpress"); ?></p>
					<?php endif; ?>
				</div>
			</div>
			</div>
		</section>
		<?php
		$this->render_team_modal();
		foreach ($teams as $team) {
			$this->render_team_modal((int) $team["id"]);
		}
		$this->render_team_delete_modal();
	}
	/**
	 * Render nested team hierarchy rows.
	 *
	 * @param int   $parent_id Parent team ID.
	 * @param array $by_parent Teams grouped by parent ID.
	 * @return void
	 * @since 1.0.0
	 */
	private function render_team_hierarchy_children(int $parent_id, array $by_parent): void {
		$children = $by_parent[$parent_id] ?? [];
		if (empty($children)) {
			return;
		}
		echo '<div class="ms-3 border-start ps-3">';
		foreach ($children as $child) {
			$child_id = (int) $child["id"];
			$member_count = count($this->teams->members($child_id));
			echo '<div class="border-bottom py-2">';
			echo '<strong>' . esc_html((string) $child["team_name"]) . '</strong>';
			echo ' <small class="text-secondary">' . esc_html((string) $member_count) . ' ' . esc_html__("members", "projectpress") . '</small>';
			echo '</div>';
			$this->render_team_hierarchy_children($child_id, $by_parent);
		}
		echo '</div>';
	}
	/**
	 * Returns the display name of the team owner.
	 *
	 * @param int $owner_id The ID of the owner.
	 * @return string The display name of the owner or "Unassigned" if not found.
	 * @since 1.0.0
	 */
	private function team_owner_name(int $owner_id): string {
		$owner = $owner_id > 0 ? get_user_by("id", $owner_id) : false;
		return $owner ? $owner->display_name : __("Unassigned", "projectpress");
	}
	/**
	 * Returns the HTML for the team actions buttons.
	 *
	 * @param array $team The team data.
	 * @return string The HTML for the actions buttons.
	 * @since 1.0.0
	 */
	private function team_actions(array $team): string {
		$team_id = (int) $team["id"];
		return
			'<div class="btn-group" role="group">' .
			FormFieldHelper::button(
				__( "Edit", "projectpress" ),
				[
					"type" => "button",
					"class" => "btn btn-outline-primary btn-sm",
					"data-bs-toggle" => "modal",
					"data-bs-target" => "#projectpress-team-edit-modal-" . $team_id,
				]
			) .
			FormFieldHelper::button(
				__( "Delete", "projectpress" ),
				[
					"type" => "button",
					"class" => "btn btn-outline-danger btn-sm",
					"data-bs-toggle" => "modal",
					"data-bs-target" => "#projectpress-team-delete-modal",
					"data-team-id" => (string) $team_id,
					"data-team-name" => (string) $team["team_name"],
				]
			) .
			'</div>';
	}
	/**
	 * Renders the team modal for creating or editing a team.
	 *
	 * @param int|null $team_id The ID of the team to edit, or null to create a new team.
	 * @return void
	 * @since 1.0.0
	 */
	private function render_team_modal(?int $team_id = null): void {
		$team = $team_id ? $this->teams->find($team_id) : null;
		$modal_id = $team
			? "projectpress-team-edit-modal-" . $team_id
			: "projectpress-team-create-modal";
		$team_members = $team ? $this->teams->members($team_id) : [];
		$team_projects = $team ? $this->teams->projects($team_id) : [];
		?>
		<div class="modal fade" id="<?php echo esc_attr($modal_id); ?>" tabindex="-1" aria-hidden="true">
			<div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable">
				<div class="modal-content">
					<form method="post" action="<?php echo esc_url(admin_url("admin-post.php")); ?>">
						<div class="modal-header">
							<h5 class="modal-title"><?php echo $team ? esc_html__("Edit Team", "projectpress") : esc_html__("Create Team", "projectpress"); ?></h5>
							<button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="<?php esc_attr_e("Close", "projectpress"); ?>"></button>
						</div>
						<div class="modal-body">
							<?php echo FormFieldHelper::input(
								"action", 
								"projectpress_team_save", 
								[
									"type" => "hidden"
								]
							); ?>
							<?php echo FormFieldHelper::input(
								"team_id", 
								(string) ($team_id ?? 0), 
								[
									"type" => "hidden"
								]
							); ?>
							<?php wp_nonce_field("projectpress_team_save"); ?>
							<table class="form-table table align-middle mb-0" role="presentation">
								<tbody>
									<tr>
										<th scope="row">
											<?php echo FormFieldHelper::label(
												$modal_id . "-name", 
												__("Name", "projectpress"), 
												[
													"description" => __("The display name of the team.", "projectpress"), 
													"tooltip" => __("Used throughout project team assignments.", "projectpress")
												]
											); ?>
										</th>
										<td>
											<?php echo FormFieldHelper::text_input(
												"name", 
												$team ? (string) $team["team_name"] : "", 
												[
													"id" => $modal_id . "-name", 
													"required" => true, 
													"class" => "w-100"
												]
											); ?>
										</td>
									</tr>
									<tr>
										<th scope="row">
											<?php echo FormFieldHelper::label(
												$modal_id . "-slug", 
												__("Slug", "projectpress"), 
												[
													"description" => __("The URL-safe team identifier.", "projectpress"),
													"tooltip" => __("Used in URLs and links.", "projectpress")
												]
											); ?>
										</th>
										<td>
											<?php echo FormFieldHelper::text_input(
												"slug", 
												$team ? (string) $team["team_slug"] : "", 
												[
													"id" => $modal_id . "-slug", 
													"class" => "w-100"
												]
											); ?>
										</td>
									</tr>
									<tr>
										<th scope="row">
											<?php echo FormFieldHelper::label(
												$modal_id . "-owner", 
												__("Owner", "projectpress"), 
												[
													"description" => __("The WordPress user responsible for the team.", "projectpress"),
													"tooltip" => __("Select the user who will manage this team.", "projectpress")
												]
											); ?>
										</th>
										<td>
											<?php
											$user_options = ["" => __("Select an owner", "projectpress")];
											foreach (get_users(["orderby" => "display_name", "fields" => ["ID", "display_name"]]) as $user) {
												$user_options[(string) $user->ID] = $user->display_name;
											}
											echo FormFieldHelper::bootstrap_select(
												"owner_id", 
												[
													"id" => $modal_id . "-owner", 
													"data" => $user_options, 
													"selected" => $team ? (string) ($team["owner_id"] ?? "") : (string) get_current_user_id(), 
													"live_search" => true, 
													"width" => "100%"
												]
											);
											?>
										</td>
									</tr>
									<tr>
										<th scope="row">
											<?php echo FormFieldHelper::label(
												$modal_id . "-parent",
												__("Parent team", "projectpress"),
												[
													"description" => __("Optional parent team. Child teams are organised beneath their parent.", "projectpress")
												]
											); ?>
										</th>
										<td>
											<?php echo FormFieldHelper::bootstrap_select(
												"parent_id",
												[
													"id" => $modal_id . "-parent",
													"data" => $this->teams->hierarchy_choices((int) ($team_id ?? 0)),
													"selected" => $team ? (string) ($team["parent_id"] ?? "") : "",
													"live_search" => true,
													"width" => "100%",
												]
											); ?>
										</td>
									</tr>
									<tr>
										<th scope="row">
											<?php echo FormFieldHelper::label(
												$modal_id . "-status", 
												__("Status", "projectpress"), 
												[
													"description" => __("Controls whether the team is available.", "projectpress")
												]
											); ?>
										</th>
										<td>
											<?php echo FormFieldHelper::bootstrap_select(
												"status", 
												[
													"id" => $modal_id . "-status", 
													"data" => ["active" => __("Active", "projectpress"), "inactive" => __("Inactive", "projectpress")], 
													"selected" => $team ? (string) ($team["status"] ?? "active") : "active", 
													"width" => "100%"
												]
											); ?>
										</td>
									</tr>
									<tr>
										<th scope="row">
											<?php echo FormFieldHelper::label(
												$modal_id . "-description", 
												__("Description", "projectpress"), 
												[
													"description" => __("Optional team description.", "projectpress")
												]
											); ?>
										</th>
										<td>
											<?php echo FormFieldHelper::textarea(
												"description", 
												$team ? (string) $team["team_description"] : "", 
												[
													"id" => $modal_id . "-description", 
													"rows" => 4, 
													"class" => "w-100"
												]
											); ?>
										</td>
									</tr>
									<?php if ($team): ?>
										<tr>
											<th scope="row"><?php esc_html_e("Members", "projectpress"); ?></th>
											<td>
												<?php if (empty($team_members)): ?>
													<p class="text-secondary mb-0"><?php esc_html_e("No members assigned.", "projectpress"); ?></p>
												<?php else: ?>
													<?php foreach ($team_members as $member): ?>
														<?php $user = get_user_by("id", (int) $member["user_id"]); ?>
														<?php if ($user): ?>
															<div class="d-flex align-items-center justify-content-between gap-2 py-1">
																<div>
																	<strong><?php echo esc_html($user->display_name); ?></strong>
																	<small class="text-secondary d-block">
																		<?php echo esc_html($this->humanise((string) $member["member_role"])); ?>
																		&middot;
																		<?php echo esc_html($this->humanise((string) $member["member_status"])); ?>
																	</small>
																</div>
																<?php echo FormFieldHelper::button(
																	__( "Remove", "projectpress" ),
																	[
																		"type" => "submit",
																		"class" => "btn btn-outline-danger btn-sm",
																		"name" => "member_remove_user_id",
																		"value" => (string) (int) $member["user_id"],
																	]
																); ?>
															</div>
														<?php endif; ?>
													<?php endforeach; ?>
												<?php endif; ?>
												<div class="border-top mt-3 pt-3">
													<div class="row g-2 align-items-end">
														<div class="col-md-5">
															<?php
															echo FormFieldHelper::label(
																$modal_id . "-member-user",
																__("User", "projectpress")
															);
															$user_options = ["" => __("Select a user", "projectpress")];
															foreach (get_users(["orderby" => "display_name", "fields" => ["ID", "display_name"]]) as $user) {
																if ($team && absint($team["owner_id"] ?? 0) === absint($user->ID)) {
																	continue;
																}
																$user_options[(string) $user->ID] = $user->display_name;
															}
															echo FormFieldHelper::bootstrap_select(
																"member_user_id",
																[
																	"id" => $modal_id . "-member-user",
																	"data" => $user_options,
																	"selected" => "",
																	"live_search" => true,
																	"width" => "100%",
																]
															);
															?>
														</div>
														<div class="col-md-3">
															<?php
															echo FormFieldHelper::label(
																$modal_id . "-member-role",
																__("Role", "projectpress")
															);
															echo FormFieldHelper::bootstrap_select(
																"member_role",
																[
																	"id" => $modal_id . "-member-role",
																	"data" => [
																		"manager" => __("Manager", "projectpress"),
																		"member" => __("Member", "projectpress"),
																		"viewer" => __("Viewer", "projectpress"),
																	],
																	"selected" => "member",
																	"width" => "100%",
																]
															);
															?>
														</div>
														<div class="col-md-2">
															<?php
															echo FormFieldHelper::label(
																$modal_id . "-member-status",
																__("Status", "projectpress")
															);
															echo FormFieldHelper::bootstrap_select(
																"member_status",
																[
																	"id" => $modal_id . "-member-status",
																	"data" => [
																		"active" => __("Active", "projectpress"),
																		"inactive" => __("Inactive", "projectpress"),
																		"invited" => __("Invited", "projectpress"),
																	],
																	"selected" => "active",
																	"width" => "100%",
																]
															);
															?>
														</div>
														<div class="col-md-2">
															<?php echo FormFieldHelper::button(
																__( "Save", "projectpress" ),
																[
																	"type" => "submit",
																	"class" => "btn btn-primary w-100",
																	"name" => "member_action",
																	"value" => "save",
																]
															); ?>
														</div>
													</div>
												</div>
											</td>
										</tr>
										<tr>
											<th scope="row"><?php esc_html_e("Projects", "projectpress"); ?></th>
											<td>
												<?php if (empty($team_projects)): ?>
													<p class="text-secondary mb-0"><?php esc_html_e("No projects assigned.", "projectpress"); ?></p>
												<?php else: ?>
													<?php foreach ($team_projects as $assignment): ?>
														<?php $project = $this->projects->find((int) $assignment["project_id"]); ?>
														<?php if ($project): ?>
															<div><?php echo esc_html($project->get_name()); ?> <small class="text-secondary">(<?php echo esc_html($this->humanise((string) $assignment["team_role"])); ?>)</small></div>
														<?php endif; ?>
													<?php endforeach; ?>
												<?php endif; ?>
											</td>
										</tr>
									<?php endif; ?>
								</tbody>
							</table>
						</div>
						<div class="modal-footer">
							<?php echo FormFieldHelper::button(
								__( "Cancel", "projectpress" ), 
								[
									"type" => "button", 
									"class" => "btn btn-outline-secondary", 
									"data-bs-dismiss" => "modal"
								]
							); ?>
							<?php echo FormFieldHelper::button(
								$team ? __( "Update Team", "projectpress" ) : __( "Create Team", "projectpress" ), 
								[
									"type" => "submit", 
									"class" => "btn btn-primary"
								]
							); ?>
						</div>
					</form>
				</div>
			</div>
		</div>
		<?php
	}
	/**
     * Renders the team delete modal.
     *
     * @return void
     * @since 1.0.0
     */
	private function render_team_delete_modal(): void {
		?>
		<div class="modal fade" id="projectpress-team-delete-modal" tabindex="-1" aria-hidden="true">
			<div class="modal-dialog modal-dialog-centered">
				<div class="modal-content">
					<form method="post" action="<?php echo esc_url(admin_url("admin-post.php")); ?>">
						<div class="modal-header">
							<h5 class="modal-title"><?php esc_html_e("Delete Team", "projectpress"); ?></h5>
							<button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="<?php esc_attr_e("Close", "projectpress"); ?>"></button>
						</div>
						<div class="modal-body">
							<p data-team-delete-message>
								<?php esc_html_e("Are you sure you want to delete this team?", "projectpress"); ?>
							</p>
							<?php echo FormFieldHelper::input("action", "projectpress_team_delete", ["type" => "hidden"]); ?>
							<?php echo FormFieldHelper::input("team_id", "0", ["type" => "hidden", "attributes" => ["data-team-id" => ""]]); ?>
							<?php wp_nonce_field("projectpress_team_delete"); ?>
						</div>
						<div class="modal-footer">
							<?php echo FormFieldHelper::button(__( "Cancel", "projectpress" ), ["type" => "button", "class" => "btn btn-outline-secondary", "data-bs-dismiss" => "modal"]); ?>
							<?php echo FormFieldHelper::button(__( "Delete", "projectpress" ), ["type" => "submit", "class" => "btn btn-danger"]); ?>
						</div>
					</form>
				</div>
			</div>
		</div>
		<?php
	}
    /**
     * Handles saving a team.
     *
     * @return void
     * @since 1.0.0
     */
    public function handle_global_save(): void {
        check_admin_referer("projectpress_team_save");
        $team_id = RequestHelper::integer($_POST, "team_id", 0);
        $input = [
            "name" => RequestHelper::text($_POST, "name", ""),
            "slug" => RequestHelper::slug($_POST, "slug", ""),
            "description" => RequestHelper::text($_POST, "description", ""),
            "owner_id" => RequestHelper::integer($_POST, "owner_id", get_current_user_id()),
            "parent_id" => RequestHelper::integer($_POST, "parent_id", 0),
            "status" => RequestHelper::key($_POST, "status", "active"),
        ];
        $result = $team_id > 0
            ? $this->service->update($team_id, $input)
            : $this->service->create($input);
        if (!is_wp_error($result) && $team_id > 0) {
            $remove_user_id = RequestHelper::integer($_POST, "member_remove_user_id", 0);
            if ($remove_user_id > 0) {
                $result = $this->service->remove_member($team_id, $remove_user_id);
            } elseif ("save" === RequestHelper::key($_POST, "member_action", "")) {
                $result = $this->service->add_member(
                    $team_id,
                    RequestHelper::integer($_POST, "member_user_id", 0),
                    RequestHelper::key($_POST, "member_role", "member"),
                    RequestHelper::key($_POST, "member_status", "active"),
                );
            }
        }
        $this->redirect_global($result);
    }
    /**
     * Handles deleting a team.
     *
     * @return void
     * @since 1.0.0
     */
    public function handle_global_delete(): void {
        check_admin_referer("projectpress_team_delete");
        $team_id = RequestHelper::integer($_POST, "team_id", 0);
        $this->redirect_global($this->service->delete($team_id));
    }
    /**
     * Handles saving a team member.
     *
     * @return void
     * @since 1.0.0
     */
    public function handle_global_member_save(): void {
        check_admin_referer("projectpress_team_member_save");
        $result = $this->service->add_member(
            RequestHelper::integer($_POST, "team_id", 0),
            RequestHelper::integer($_POST, "user_id", 0),
            RequestHelper::key($_POST, "member_role", "member"),
        );
        $this->redirect_global($result);
    }
    /**
     * Handles assigning a project to a team.
     *
     * @return void
     * @since 1.0.0
     */
    public function handle_global_project_save(): void {
        check_admin_referer("projectpress_team_project_save");
        $result = $this->service->assign_project(
            RequestHelper::integer($_POST, "team_id", 0),
            RequestHelper::integer($_POST, "project_id", 0),
            RequestHelper::key($_POST, "team_role", "contributor"),
        );
        $this->redirect_global($result);
    }
    /**
     * Redirects after handling a team-related action.
     *
     * @param mixed $result The result of the action.
     * @return void
     * @since 1.0.0
     */
    private function redirect_global($result): void {
        $url = admin_url("admin.php?page=projectpress&group=project-manager&tab=teams");
        $url = is_wp_error($result)
            ? add_query_arg("team_error", rawurlencode($result->get_error_message()), $url)
            : add_query_arg("team_saved", "1", $url);

        wp_safe_redirect($url);
        exit();
    }
}
