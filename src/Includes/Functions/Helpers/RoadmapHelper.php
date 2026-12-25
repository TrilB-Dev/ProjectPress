<?php
/**
 * Reusable interactive roadmap renderer for ProjectPress.
 *
 * @package ProjectPress
 * @subpackage Includes\Functions\Helpers
 * @since 1.0.0
 */
//prettier-ignore
namespace ProjectPress\Includes\Functions\Helpers;

use ProjectPress\Assets\Assets;

if (!defined('ABSPATH')) { exit; }

final class RoadmapHelper {
    /**
     * Registered AJAX actions.
     *
     * @var array
     * @since 1.0.0
     */
    private static array $actions = [];

    /**
     * Items: id, title, start (Y-m-d), end (Y-m-d, inclusive), status,
     * group, type (task|milestone), progress (0-100), assignee, colour.
     * Ajax saving is opt-in through $options['save_callback'].
     * 
     * @param string $id Roadmap container ID.
     * @param array $items Roadmap items.
     * @param array $options Rendering options.
     * @return string Rendered roadmap HTML.
     * @since 1.0.0
     */
    public static function render(string $id, array $items = [], array $options = []): string {
        $id = sanitize_html_class($id) ?: 'projectpress-roadmap-' . wp_unique_id();
        $defaults = [
            'title' => __('Roadmap', 'projectpress'),
            'zoom' => 'month', 'group_by' => 'group', 'editable' => false,
            'start' => '', 'end' => '', 'markers' => [], 'show_chart' => true,
            'save_action' => 'projectpress_roadmap_save',
            'nonce_action' => 'projectpress_roadmap_save',
            'capability' => 'edit_posts', 'save_callback' => null,
            'ajax_url' => admin_url('admin-ajax.php'),
        ];
        $options = array_merge($defaults, $options);
        if (is_callable($options['save_callback'])) {
            self::register_ajax((string) $options['save_action'], $options['save_callback'], [
                'nonce_action' => (string) $options['nonce_action'],
                'capability' => (string) $options['capability'],
            ]);
        }
        $config = [
            'items' => self::normalize_items($items),
            'zoom' => in_array($options['zoom'], ['month', 'quarter', 'year'], true) ? $options['zoom'] : 'month',
            'groupBy' => in_array($options['group_by'], ['group', 'status', 'assignee', 'none'], true) ? $options['group_by'] : 'group',
            'editable' => (bool) $options['editable'] && is_callable($options['save_callback']),
            'start' => self::date((string) $options['start']),
            'end' => self::date((string) $options['end']),
            'markers' => is_array($options['markers']) ? array_values($options['markers']) : [],
            'dependencies' => is_array($options['dependencies'] ?? null) ? array_values($options['dependencies']) : [],
            'showChart' => (bool) $options['show_chart'],
            'save' => [
                'url' => esc_url_raw((string) $options['ajax_url']),
                'action' => sanitize_key((string) $options['save_action']),
                'nonce' => wp_create_nonce((string) $options['nonce_action']),
            ],
        ];
        $json = wp_json_encode($config, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
        ob_start(); ?>
        <section id="<?php echo esc_attr($id); ?>" class="projectpress-roadmap card" data-projectpress-roadmap="true" data-roadmap-config="<?php echo esc_attr($json); ?>">
            <div class="card-header d-flex flex-wrap align-items-center gap-2">
                <strong class="me-auto"><?php echo esc_html((string) $options['title']); ?></strong>
                <label class="visually-hidden" for="<?php echo esc_attr($id); ?>-search"><?php esc_html_e('Search roadmap', 'projectpress'); ?></label>
                <input id="<?php echo esc_attr($id); ?>-search" type="search" class="form-control form-control-sm roadmap-search" placeholder="<?php esc_attr_e('Search items', 'projectpress'); ?>">
                <select class="form-select form-select-sm roadmap-status" aria-label="<?php esc_attr_e('Filter by status', 'projectpress'); ?>"><option value=""><?php esc_html_e('All statuses', 'projectpress'); ?></option></select>
                <select class="form-select form-select-sm roadmap-group" aria-label="<?php esc_attr_e('Group by', 'projectpress'); ?>">
                    <option value="group"><?php esc_html_e('Group', 'projectpress'); ?></option><option value="status"><?php esc_html_e('Status', 'projectpress'); ?></option><option value="assignee"><?php esc_html_e('Assignee', 'projectpress'); ?></option><option value="none"><?php esc_html_e('No grouping', 'projectpress'); ?></option>
                </select>
                <select class="form-select form-select-sm roadmap-zoom" aria-label="<?php esc_attr_e('Timeline zoom', 'projectpress'); ?>">
                    <option value="month"><?php esc_html_e('Month', 'projectpress'); ?></option><option value="quarter"><?php esc_html_e('Quarter', 'projectpress'); ?></option><option value="year"><?php esc_html_e('Year', 'projectpress'); ?></option>
                </select>
                <button type="button" class="btn btn-outline-secondary btn-sm roadmap-today"><?php esc_html_e('Today', 'projectpress'); ?></button>
            </div>
            <div class="roadmap-workspace">
                <div class="roadmap-list-pane">
                    <div class="roadmap-pane-heading"><?php esc_html_e('Work items', 'projectpress'); ?></div>
                    <table class="table table-hover table-sm roadmap-table w-100"><thead><tr><th><?php esc_html_e('Item', 'projectpress'); ?></th><th><?php esc_html_e('Status', 'projectpress'); ?></th></tr></thead><tbody></tbody></table>
                </div>
                <div class="roadmap-timeline-pane" tabindex="0" aria-label="<?php esc_attr_e('Scrollable roadmap timeline', 'projectpress'); ?>">
                    <div class="roadmap-timeline-content"><svg class="roadmap-dependency-overlay" aria-hidden="true"></svg><div class="roadmap-timeline-header"></div><div class="roadmap-timeline-body"></div></div>
                </div>
            </div>
            <div class="card-footer"><span class="roadmap-feedback" role="status" aria-live="polite"></span></div>
            <?php if ($config['showChart']) : ?><div class="roadmap-chart-panel border-top p-3"><h6><?php esc_html_e('Status overview', 'projectpress'); ?></h6><div class="roadmap-chart-wrap"><canvas class="roadmap-chart" aria-label="<?php esc_attr_e('Status overview chart', 'projectpress'); ?>" role="img"></canvas></div></div><?php endif; ?>
            <div class="offcanvas offcanvas-end roadmap-editor" tabindex="-1" aria-label="<?php esc_attr_e('Edit roadmap item', 'projectpress'); ?>">
                <div class="offcanvas-header"><h5 class="offcanvas-title"><?php esc_html_e('Roadmap item', 'projectpress'); ?></h5><button type="button" class="btn-close" data-bs-dismiss="offcanvas" aria-label="<?php esc_attr_e('Close', 'projectpress'); ?>"></button></div>
                <div class="offcanvas-body"><form class="roadmap-edit-form"><input type="hidden" name="id"><label class="form-label"><?php esc_html_e('Title', 'projectpress'); ?></label><input class="form-control mb-3" name="title" readonly><label class="form-label"><?php esc_html_e('Start date', 'projectpress'); ?></label><input class="form-control mb-3" type="date" name="start" required><label class="form-label"><?php esc_html_e('End date', 'projectpress'); ?></label><input class="form-control mb-3" type="date" name="end" required><button class="btn btn-primary roadmap-submit" type="submit"><?php esc_html_e('Save dates', 'projectpress'); ?></button></form></div>
            </div>
        </section>
        <?php return (string) ob_get_clean();
    }
    /**
     * Normalize roadmap items.
     *
     * @param array $items Raw roadmap items.
     * @return array Normalized roadmap items.
     * @since 1.0.0
     */
    public static function normalize_items(array $items): array {
        $result = []; $ids = [];
        foreach ($items as $item) {
            if (!is_array($item)) { continue; }
            $id = sanitize_text_field((string) ($item['id'] ?? ''));
            $start = self::date((string) ($item['start'] ?? ''));
            $end = self::date((string) ($item['end'] ?? ''));
            if ($id === '' || isset($ids[$id])) { continue; }
            $scheduled = !empty($item['scheduled']) || ('' !== $start && '' !== $end);
            if ($scheduled && (!$start || !$end || $end < $start)) { continue; }
            $ids[$id] = true;
            $type = ($item['type'] ?? '') === 'milestone' ? 'milestone' : 'task';
            $result[] = [
                'id' => $id, 'title' => sanitize_text_field((string) ($item['title'] ?? $id)),
                'start' => $start, 'end' => $end,
                'status' => sanitize_text_field((string) ($item['status'] ?? 'Backlog')),
                'group' => sanitize_text_field((string) ($item['group'] ?? 'Ungrouped')),
                'assignee' => sanitize_text_field((string) ($item['assignee'] ?? 'Unassigned')),
                'type' => $type, 'progress' => min(100, max(0, (int) ($item['progress'] ?? 0))),
                'colour' => sanitize_hex_color((string) ($item['colour'] ?? '')) ?: '#6366f1',
                'scheduled' => $scheduled,
                'editable' => array_key_exists('editable', $item) ? (bool) $item['editable'] : true,
                'entity_type' => sanitize_key((string) ($item['entity_type'] ?? $type)),
                'entity_id' => absint($item['entity_id'] ?? 0),
            ];
        }
        return $result;
    }
    /**
     * Validate and normalize a date string.
     *
     * @param string $date Date string in Y-m-d format.
     * @return string Normalized date string or empty if invalid.
     * @since 1.0.0
     */
    private static function date(string $date): string {
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) { 
            return ''; 
        }
        $dt = \DateTimeImmutable::createFromFormat('!Y-m-d', $date, new \DateTimeZone('UTC'));

        return $dt && $dt->format('Y-m-d') === $date ? $date : '';
    }

