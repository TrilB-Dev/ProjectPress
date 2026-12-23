<?php
/**
 * Reusable project identity header and workspace navigation.
 *
 * @package ProjectPress
 * @since 1.0.0
 */
//prettier-ignore
namespace ProjectPress\Admin\Manager\Projects;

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
                'tasks' => 'Tasks', 
                'milestones' => 'Milestones', 
                'planning' => 'Timeline', 
                'backlog' => 'Backlog'
            ],
            'Collaboration' => [
                'discussions' => 'Discussions', 
                'notes' => 'Notes', 
                'files' => 'Files', 
                'documents' => 'Documents', 
                'members' => 'Team'
            ],
            'Management' => [
                'governance' => 'Issues & Risks', 
                'reporting' => 'Reports', 
                'settings' => 'Settings'
            ],
        ];
        $groups = apply_filters('projectpress_workspace_header_groups', $groups, $project);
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
                            <div class="pp-project-header-badges">
                                <span class="pp-project-header-status">
                                    <?php echo esc_html(self::humanise($status)); ?>
                                </span>
                                <span class="pp-project-header-priority">
                                    <?php echo esc_html(self::humanise($priority)); ?>
                                </span>
                            </div>
                            <?php if (null !== $progress): ?>
                                <div class="pp-project-header-progress" aria-label="<?php esc_attr_e('Project progress', 'projectpress'); ?>">
                                    <span class="pp-project-header-progress-label">
                                        <?php esc_html_e('Overall Progress', 'projectpress'); ?>
                                    </span>
                                    <div class="progress" role="progressbar" aria-valuemin="0" aria-valuemax="100" aria-valuenow="<?php echo esc_attr((string) $progress); ?>">
                                        <div class="progress-bar" style="width:<?php echo esc_attr((string) $progress); ?>%"></div>
                                    </div>
                                    <strong><?php echo esc_html(number_format_i18n($progress, 0)); ?>%</strong>
                                </div>
                            <?php endif; ?>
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
                    <?php if (!empty($options['can_edit']) && !empty($options['edit_url'])): ?>
                        <a class="btn btn-outline-primary btn-sm" href="<?php echo esc_url($options['edit_url']); ?>">
                            <i class="fa-solid fa-gear" aria-hidden="true"></i> <?php esc_html_e('Project Settings', 'projectpress'); ?>
                        </a>
                    <?php endif; ?>
                </div>
            </div>
            <nav class="pp-project-header-nav" aria-label="<?php esc_attr_e('Project workspace sections', 'projectpress'); ?>">
                <a class="pp-project-header-nav-link <?php echo 'overview' === $active ? 'active' : ''; ?>" <?php echo 'overview' === $active ? 'aria-current="page"' : ''; ?> href="<?php echo esc_url($url('overview')); ?>">
                    <?php esc_html_e('Overview', 'projectpress'); ?>
                </a>
                <?php foreach ($groups as $group => $items): if (!is_array($items)) { continue; } ?>
                    <div class="dropdown">
                        <button type="button" class="pp-project-header-nav-link dropdown-toggle <?php echo isset($items[$active]) ? 'active' : ''; ?>" data-bs-toggle="dropdown" aria-expanded="false">
                            <?php echo esc_html((string) $group); ?>
                        </button>
                        <ul class="dropdown-menu">
                            <?php foreach ($items as $slug => $label): ?>
                                <li>
                                    <a class="dropdown-item <?php echo $active === $slug ? 'active' : ''; ?>" <?php echo $active === $slug ? 'aria-current="page"' : ''; ?> href="<?php echo esc_url($url((string) $slug)); ?>">
                                        <?php echo esc_html((string) $label); ?>
                                    </a>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                <?php endforeach; ?>
                <a class="pp-project-header-nav-link <?php echo 'activity' === $active ? 'active' : ''; ?>" <?php echo 'activity' === $active ? 'aria-current="page"' : ''; ?> href="<?php echo esc_url($url('activity')); ?>">
                    <?php esc_html_e('Activity', 'projectpress'); ?>
                </a>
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
