<?php
/**
 * ProjectPress contextual administration header.
 *
 * @package ProjectPress
 * @since 1.0.0
 */
//prettier-ignore
namespace ProjectPress\Admin\Manager\UI;

if (!defined('ABSPATH')) { 
    exit; 
}

final class Header {
    /**
     * Render the contextual administration header.
     *
     * @since 1.0.0
     */
    public static function render(): void {

        $group = isset($_GET['group']) ? sanitize_key(wp_unslash($_GET['group'])) : '';
        $tab = isset($_GET['tab']) ? sanitize_key(wp_unslash($_GET['tab'])) : '';
        $id = isset($_GET['id']) ? absint($_GET['id']) : 0;
        $wizard = isset($_GET['wizard']) ? sanitize_key(wp_unslash($_GET['wizard'])) : '';
        $title = __('Dashboard', 'projectpress');
        $subtitle = __('Your project management workspace.', 'projectpress');
        $icon = 'fa-gauge-high';

        if ('project-manager' === $group || 'projects' === $tab) {

            $title = 'new' === $wizard ? __('Create Project', 'projectpress') : ($id ? __('Project Workspace', 'projectpress') : __('Projects', 'projectpress'));
            $subtitle = 'new' === $wizard ? __('Set up your project step by step.', 'projectpress') : __('Manage projects, milestones, tasks and schedules.', 'projectpress');
            $icon = 'fa-folder-open';

        } elseif ('settings' === $group) {

            $title = __('Settings', 'projectpress');
            $subtitle = __('Configure ProjectPress.', 'projectpress');
            $icon = 'fa-gear';

        } elseif ('tools' === $group) {

            $title = __('Tools', 'projectpress');
            $subtitle = __('ProjectPress utilities.', 'projectpress');
            $icon = 'fa-screwdriver-wrench';

        }

        $new_project_url = add_query_arg(
            [
            'page'=>'projectpress',
            'group'=>'project-manager',
            'tab'=>'projects',
            'wizard'=>'new'
            ], 
            admin_url('admin.php')
        );
        $documentation_url = 'https://trilb.dev/collection/web-extension/wordpress/projectpress';
        $user = wp_get_current_user();
        $profile_url = get_edit_profile_url($user->ID);
        $calendar_url = add_query_arg(['page'=>'projectpress','group'=>'project-manager','tab'=>'calendar'], admin_url('admin.php'));
        $reports_url = add_query_arg(['page'=>'projectpress','group'=>'reports'], admin_url('admin.php'));
        ?>

        <header class="projectpress-header">
            <nav class="navbar navbar-expand-lg" aria-label="<?php esc_attr_e('ProjectPress header navigation', 'projectpress'); ?>">
                <div class="container-fluid projectpress-shell px-3 px-lg-4">
                    <div class="projectpress-header-context d-flex align-items-center gap-3">
                        <span class="projectpress-header-icon" aria-hidden="true"><i class="fa-solid <?php echo esc_attr($icon); ?>"></i></span>
                        <div class="projectpress-header-copy">
                            <strong><?php echo esc_html($title); ?></strong>
                            <small><?php echo esc_html($subtitle); ?></small>
                        </div>
                    </div>
                    <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#projectpress-header-menu" aria-controls="projectpress-header-menu" aria-expanded="false" aria-label="<?php esc_attr_e('Toggle header actions', 'projectpress'); ?>"><span class="navbar-toggler-icon"></span></button>
                    <div class="collapse navbar-collapse" id="projectpress-header-menu">
                        <div class="projectpress-header-actions ms-auto d-flex flex-wrap align-items-center gap-2">
                            <a class="btn projectpress-header-create" href="<?php echo esc_url($new_project_url); ?>">
                                <i class="fa-solid fa-plus" aria-hidden="true"></i> <?php esc_html_e('New Project', 'projectpress'); ?>
                            </a>
                            <a class="projectpress-header-action" href="<?php echo esc_url($calendar_url); ?>" aria-label="<?php esc_attr_e('Calendar', 'projectpress'); ?>" title="<?php esc_attr_e('Calendar', 'projectpress'); ?>"><i class="fa-regular fa-calendar-days" aria-hidden="true"></i></a>
                            <a class="projectpress-header-action" href="<?php echo esc_url($reports_url); ?>" aria-label="<?php esc_attr_e('Reports', 'projectpress'); ?>" title="<?php esc_attr_e('Reports', 'projectpress'); ?>"><i class="fa-solid fa-chart-column" aria-hidden="true"></i></a>
                            <a class="projectpress-header-action" href="<?php echo esc_url($documentation_url); ?>" target="_blank" rel="noopener noreferrer" aria-label="<?php esc_attr_e('Documentation (opens in new tab)', 'projectpress'); ?>" title="<?php esc_attr_e('Documentation', 'projectpress'); ?>">
                                <i class="fa-regular fa-circle-question" aria-hidden="true"></i>
                            </a>
                            <a class="projectpress-header-action" href="<?php echo esc_url('https://trilb.dev/support'); ?>" target="_blank" rel="noopener noreferrer" aria-label="<?php esc_attr_e('Support (opens in new tab)', 'projectpress'); ?>" title="<?php esc_attr_e('Support', 'projectpress'); ?>">
                                <i class="fa-solid fa-life-ring" aria-hidden="true"></i>
                            </a>
                            <a class="projectpress-header-user d-inline-flex align-items-center gap-2" href="<?php echo esc_url($profile_url); ?>" aria-label="<?php esc_attr_e('Edit profile', 'projectpress'); ?>">
                                <?php echo get_avatar($user->ID, 30, '', '', ['class' => 'rounded-circle']); ?>
                                <span><?php echo esc_html($user->display_name); ?></span>
                                <i class="fa-solid fa-chevron-down" aria-hidden="true"></i>
                            </a>
                        </div>
                    </div>
                </div>
            </nav>
        </header>
        <?php
    }
}