    /**
     * Register an AJAX handler for roadmap updates.
     *
     * @param string $action AJAX action name.
     * @param callable $callback Callback receives ($id, $start, $end, $request); return true or WP_Error.
     * @param array $permissions Permissions array with 'nonce_action' and 'capability'.
     * @return void
     * @since 1.0.0
     */
    public static function register_ajax(string $action, callable $callback, array $permissions = []): void {
        $action = sanitize_key($action);
        if (!$action || isset(self::$actions[$action])) { 
            return; 
        }
        self::$actions[$action] = true;

        add_action('wp_ajax_' . $action, static function () use ($callback, $permissions): void {

            $nonce_action = (string) ($permissions['nonce_action'] ?? 'projectpress_roadmap_save');

            if (!check_ajax_referer($nonce_action, 'nonce', false)) { 
                wp_send_json_error(
                    [
                        'message' => __('Security validation failed.', 'projectpress')
                    ], 
                    403
                ); 
            }
            $capability = (string) ($permissions['capability'] ?? 'edit_posts');

            if ($capability && !current_user_can($capability)) { 
                wp_send_json_error(
                    [
                        'message' => __('Not authorised.', 'projectpress')
                    ], 
                    403
                ); 
            }
            $id = sanitize_text_field(wp_unslash((string) ($_POST['id'] ?? '')));

            $start = self::date(sanitize_text_field(wp_unslash((string) ($_POST['start'] ?? ''))));

            $end = self::date(sanitize_text_field(wp_unslash((string) ($_POST['end'] ?? ''))));

            if (!$id || !$start || !$end || $end < $start) { 
                wp_send_json_error(
                    ['message' => __('Invalid dates or item.', 'projectpress')],
                    400
                ); 
            }
            $result = call_user_func($callback, $id, $start, $end, $_POST);
            if (is_wp_error($result)) { 
                wp_send_json_error(
                    ['message' => $result->get_error_message()],
                    400
                ); 
            }
            if ($result !== true) { 
                wp_send_json_error(
                    ['message' => __('Update was not confirmed.', 'projectpress')],
                    400
                ); 
            }
            wp_send_json_success(
                [
                    'id' => $id, 
                    'start' => $start, 
                    'end' => $end
                ]
            );
        });
    }
    /**
     * Register roadmap assets.
     *
     * @param Assets $assets Assets registry.
     * @param string $scope Scope of the assets (page|group|tab|p).
     * @param string $key Registry key.
     * @return void
     * @since 1.0.0
     */
    public static function register_assets(Assets $assets, string $scope = 'page', string $key = 'projectpress'): void {
        $bundle = self::asset_bundle();
        if ($scope === 'tab') { 
            $assets->register_tab($key, $bundle); 
        }
        elseif ($scope === 'group') { 
            $assets->register_group($key, $bundle); 
        }
        elseif ($scope === 'p') { 
            $assets->register_project($key, $bundle); 
        }
        else { 
            $assets->register_page($key, $bundle); 
        }
    }
    /**
     * Get the asset bundle for the roadmap.
     *
     * @return array Asset bundle array with 'styles' and 'scripts'.
     * @since 1.0.0
     */
    public static function asset_bundle(): array {
        return [
            'styles' => [
                [ 
                    'handle' => 'projectpress-admin-roadmap', 
                    'src' => PROJECTPRESS_ASSETS_URL . '/dist/css/admin.roadmap.css', 
                    'deps' => [
                        'projectpress-admin-ui'
                    ] 
                ]
            ],
            'scripts' => [
                [ 
                    'handle' => 'projectpress-admin-roadmap', 
                    'src' => PROJECTPRESS_ASSETS_URL . '/dist/js/admin.roadmap.js', 
                    'deps' => ['projectpress-admin-datatables', 'projectpress-admin-chart', 'projectpress-bootstrap'], 
                    'in_footer' => true 
                ]
            ],
        ];
    }
}
