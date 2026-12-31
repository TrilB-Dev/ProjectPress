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
use ProjectPress\Includes\Functions\Helpers\DateTimeHelper;
use ProjectPress\Includes\Project\Financial\FinancialRepository;
use ProjectPress\Includes\Project\Financial\FinancialService;
use ProjectPress\Includes\Project\Financial\FinancialCurrency;
use ProjectPress\Includes\Project\Tracking\ActivityRepository;
use ProjectPress\Includes\Project\Work\MilestoneRepository;
use ProjectPress\Includes\Project\Work\TaskRepository;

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
            'currency' => FinancialCurrency::system(),
        ];
        $connected = $this->build_connected_data($project_id);
        $provided = apply_filters('projectpress_overview_data', $connected, $project_id);
        $data = array_merge($defaults, is_array($provided) ? $provided : $connected);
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
                            <div class="pp-overview-number">
                                <?php echo $value === null ? '—' : esc_html((string) $value); ?>
                            </div>
                            <?php if ($key === 'progress'): ?>
                                <p class="small text-secondary mb-0">
                                    <?php esc_html_e('Awaiting verification before 100%', 'projectpress'); ?>
                                </p>
                            <?php endif; ?>
                            <?php if ($key === 'tasks' && is_numeric($data['tasks_done'])): ?>
                                <p class="small text-secondary mb-0">
                                    <?php echo esc_html((string) $data['tasks_done']); ?> completed · <?php echo esc_html((string) ($data['tasks_review'] ?? 0)); ?> in review
                                </p>
                            <?php endif; ?>
                            <?php if ($key === 'milestones' && is_numeric($data['milestones_done'])): ?>
                                <p class="small text-secondary mb-0">
                                    <?php echo esc_html((string) $data['milestones_done']); ?> achieved
                                </p>
                            <?php endif; ?>
                            <?php if ($key === 'budget' && is_numeric($data['spent'])): ?>
                                <p class="small text-secondary mb-0">
                                    <?php echo esc_html($this->money((float) $data['spent'], (string) $data['currency'])); ?> spent
                                </p>
                            <?php endif; ?>
                            <?php if ($value === null): ?>
                                <p class="small text-secondary mb-0">
                                    <?php esc_html_e('No data connected', 'projectpress'); ?>
                                </p>
                            <?php endif; ?>
                            <?php if ($link !== 'overview'): ?>
                                <a class="small" href="<?php echo esc_url($url($link)); ?>">
                                    <?php esc_html_e('View details', 'projectpress'); ?>
                                </a>
                            <?php endif; ?>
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
                                    <li>
                                        <strong><?php echo esc_html((string) ($row['title'] ?? '')); ?></strong>
                                        <small><?php echo esc_html((string) ($row['date'] ?? $row['detail'] ?? '')); ?></small>
                                    </li>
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
     * Build dashboard data from canonical ProjectPress repositories.
     *
     * @param int $project_id Project ID.
     * @return array
     */
    private function build_connected_data(int $project_id): array {
        $tasks = (new TaskRepository())->for_project($project_id);
        $milestones = (new MilestoneRepository())->for_project($project_id);
        $financial = (new FinancialRepository())->find_by_project($project_id);
        $activity = (new ActivityRepository())->for_project($project_id, 6);

        $task_statuses = [];
        $tasks_done = 0;
        $tasks_review = 0;
        $progress_total = 0;
        $overdue = 0;
        $today = wp_date('Y-m-d');
        $deadlines = [];

        foreach ($tasks as $task) {
            $status = $task->get_status();
            $task_statuses[$status] = ($task_statuses[$status] ?? 0) + 1;
            if (in_array($status, ['done', 'completed'], true)) {
                ++$tasks_done;
                $progress_total += 100;
            } elseif ('in_review' === $status || 'in_progress' === $status) {
                $tasks_review += 'in_review' === $status ? 1 : 0;
                $progress_total += 'in_review' === $status ? 75 : 50;
            } else {
                $progress_total += 0;
            }

            $due_date = $task->get_due_date();
            if ($due_date && $due_date < $today && !in_array($status, ['done', 'completed'], true)) {
                ++$overdue;
                $deadlines[] = [
                    'title' => $task->get_title(),
                    'date' => sprintf(__('Due %s', 'projectpress'), DateTimeHelper::format_date($due_date, $project_id)),
                    'detail' => __('Overdue task', 'projectpress'),
                ];
            } elseif ($due_date) {
                $deadlines[] = [
                    'title' => $task->get_title(),
                    'date' => sprintf(__('Due %s', 'projectpress'), DateTimeHelper::format_date($due_date, $project_id)),
                    'detail' => $this->human_status($status),
                ];
            }
        }

        $milestone_statuses = [];
        $milestones_done = 0;
        foreach ($milestones as $milestone) {
            $status = $milestone->get_status();
            $milestone_statuses[$status] = ($milestone_statuses[$status] ?? 0) + 1;
            if (in_array($status, ['done', 'completed', 'achieved'], true)) {
                ++$milestones_done;
            }
            $target_date = $milestone->get_target_date();
            if ($target_date) {
                $deadlines[] = [
                    'title' => $milestone->get_title(),
                    'date' => sprintf(__('Due %s', 'projectpress'), DateTimeHelper::format_date($target_date, $project_id)),
                    'detail' => $this->human_status($status),
                ];
            }
        }

        usort($deadlines, static function (array $left, array $right): int {
            return strcmp((string) ($left['date'] ?? ''), (string) ($right['date'] ?? ''));
        });

        $activity_rows = [];
        foreach ($activity as $row) {
            $summary = (string) ($row['activity_summary'] ?? '');
            $activity_rows[] = [
                'title' => '' !== $summary ? $summary : $this->human_status((string) ($row['action'] ?? 'activity')),
                'date' => isset($row['created_at']) ? DateTimeHelper::format_datetime($row['created_at'], $project_id) : '',
                'detail' => isset($row['entity_type']) ? $this->human_status((string) $row['entity_type']) : '',
            ];
        }

        $budget = null;
        $spent = null;
        $currency = FinancialCurrency::system();
        if ($financial) {
            $currency = $financial->get_currency();
            $budget = $financial->get_budget() / 100;
            $spent = $financial->get_cost() / 100;
        }

        $task_labels = [];
        $task_values = [];
        foreach ($task_statuses as $status => $count) {
            $task_labels[] = $this->human_status($status);
            $task_values[] = $count;
        }

        $milestone_labels = [];
        $milestone_values = [];
        foreach ($milestone_statuses as $status => $count) {
            $milestone_labels[] = $this->human_status($status);
            $milestone_values[] = $count;
        }

        $expense_cost = [
            __('Billable', 'projectpress') => 0,
            __('Reimbursable', 'projectpress') => 0,
            __('Other', 'projectpress') => 0,
        ];
        $expenses = (new FinancialService())->get_expenses($project_id);
        foreach ($expenses as $expense) {
            $amount = $expense->get_amount() / 100;
            if ($expense->is_billable()) {
                $expense_cost[__('Billable', 'projectpress')] += $amount;
            } elseif ($expense->is_reimbursable()) {
                $expense_cost[__('Reimbursable', 'projectpress')] += $amount;
            } else {
                $expense_cost[__('Other', 'projectpress')] += $amount;
            }
        }
        $cost_labels = [];
        $cost_values = [];
        foreach ($expense_cost as $label => $amount) {
            if ($amount > 0) {
                $cost_labels[] = $label;
                $cost_values[] = $amount;
            }
        }

        return [
            'progress' => count($tasks) > 0 ? (int) round($progress_total / count($tasks)) : 0,
            'tasks_total' => count($tasks),
            'tasks_done' => $tasks_done,
            'tasks_review' => $tasks_review,
            'milestones_total' => count($milestones),
            'milestones_done' => $milestones_done,
            'overdue' => $overdue,
            'budget' => $budget,
            'spent' => $spent,
            'task_status' => ['labels' => $task_labels, 'values' => $task_values],
            'milestone_status' => ['labels' => $milestone_labels, 'values' => $milestone_values],
            'budget_comparison' => $financial ? [
                'labels' => [__('Budget', 'projectpress'), __('Actual cost', 'projectpress')],
                'values' => [$budget, $spent],
            ] : [],
            'progress_history' => [],
            'cost_breakdown' => empty($cost_labels) ? [] : [
                'labels' => $cost_labels,
                'values' => $cost_values,
            ],
            'deadlines' => $deadlines,
            'activity' => $activity_rows,
            'currency' => $currency,
        ];
    }

    /**
     * Convert machine labels into display labels.
     */
    private function human_status(string $value): string {
        $value = trim(str_replace(['_', '-'], ' ', $value));
        return '' !== $value ? ucwords($value) : __('Not set', 'projectpress');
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