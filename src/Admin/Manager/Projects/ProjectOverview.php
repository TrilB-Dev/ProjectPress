<?php
/**
 * ProjectPress workspace overview.
 * 
 * @package ProjectPress
 * @subpackage Admin/Manager/Projects
 * @since 1.0.0
 */
//prettier-ignore
namespace ProjectPress\Admin\Manager\Projects;

use ProjectPress\Includes\Functions\Helpers\ChartJSHelper;

if (!defined('ABSPATH')) { 
    exit; 
}

final class ProjectOverview {
    /**
     * Render the dashboard. Values come from the projectpress_overview_data filter.
     * No invented financial figures are displayed.
     *
     * @param int $project_id Current project ID.
     * @param string $project_name Project title.
     */
    public function render(int $project_id, string $project_name = ''): void {
        $defaults = [
            'progress' => null, 
            'tasks_total' => null, 
            'tasks_done' => null,
            'tasks_review' => null, 
            'milestones_total' => null, 
            'milestones_done' => null,
            'overdue' => null, 
            'budget' => null, 
            'spent' => null,
            'task_status' => [], 
            'milestone_status' => [],
            'budget_comparison' => [], 
            'progress_history' => [],
            'cost_breakdown' => [], 
            'deadlines' => [], 
            'activity' => [],
            'currency' => 'GBP',
        ];
        $provided = apply_filters('projectpress_overview_data', [], $project_id);
        $data = array_merge($defaults, is_array($provided) ? $provided : []);
        $widgets = [
            'progress' => ['Overall progress', 'stat', 3],
            'tasks' => ['Tasks', 'stat', 3],
            'milestones' => ['Milestones', 'stat', 3],
            'budget' => ['Budget', 'stat', 3],
            'deadlines_count' => ['Overdue work', 'stat', 3],
            'task_status' => ['Task status', 'chart', 4],
            'milestone_status' => ['Milestone progress', 'chart', 4],
            'budget_comparison' => ['Budget versus actual', 'chart', 4],
            'progress_history' => ['Progress over time', 'chart', 4],
            'cost_breakdown' => ['Cost breakdown', 'chart', 4],
            'deadlines' => ['Upcoming deadlines', 'list', 4],
            'activity' => ['Recent activity', 'list', 4],
        ];

        $id = 'pp-overview-' . $project_id;
        $url = static function (string $section) use ($project_id): string {

            return add_query_arg(['page' => 'projectpress', 'group' => 'project-manager', 'tab' => 'projects', 'id' => $project_id, 'p' => $section], admin_url('admin.php'));

        };
        ?>
        <section class="pp-overview" id="<?php echo esc_attr($id); ?>" data-project="<?php echo esc_attr((string) $project_id); ?>">
            <div class="pp-overview-toolbar">
                <div><h2 class="h4 mb-1"><?php esc_html_e('Project Overview', 'projectpress'); ?></h2>
                <p class="text-secondary mb-0"><?php echo esc_html($project_name); ?> · <?php esc_html_e('Your project at a glance', 'projectpress'); ?></p></div>
                <div class="d-flex gap-2 flex-wrap">
                    <button type="button" class="btn btn-outline-primary" data-pp-customise aria-expanded="false"><?php esc_html_e('Customise dashboard', 'projectpress'); ?></button>
                    <button type="button" class="btn btn-outline-secondary" data-pp-reset hidden><?php esc_html_e('Reset layout', 'projectpress'); ?></button>
                </div>
            </div>
            <div class="pp-overview-picker" data-pp-picker hidden aria-label="Dashboard widgets">
                <strong><?php esc_html_e('Show or hide cards', 'projectpress'); ?></strong>
                <div class="pp-overview-options">
                    <?php foreach ($widgets as $key => $widget): ?>
                        <label>
                            <input type="checkbox" data-pp-toggle="<?php echo esc_attr($key); ?>" checked> <?php echo esc_html($widget[0]); ?>
                        </label>
                    <?php endforeach; ?>
                </div>
                <p class="small text-secondary mb-0"><?php esc_html_e('Use the arrows to reorder cards. Layout is saved in this browser for this project.', 'projectpress'); ?></p>
            </div>
            <div class="pp-overview-grid" data-pp-grid>
                <?php foreach ($widgets as $key => $widget):
                    [$title, $type, $width] = $widget;
                    $value = null;
                    if ($key === 'progress') { 
                        $value = is_numeric(
                            $data['progress']
                        ) ? min(
                            99, 
                            max(
                                0, 
                                (float) $data['progress']
                            )
                        ) . '%' : null; 
                    }
                    if ($key === 'tasks') { 
                        $value = $data['tasks_total']; 
                    }
                    if ($key === 'milestones') { 
                        $value = $data['milestones_total']; 
                    }
                    if ($key === 'deadlines_count') { 
                        $value = $data['overdue']; 
                    }
                    if ($key === 'budget' && is_numeric($data['budget'])) { 
                        $value = $this->money((float) $data['budget'], (string) $data['currency']); 
                    }
                    $link = in_array(
                        $key, 
                        [
                            'tasks', 
                            'task_status'
                        ], 
                        true
                    ) ? 'tasks' : (
                        in_array(
                            $key, 
                            [
                                'milestones', 
                                'milestone_status'
                                ], 
                            true
                        ) ? 'milestones' : 'overview'
                    );
                    ?>
                    <article class="pp-overview-card" data-pp-widget="<?php echo esc_attr($key); ?>" data-width="<?php echo esc_attr((string) $width); ?>">
                        <header class="pp-overview-card-head">
                            <h3 class="h6 mb-0"><?php echo esc_html($title); ?></h3>
                            <div class="pp-overview-card-tools" hidden>
                                <button type="button" data-pp-move="-1" aria-label="Move <?php echo esc_attr($title); ?> earlier">←</button>
                                <button type="button" data-pp-move="1" aria-label="Move <?php echo esc_attr($title); ?> later">→</button>
                                <button type="button" data-pp-resize aria-label="Resize <?php echo esc_attr($title); ?>">↔</button>
                                <button type="button" data-pp-hide aria-label="Hide <?php echo esc_attr($title); ?>">×</button>
                            </div>
                        </header>
                        <?php if ($type === 'stat'): ?>
                            <div class="pp-overview-number"><?php echo $value === null ? '—' : esc_html((string) $value); ?></div>
                            <?php if ($key === 'progress'): ?><p class="small text-secondary mb-0"><?php esc_html_e('Awaiting verification before 100%', 'projectpress'); ?></p><?php endif; ?>
                            <?php if ($key === 'tasks' && is_numeric($data['tasks_done'])): ?><p class="small text-secondary mb-0"><?php echo esc_html((string) $data['tasks_done']); ?> completed · <?php echo esc_html((string) ($data['tasks_review'] ?? 0)); ?> in review</p><?php endif; ?>
                            <?php if ($key === 'milestones' && is_numeric($data['milestones_done'])): ?><p class="small text-secondary mb-0"><?php echo esc_html((string) $data['milestones_done']); ?> achieved</p><?php endif; ?>
                            <?php if ($key === 'budget' && is_numeric($data['spent'])): ?><p class="small text-secondary mb-0"><?php echo esc_html($this->money((float) $data['spent'], (string) $data['currency'])); ?> spent</p><?php endif; ?>
                            <?php if ($value === null): ?><p class="small text-secondary mb-0"><?php esc_html_e('No data connected', 'projectpress'); ?></p><?php endif; ?>
                            <?php if ($link !== 'overview'): ?><a class="small" href="<?php echo esc_url($url($link)); ?>"><?php esc_html_e('View details', 'projectpress'); ?></a><?php endif; ?>
                        <?php elseif ($type === 'chart'): ?>
                            <div class="pp-overview-chart" data-pp-chart="<?php echo esc_attr($key); ?>">
                                <?php
                                $series = $data[$key] ?? [];
                                $valid = is_array($series) && !empty($series['labels']) && !empty($series['values'])
                                    && is_array($series['labels']) && is_array($series['values'])
                                    && count($series['labels']) === count($series['values'])
                                    && count(array_filter($series['values'], 'is_numeric')) === count($series['values']);
                                if ($valid) {
                                    $chart_types = [
                                        'task_status' => 'doughnut',
                                        'milestone_status' => 'bar',
                                        'budget_comparison' => 'bar',
                                        'progress_history' => 'line',
                                        'cost_breakdown' => 'doughnut',
                                    ];
                                    $chart_type = $chart_types[$key] ?? 'bar';
                                    $chart = ChartJSHelper::create(
                                        $chart_type,
                                        array_map('strval', $series['labels']),
                                        [[
                                            'label' => $title,
                                            'data' => array_map('floatval', $series['values']),
                                            'backgroundColor' => ['#1461c2', '#0ca9dc', '#1caa79', '#f2b34d', '#e16a78'],
                                            'borderColor' => '#1461c2',
                                        ]],
                                        ['responsive' => true, 'maintainAspectRatio' => false],
                                        'bar' === $chart_type || 'line' === $chart_type
                                    );
                                    echo ChartJSHelper::canvas($id . '-' . $key, $chart, [
                                        'height' => '220px',
                                        'class' => 'pp-overview-chart-canvas',
                                    ]);
                                } else {
                                    echo '<p class="small text-secondary pp-chart-empty">' . esc_html__('No chart data available', 'projectpress') . '</p>';
                                }
                                ?>
                            </div>
                        <?php else: ?>
                            <ul class="pp-overview-list">
                                <?php $rows = is_array($data[$key]) ? array_slice($data[$key], 0, 6) : []; ?>
                                <?php foreach ($rows as $row): if (!is_array($row)) { continue; } ?>
                                    <li><strong><?php echo esc_html((string) ($row['title'] ?? '')); ?></strong><small><?php echo esc_html((string) ($row['date'] ?? $row['detail'] ?? '')); ?></small></li>
                                <?php endforeach; ?>
                                <?php if (!$rows): ?><li class="text-secondary"><?php esc_html_e('Nothing to show yet', 'projectpress'); ?></li><?php endif; ?>
                            </ul>
                        <?php endif; ?>
                    </article>
                <?php endforeach; ?>
            </div>
        </section>
        <?php
    }
    /**
     * Format money with currency symbol.
     *
     * @param float $amount
     * @param string $currency
     * @return string
     */
    private function money(float $amount, string $currency): string {

        $symbols = [
            'GBP' => '£', 
            'USD' => '$', 
            'EUR' => '€'
        ];
        return ($symbols[$currency] ?? ($currency . ' ')) . number_format_i18n($amount, 2);
    }
}