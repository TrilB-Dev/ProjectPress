<?php
/**
 * Reusable project identity header and workspace navigation.
 *
 * @package ProjectPress
 * @since 1.0.0
 */
//prettier-ignore
namespace ProjectPress\Admin\Manager\Projects;
use ProjectPress\Includes\Plugins\FontAwesome\Includes\Functions\Helpers\FAHelper;
use ProjectPress\Includes\Functions\Helpers\ClassificationBadgeHelper;

if (!defined('ABSPATH')) { 
    exit; 
}

final class ProjectWorkspaceHeader {
    /**
     * Render once above any project workspace page.
     *
     * @param object $project Existing ProjectPress domain project.
     * @param string $active Active workspace section.
     * @param array $options Optional 'progress' (0-100), 'verified', 'can_edit', 'edit_url'.
     */
    public static function render($project, string $active = 'overview', array $options = []): void {
        $id = absint($project->get_id());
        $name = (string) $project->get_name();
        $key = (string) $project->get_key();
        $description = (string) $project->get_description();
        $status = (string) $project->get_status();
        $priority = (string) $project->get_priority();
        $owner_id = absint($project->get_owner_id());
        $owner = $owner_id ? get_user_by('id', $owner_id) : false;
        $progress = isset($options['progress']) && is_numeric($options['progress'])
            ? max(0, min(100, (float) $options['progress'])) : null;
        if (null !== $progress && empty($options['verified'])) { $progress = min(99, $progress); }
        $groups = [
            'Work' => [
                'tasks' => [
                    'label' => 'Tasks',
                    'icon' => 'list-check',
                ],
                'backlog' => [
                    'label' => 'Backlog',
                    'icon' => 'layer-group',
                ],
                'milestones' => [
                    'label' => 'Milestones',
                    'icon' => 'flag',
                ],
                'planning' => [
                    'label' => 'Timeline',
                    'icon' => 'timeline',
                ],
                'calendar' => [
                    'label' => 'Calendar',
                    'icon' => 'calendar',
                ],
                'requirements' => [
                    'label' => 'Requirements',
                    'icon' => 'clipboard-list',
                ],
                'features' => [
                    'label' => 'Features',
                    'icon' => 'puzzle-piece',
                ],
                'user-stories' => [
                    'label' => 'User Stories',
                    'icon' => 'book-open',
                ],
            ],

            'Collaboration' => [
                'discussions' => [
                    'label' => 'Discussions',
                    'icon' => 'comments',
                ],
                'notes' => [
                    'label' => 'Notes',
                    'icon' => 'note-sticky',
                ],
                'files' => [
                    'label' => 'Files',
                    'icon' => 'folder-open',
                ],
                'documents' => [
                    'label' => 'Documents',
                    'icon' => 'file-lines',
                ],
                'members' => [
                    'label' => 'Team',
                    'icon' => 'people-group',
                ],
                'communication' => [
                    'label' => 'Communication',
                    'icon' => 'envelope',
                ],
            ],

            'Management' => [
                'governance' => [
                    'label' => 'Issues & Risks',
                    'icon' => 'shield-halved',
                ],
                'cost' => [
                    'label' => 'Costs & Budget',
                    'icon' => 'money-bill',
                ],
                'sbom' => [
                    'label' => 'Software Components',
                    'icon'  => 'boxes-stacked',
                ],
                'quality' => [
                    'label' => 'Quality',
                    'icon' => 'clipboard-check',
                ],
                'delivery' => [
                    'label' => 'Delivery',
                    'icon' => 'truck-fast',
                ],
                'composition' => [
                    'label' => 'Composition',
                    'icon' => 'cubes',
                ],
                'reporting' => [
                    'label' => 'Reports',
                    'icon' => 'chart-line',
                ],
            ],
        ];
        $actions = [
            'activity' => [
                'label' => __('Activity', 'projectpress'),
                'icon' => 'clock-rotate-left',
            ],
            'settings' => [
                'label' => __('Settings', 'projectpress'),
                'icon' => 'gear',
            ],
        ];
        $groups = apply_filters('projectpress_workspace_header_groups', $groups, $project);
        $actions = apply_filters('projectpress_workspace_header_actions', $actions, $project);
        $base = admin_url('admin.php');
        $url = static function (string $section) use ($id, $base): string {
            return add_query_arg([
                'page' => 'projectpress', 
                'group' => 'project-manager',
                'tab' => 'projects', 
                'id' => $id, 
                'p' => $section,
            ], $base);
        };
        ?>
        <section class="pp-project-header" aria-label="<?php esc_attr_e('Project information and navigation', 'projectpress'); ?>">
            <div class="pp-project-header-main">
                <div class="pp-project-header-identity">
                    <div class="pp-project-header-mark" aria-hidden="true"><i class="fa-solid fa-folder-open"></i></div>
                    <div class="pp-project-header-copy">
                        <div class="pp-project-header-title-row">
                            <h2>
                                <?php echo esc_html($name); ?>
                                <?php if ($key): ?>
                                    <span class="pp-project-header-key">
                                        <?php echo esc_html($key); ?>
                                    </span>
                                <?php endif; ?>
                            </h2>
                            
                        </div>
                        <?php if ($description): ?>
                            <p>
                                <?php echo esc_html($description); ?>
                            </p>
                        <?php endif; ?>
                        <?php if ($owner): ?>
                            <div class="pp-project-header-owner">
                                <?php echo get_avatar(
                                    $owner_id, 24, '', '', [
                                        'class'=>'rounded-circle'
                                    ]
                                ); ?>
                                <span>
                                    <?php echo esc_html($owner->display_name); ?>
                                </span>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
                <div class="pp-project-header-aside">
                    <div class="pp-project-header-badges">
                        <span class="pp-project-header-status">
                            <?php echo ClassificationBadgeHelper::render("pp_status", $status); ?>
                        </span>
                        <span class="pp-project-header-priority">
                            <?php echo ClassificationBadgeHelper::render("pp_priority", $priority); ?>
                        </span>
                    </div>
                    <div class="pp-project-header-progress" aria-label="<?php esc_attr_e('Project progress', 'projectpress'); ?>">
                        <span class="pp-project-header-progress-label">
                            <?php esc_html_e('Overall Progress', 'projectpress'); ?>
                        </span>
                        <div class="progress" role="progressbar" aria-valuemin="0" aria-valuemax="100" aria-valuenow="<?php echo esc_attr((string) $progress); ?>">
                            <div class="progress-bar" style="width:<?php echo esc_attr((string) $progress); ?>%"></div>
                        </div>
                        <strong><?php echo esc_html(number_format_i18n($progress, 0)); ?>%</strong>
                    </div>
                </div>
            </div>
            <nav class="pp-project-header-nav" aria-label="<?php esc_attr_e('Project workspace sections', 'projectpress'); ?>">
                <a class="pp-project-header-nav-link <?php echo 'overview' === $active ? 'active' : ''; ?>" <?php echo 'overview' === $active ? 'aria-current="page"' : ''; ?> href="<?php echo esc_url($url('overview')); ?>">
                    <?php echo FAHelper::icon('house', ['class' => 'pp-project-header-nav-icon']); ?>
                    <?php esc_html_e('Overview', 'projectpress'); ?>
                </a>
                <?php 
                    foreach ($groups as $group => $items): 
                        if (!is_array($items)) { 
                            continue; 
                        } 
                ?>
                    <div class="dropdown">
                        <button type="button" class="pp-project-header-nav-link dropdown-toggle <?php echo isset($items[$active]) ? 'active' : ''; ?>" data-bs-toggle="dropdown" aria-expanded="false">
                            <?php
                                $group_icon = 'Work' === $group ? 'diagram-project' : ('Collaboration' === $group ? 'users' : ('Management' === $group ? 'gear' : 'folder'));
                                echo FAHelper::icon($group_icon, ['class' => 'pp-project-header-nav-icon']);
                            ?>
                            <?php echo esc_html((string) $group); ?>
                        </button>
                        <ul class="dropdown-menu">
                            <?php foreach ($items as $slug => $label): ?>
                                <?php
                                    $item = is_array($label) ? $label : [
                                        'label' => $label,
                                        'icon' => 'circle',
                                    ];
                                    $item_label = (string) ($item['label'] ?? $slug);
                                    $item_icon = (string) ($item['icon'] ?? 'circle');
                                ?>
                                <li>
                                    <a class="dropdown-item <?php echo $active === $slug ? 'active' : ''; ?>" <?php echo $active === $slug ? 'aria-current="page"' : ''; ?> href="<?php echo esc_url($url((string) $slug)); ?>">
                                        <?php echo FAHelper::icon($item_icon, ['class' => 'me-2']); ?>
                                        <?php echo esc_html($item_label); ?>
                                    </a>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                <?php endforeach; ?>
                <div class="pp-project-header-actions">
                    <button
                        type="button"
                        class="pp-project-header-nav-link"
                        data-bs-toggle="modal"
                        data-bs-target="#projectpress-task-wizard-<?php echo esc_attr((string) $id); ?>"
                    >
                        <?php echo FAHelper::icon('plus', ['class' => 'pp-project-header-nav-icon']); ?>
                        <?php esc_html_e('New Task', 'projectpress'); ?>
                    </button>
                    <a class="pp-project-header-nav-link" href="<?php echo esc_url($url('milestones') . '#milestone-title'); ?>">
                        <?php echo FAHelper::icon('plus', ['class' => 'pp-project-header-nav-icon']); ?>
                        <?php esc_html_e('New Milestone', 'projectpress'); ?>
                    </a>
                    <div class="dropdown">
                        <button type="button" class="pp-project-header-nav-link dropdown-toggle" data-bs-toggle="dropdown" aria-expanded="false">
                            <?php echo FAHelper::icon('ellipsis', ['class' => 'pp-project-header-nav-icon']); ?>
                            <?php esc_html_e('Actions', 'projectpress'); ?>
                        </button>
                        <ul class="dropdown-menu">
                            <?php foreach ($actions as $slug => $label): ?>
                                <li>
                                    <?php
                                    $definition = is_array($label) ? $label : ['label' => $label, 'icon' => 'circle'];
                                    $action_label = (string) ($definition['label'] ?? $slug);
                                    $action_icon = (string) ($definition['icon'] ?? 'circle');
                                    $action_url = !empty($definition['url']) ? (string) $definition['url'] : $url((string) $slug);
                                    ?>
                                    <a class="dropdown-item <?php echo $active === $slug ? 'active' : ''; ?>" <?php echo $active === $slug ? 'aria-current="page"' : ''; ?> href="<?php echo esc_url($action_url); ?>">
                                        <?php echo FAHelper::icon($action_icon, ['class' => 'me-2']); ?>
                                        <?php echo esc_html($action_label); ?>
                                    </a>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                </div>
            </nav>
        </section>
        <?php
    }
    /**
     * Humanise a string by replacing underscores and hyphens with spaces and capitalising words.
     *
     * @param string $value The string to humanise.
     * @return string The humanised string.
     * @since 1.0.0
     */
    private static function humanise(string $value): string {
        return '' !== $value ? ucwords(str_replace(['_', '-'], ' ', $value)) : __('Not set', 'projectpress');
    }
}
