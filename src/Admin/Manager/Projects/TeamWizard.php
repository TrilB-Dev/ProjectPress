<?php
/**
 * Two-stage team creation modal, content only.
 *
 * @package ProjectPress
 * @subpackage Admin\Manager\Projects
 * @since 1.0.0
 */
//prettier-ignore
namespace ProjectPress\Admin\Manager\Projects;

use ProjectPress\Includes\Functions\Helpers\FormFieldHelper;

if (!defined('ABSPATH')) { 
    exit; 
}
final class TeamWizard {
    /**
     * Render the team creation wizard modal.
     * 
     * @param int $project_id Current project.
     * @param array $parents [id => team name] project-eligible parents.
     * @param array $managers [user_id => display name] eligible managers.
     * @param array $users List of ['id','name','email','roles'=>[], 'teams'=>[]].
     * @param array $options can_create, action_url, selected_manager.
     * @return void
     * @since 1.0.0
     */
    public static function render(int $project_id, array $parents, array $managers, array $users, array $options = []): void {
        if ($project_id < 1 || empty($options['can_create'])) return;
        $team = is_array($options['team'] ?? null) ? $options['team'] : null;
        $editing = null !== $team;
        $team_id = $editing ? absint($team['id'] ?? 0) : 0;
        $id = $editing
            ? 'pp-team-wizard-edit-' . $team_id
            : 'pp-team-wizard-' . $project_id;
        $parents = [0 => __('No Parent Team', 'projectpress')] + $parents;
        $managers = ['' => __('Select a manager', 'projectpress')] + $managers;
        $selected_manager = $editing
            ? absint($team['owner_id'] ?? 0)
            : absint($options['selected_manager'] ?? 0);
        $selected_parent = $editing ? absint($team['parent_id'] ?? 0) : 0;
        $team_member_ids = array_values(array_unique(array_filter(array_map(
            'absint',
            (array) ($options['member_ids'] ?? [])
        ))));
        $parent_member_ids = (array) ($options['parent_member_ids'] ?? []);
        $action = $editing
            ? 'projectpress_team_wizard_update'
            : 'projectpress_team_wizard_create';
        $nonce_action = $editing
            ? 'projectpress_team_wizard_update_' . $project_id . '_' . $team_id
            : 'projectpress_team_wizard_create_' . $project_id;
        $heading = $editing ? __('Manage Team', 'projectpress') : __('Create Team Wizard', 'projectpress');
        $intro = $editing
            ? __('Update the team details and membership.', 'projectpress')
            : __('Set up a team, then select its members.', 'projectpress');
        ?>
        <div class="modal fade pp-team-wizard" id="<?php echo esc_attr($id); ?>" tabindex="-1" aria-labelledby="<?php echo esc_attr($id . '-heading'); ?>" aria-hidden="true" data-pp-team-wizard>
            <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable">
                <div class="modal-content">
                    <form method="post" action="<?php echo esc_url($options['action_url'] ?? admin_url('admin-post.php')); ?>" data-team-wizard-form novalidate>
                        <div class="modal-header">
                            <div>
                                <h2 class="modal-title fs-5" id="<?php echo esc_attr($id . '-heading'); ?>">
                                    <?php echo esc_html($heading); ?>
                                </h2>
                                <p class="small text-secondary mb-0">
                                    <?php echo esc_html($intro); ?>
                                </p>
                            </div>
                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                        </div>
                        <div class="pp-team-wizard-steps">
                            <span data-step-indicator="0" class="active">1. <?php esc_html_e('Team Information', 'projectpress'); ?></span>
                            <span data-step-indicator="1">2. <?php esc_html_e('Team Members', 'projectpress'); ?></span>
                        </div>
                        <div class="modal-body">
                            <?php echo FormFieldHelper::input('action', $action, ['type' => 'hidden']); ?>
                            <?php echo FormFieldHelper::input('project_id', (string)$project_id, ['type' => 'hidden']); ?>
                            <?php echo FormFieldHelper::input(
                                'parent_member_map',
                                (string) wp_json_encode($parent_member_ids),
                                ['type' => 'hidden', 'attributes' => ['data-parent-member-map' => '']]
                            ); ?>
                            <?php if ($editing): ?>
                                <?php echo FormFieldHelper::input('team_id', (string)$team_id, ['type' => 'hidden']); ?>
                            <?php endif; ?>
                            <?php wp_nonce_field($nonce_action); ?>
                            <section data-wizard-step="0">
                                <div class="row g-4">
                                    <div class="col-md-3">
                                        <div class="pp-team-wizard-intro">
                                            <i class="fa-solid fa-users" aria-hidden="true"></i>
                                            <h3 class="h6 mt-3"><?php esc_html_e('Team Information', 'projectpress'); ?></h3>
                                            <p class="small mb-0"><?php esc_html_e('Enter the details for your new team.', 'projectpress'); ?></p>
                                        </div>
                                    </div>
                                    <div class="col-md-9">
                                        <div class="row g-3">
                                            <div class="col-md-6">
                                                <?php echo FormFieldHelper::label(
                                                    $id.'-name', 
                                                    __('Team Name', 'projectpress')
                                                ); ?> <span class="text-danger">*</span>
                                                <?php echo FormFieldHelper::text_input(
                                                    'name', 
                                                    $editing ? (string) ($team['team_name'] ?? '') : '',
                                                    [
                                                        'id' => $id.'-name',
                                                        'required' => true,
                                                        'maxlength' => 200,
                                                        'class' => 'w-100'
                                                    ]
                                                ); ?>
                                            </div>
                                            <div class="col-md-6">
                                                <?php echo FormFieldHelper::label(
                                                    $id.'-parent', 
                                                    __('Team Parent', 'projectpress')
                                                ); ?>
                                                <?php echo FormFieldHelper::bootstrap_select(
                                                    'parent_id', 
                                                    [
                                                        'id' => $id.'-parent',
                                                        'data' => $parents,
                                                        'selected' => (string) $selected_parent,
                                                        'live_search' => true,
                                                        'width' => '100%',
                                                        'container' => 'body'
                                                    ]
                                                ); ?>
                                            </div>
                                            <div class="col-md-6">
                                                <?php echo FormFieldHelper::label(
                                                    $id.'-description', 
                                                    __('Description', 'projectpress')
                                                ); ?>
                                                <?php echo FormFieldHelper::textarea(
                                                    'description', 
                                                    $editing ? (string) ($team['team_description'] ?? '') : '',
                                                    [
                                                        'id' => $id.'-description',
                                                        'rows' => 5,
                                                        'placeholder' => __('Enter team description','projectpress'),
                                                        'class' => 'w-100'
                                                    ]
                                                ); ?>
                                            </div>
                                            <div class="col-md-6">
                                                <?php echo FormFieldHelper::label(
                                                    $id.'-manager', 
                                                    __('Team leader', 'projectpress')
                                                ); ?> <span class="text-danger">*</span>
                                                <?php echo FormFieldHelper::bootstrap_select(
                                                    'manager_id', 
                                                    [
                                                        'id' => $id.'-manager',
                                                        'data' => $managers,
                                                        'selected' => (string) $selected_manager,
                                                        'live_search' => true,
                                                        'width' => '100%',
                                                        'container' => 'body',
                                                        'required' => true
                                                    ]
                                                ); ?>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </section>
                            <section data-wizard-step="1" hidden>
                                <div class="row g-4">
                                    <div class="col-md-3">
                                        <div class="pp-team-wizard-intro">
                                            <i class="fa-solid fa-user-group" aria-hidden="true"></i>
                                            <h3 class="h6 mt-3">
                                                <?php esc_html_e('Team Members', 'projectpress'); ?>
                                            </h3>
                                            <p class="small mb-0">
                                                <?php esc_html_e('Select users to add. The manager is included automatically.', 'projectpress'); ?>
                                            </p>
                                        </div>
                                    </div>
                                    <div class="col-md-9">
                                        <div class="pp-team-wizard-filters d-flex flex-wrap gap-2 align-items-center mb-3">
                                            <label class="visually-hidden" for="<?php echo esc_attr($id.'-search'); ?>">
                                                <?php esc_html_e('Search users', 'projectpress'); ?>
                                            </label>
                                            <input type="search" class="form-control" id="<?php echo esc_attr($id.'-search'); ?>" data-user-search placeholder="<?php esc_attr_e('Search name or email…', 'projectpress'); ?>">
                                            <label class="visually-hidden" for="<?php echo esc_attr($id.'-role'); ?>">
                                                <?php esc_html_e('Role', 'projectpress'); ?>
                                            </label>
                                            <select class="form-select" id="<?php echo esc_attr($id.'-role'); ?>" data-role-filter>
                                                <option value="">All roles</option>
                                                <?php 
                                                    $roles=[]; 
                                                    foreach ($users as $user) 
                                                        foreach ((array)($user['roles'] ?? []) as $role) 
                                                            $roles[(string)$role]=true; 
                                                                foreach (array_keys($roles) as $role): ?>
                                                    <option value="<?php echo esc_attr($role); ?>">
                                                        <?php echo esc_html($role); ?>
                                                    </option>
                                                <?php endforeach; ?>
                                            </select>
                                            <button type="button" class="btn btn-link btn-sm" data-select-all>
                                                <?php esc_html_e('Select All', 'projectpress'); ?>
                                            </button>
                                            <button type="button" class="btn btn-link btn-sm" data-deselect-all>
                                                <?php esc_html_e('Deselect All', 'projectpress'); ?>
                                            </button>
                                        </div>
                                        <div class="row g-2 pp-team-user-grid" data-user-grid>
                                            <?php foreach ($users as $user): 
                                                $uid=absint($user['id'] ?? 0); 
                                                if (!$uid) continue; 
                                                $name=(string)($user['name'] ?? ''); 
                                                $email=(string)($user['email'] ?? ''); 
                                                $user_roles=(array)($user['roles'] ?? []); 
                                                $teams=(array)($user['teams'] ?? []); 
                                                $eligible_parent_ids = ['0'];
                                                foreach ($parent_member_ids as $parent_id => $member_ids) {
                                                    if (isset($member_ids[$uid])) {
                                                        $eligible_parent_ids[] = (string) absint($parent_id);
                                                    }
                                                }
                                            ?>
                                                <div class="col-12 col-lg-6" data-user-item data-user-name="<?php echo esc_attr(strtolower($name.' '.$email)); ?>" data-user-roles="<?php echo esc_attr('|'.implode('|',array_map('strval',$user_roles)).'|'); ?>" data-user-parent-ids="<?php echo esc_attr('|'.implode('|',array_values(array_unique($eligible_parent_ids))).'|'); ?>">
                                                    <label class="pp-team-user-card">
                                                        <input type="checkbox" class="form-check-input" name="member_ids[]" value="<?php echo esc_attr((string)$uid); ?>" data-member-checkbox <?php checked($editing && in_array($uid, $team_member_ids, true)); ?>>
                                                        <span class="pp-team-user-avatar">
                                                            <?php echo get_avatar($uid,42); ?>
                                                        </span>
                                                        <span class="pp-team-user-info">
                                                            <strong>
                                                                <?php echo esc_html($name); ?>
                                                            </strong>
                                                            <span class="pp-team-user-roles">
                                                                <?php echo esc_html(implode(', ',$user_roles)); ?>
                                                            </span>
                                                            <small>
                                                                <?php echo esc_html($email); ?>
                                                            </small>
                                                            <small>
                                                                <?php esc_html_e('Teams:', 'projectpress'); ?> <?php echo esc_html($teams ? implode(', ',$teams) : 'None'); ?>
                                                            </small>
                                                        </span>
                                                    </label>
                                                </div>
                                            <?php endforeach; ?>
                                        </div>
                                        <p class="small text-secondary mt-3 mb-0" data-selection-count aria-live="polite">0 users selected</p>
                                    </div>
                                </div>
                            </section>
                            <div class="alert alert-danger mt-3" data-wizard-error role="alert" hidden></div>
                        </div>
                        <div class="modal-footer">
                            <?php echo FormFieldHelper::button(
                                __('Cancel', 'projectpress'),
                                [
                                    'type' => 'button',
                                    'class' => 'btn btn-outline-secondary me-auto',
                                    'data-bs-dismiss' => 'modal',
                                ],
                            );
                            ?>
                            <?php echo FormFieldHelper::button(
                                __('Previous', 'projectpress'),
                                [
                                    'type' => 'button',
                                    'class' => 'btn btn-outline-secondary',
                                    'data-wizard-prev' => true,
                                    'hidden' => true,
                                ]
                            );
                            ?>
                            <?php echo FormFieldHelper::button(
                                __('Next', 'projectpress'),
                                [
                                    'type' => 'button',
                                    'class' => 'btn btn-primary',
                                    'data-wizard-next' => true,
                                ]
                            );
                            ?>
                            <?php echo FormFieldHelper::button(
                                $editing ? __('Update Team', 'projectpress') : __('Create Team', 'projectpress'),
                                [
                                    'type' => 'submit',
                                    'class' => 'btn btn-primary',
                                    'data-wizard-submit' => true,
                                    'hidden' => true,
                                ]
                            );
                            ?>
                        </div>
                    </form>
                </div>
            </div>
        </div>
        <?php
    }
}
