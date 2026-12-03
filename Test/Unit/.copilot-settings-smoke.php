<?php
error_reporting(E_ALL);
set_error_handler(static function($level, $message, $file, $line) {
    throw new ErrorException($message, 0, $level, $file, $line);
});
define('ABSPATH', getcwd() . '\\');
define('ARRAY_A', 'ARRAY_A');
spl_autoload_register(static function($class) {
    $prefix = 'ProjectPress\\';
    if (str_starts_with($class, $prefix)) {
        $path = getcwd() . '\\src\\' . substr($class, strlen($prefix)) . '.php';
        if (is_file($path)) { require $path; }
    }
});
function __($text, $domain = '') { return $text; }
function sanitize_key($value) { return strtolower(preg_replace('/[^a-zA-Z0-9_-]/', '', (string) $value)); }
function sanitize_title($value) { return strtolower(trim(preg_replace('/[^a-zA-Z0-9]+/', '-', $value), '-')); }
function sanitize_text_field($value) { return trim(strip_tags($value)); }
function sanitize_textarea_field($value) { return trim(strip_tags($value)); }
function sanitize_html_class($value) { return preg_replace('/[^a-zA-Z0-9_-]/', '', $value); }
function absint($value) { return abs((int) $value); }
function maybe_serialize($value) { return serialize($value); }
function maybe_unserialize($value) { return unserialize($value); }
function current_time($type = '', $gmt = false) { return '2026-01-01 00:00:00'; }
function get_current_user_id() { return 7; }
function current_user_can($cap, ...$args) { return in_array($cap, $GLOBALS['caps'], true); }
function user_can($id, $cap) { return $id > 0 && current_user_can($cap); }
function apply_filters($name, $value, ...$args) { return $value; }
function is_wp_error($value) { return $value instanceof WP_Error; }
function esc_attr($value) { return htmlspecialchars((string) $value, ENT_QUOTES); }
function esc_html($value) { return esc_attr($value); }
function esc_html__($text, $domain = '') { return esc_html($text); }
function esc_url($value) { return esc_attr($value); }
function admin_url($path) { return '/wp-admin/' . $path; }
function wp_nonce_field($action) { echo '<input type="hidden" name="_wpnonce" value="smoke" />'; }
function wp_die($message) { throw new RuntimeException($message); }
class WP_Error {
    public function __construct(public string $code, public string $message = '', public mixed $data = null) {}
    public function get_error_code() { return $this->code; }
}
class WP_REST_Request {
    public function __construct(private string $method, private string $route) {}
    public function get_method() { return $this->method; }
    public function get_route() { return $this->route; }
}
$wpdb = new class {
    public string $prefix = 'wp_';
    public array $groups = [];
    public ?string $fail = null;
    public array $assignments = [];
    public array $members = [];
    public function prepare($query, ...$args) { return str_contains($query, 'setting_group =') ? $args[0] : $query; }
    public function get_var($key) { return isset($this->groups[$key]) ? serialize($this->groups[$key]) : null; }
    public function replace($table, $data, $formats) {
        if ($data['setting_group'] === $this->fail) { return false; }
        $this->groups[$data['setting_group']] = unserialize($data['setting_value']);
        return 1;
    }
    public function get_results($query, $output) {
        if (str_contains($query, 'project_teams')) { return $this->assignments; }
        if (str_contains($query, 'team_members')) { return $this->members; }
        $rows = [];
        foreach ($this->groups as $group => $value) { $rows[] = ['setting_group' => $group, 'setting_value' => serialize($value)]; }
        return $rows;
    }
};
function check($condition, $message) { if (!$condition) { throw new RuntimeException($message); } }
use ProjectPress\Includes\Core\Defaults;
use ProjectPress\Includes\Settings\Settings;
use ProjectPress\Includes\Functions\Admin\FunctionsSettings;
use ProjectPress\Includes\Project\Core\Project;
use ProjectPress\Includes\Project\Core\ProjectPermissions;
use ProjectPress\Includes\Project\Core\ProjectValidator;
use ProjectPress\Includes\Project\Core\ProjectQuery;
use ProjectPress\API\Routes;
$wpdb->groups['projectpress_projects'] = ['default_task_status' => 'blocked', 'default_visibility' => 'public'];
$wpdb->groups['projectpress_work'] = ['default_task_status' => 'done'];
check(Defaults::migrate_work_settings(), 'Work migration failed');
check(Defaults::migrate_work_settings(), 'Work migration is not idempotent');
check($wpdb->groups['projectpress_work']['default_task_status'] === 'done', 'Destination precedence lost');
check($wpdb->groups['projectpress_projects'] === ['default_visibility' => 'public'], 'Unrelated project settings lost');
$wpdb->groups['projectpress_projects']['default_story_status'] = 'ready';
$wpdb->fail = 'projectpress_work';
check(!Defaults::migrate_work_settings(), 'Migration write failure hidden');
check(isset($wpdb->groups['projectpress_projects']['default_story_status']), 'Legacy values lost on failure');
$wpdb->fail = 'projectpress_projects';
check(!Defaults::migrate_work_settings(), 'Legacy removal failure hidden');
$wpdb->fail = null;
check(Defaults::migrate_work_settings(), 'Migration retry failed');
Defaults::install_default_settings();
$handler = new FunctionsSettings();
foreach ([0, 101, '1.5', ['20']] as $size) {
    check(is_wp_error($handler->sanitize_group('general', ['product_name' => 'Projects', 'product_description' => '', 'items_per_page' => $size])), 'Invalid page size accepted');
}
foreach ([1, 100] as $size) {
    check($handler->sanitize_group('general', ['product_name' => 'Projects', 'product_description' => '', 'items_per_page' => $size])['items_per_page'] === $size, 'Valid boundary rejected');
}
check(is_wp_error($handler->sanitize_group('projects', ['default_status' => 'invalid', 'default_priority' => 'normal', 'default_visibility' => 'private'])), 'Invalid status accepted');
check($handler->sanitize_group('notifications', ['assignment_notifications' => '0']) === ['enabled' => false], 'Disabled preference not ignored');
check(is_wp_error($handler->sanitize_group('notifications', ['enabled' => null])), 'Malformed switch accepted');
$wpdb->groups['projectpress_general']['items_per_page'] = 37;
$wpdb->groups['projectpress_projects'] = ['default_status' => 'active', 'default_priority' => 'high', 'default_visibility' => 'public'];
$data = (new ProjectValidator())->validate(['name' => 'Created']);
check($data['status'] === 'active' && $data['priority'] === 'high' && $data['visibility'] === 'public', 'Project defaults not consumed');
check((new ProjectQuery())->get('per_page') === 37, 'Global pagination not consumed');
check(!array_key_exists('status', (new ProjectValidator())->validate(['description' => 'Edited'], true)), 'Update resets omitted status');
$GLOBALS['caps'] = ['projectpress_projects_view', 'projectpress_projects_edit'];
$project = new Project(['id' => 1, 'owner_id' => 8, 'visibility' => 'private']);
$permissions = new ProjectPermissions();
check(!$permissions->can_view($project, 7) && !$permissions->can_edit($project, 7), 'Global grants expose unrelated private project');
$wpdb->assignments = [['team_id' => 5, 'team_role' => 'viewer']];
$wpdb->members = [['user_id' => 7, 'member_status' => 'active', 'member_role' => 'member']];
check($permissions->can_view($project, 7) && !$permissions->can_edit($project, 7), 'Viewer role not respected');
$wpdb->assignments[0]['team_role'] = 'contributor';
check($permissions->can_edit($project, 7), 'Active contributor denied');
$wpdb->members[0]['member_status'] = 'inactive';
check(!$permissions->can_view($project, 7), 'Inactive membership grants access');
Settings::set_group('api', ['resources_enabled' => false, 'writes_enabled' => false]);
check(is_wp_error(Routes::apply_resource_policy(null, [], new WP_REST_Request('GET', '/projectpress/v1/projects'))), 'Disabled API remains accessible');
check(null === Routes::apply_resource_policy(null, [], new WP_REST_Request('POST', '/projectpress/v1/plugins/settings')), 'Plugin API wrongly disabled');
Settings::set_group('api', ['resources_enabled' => true, 'writes_enabled' => false]);
check(null === Routes::apply_resource_policy(null, [], new WP_REST_Request('GET', '/projectpress/v1/projects/1')), 'Read-only API blocks reads');
check(is_wp_error(Routes::apply_resource_policy(null, [], new WP_REST_Request('PATCH', '/projectpress/v1/projects/1'))), 'Read-only API permits mutation');
$GLOBALS['caps'] = ['manage_options'];
ob_start();
(new ProjectPress\Admin\Settings\SettingsGeneral())->render(Settings::get_group('general'));
$html = ob_get_clean();
check(str_contains($html, '<th scope="row"') && str_contains($html, 'aria-describedby="projectpress-general-product_name-description"'), 'Table semantics missing');
check(strpos($html, 'product_name-description') < strpos($html, '</th><td'), 'Description not in left column');
$GLOBALS['caps'] = [];
ob_start();
(new ProjectPress\Admin\Settings\SettingsGeneral())->render(Settings::get_group('general'));
$readonly = ob_get_clean();
check(!str_contains($readonly, '<form') && str_contains($readonly, 'disabled'), 'Read-only settings permit saving');
$GLOBALS['caps'] = ['manage_options'];
$GLOBALS['roles'] = new class {
    public string $role_key = 'wp_user_roles';
    public array $roles = [
        'administrator' => ['name' => 'Administrator', 'capabilities' => ['manage_options' => true, 'projectpress_projects_view' => true]],
        'custom' => ['name' => 'Custom', 'capabilities' => ['read' => true, 'unrelated' => true]],
    ];
    public function for_site() { $this->roles = $GLOBALS['options'][$this->role_key] ?? $this->roles; }
};
function wp_roles() { return $GLOBALS['roles']; }
function update_option($key, $value) {
    if (!empty($GLOBALS['option_failure'])) { return false; }
    $GLOBALS['options'][$key] = $value;
    return true;
}
use ProjectPress\Includes\Core\Roles;
$protected = $GLOBALS['roles']->roles['administrator'];
check(true === Roles::save_settings_grants(['projectpress_projects_view' => ['custom']]), 'Role grant save failed');
check($GLOBALS['roles']->roles['administrator'] === $protected, 'Protected administrator grants changed');
check($GLOBALS['roles']->roles['custom']['capabilities']['unrelated'] && $GLOBALS['roles']->roles['custom']['capabilities']['projectpress_projects_view'], 'Role ownership not preserved');
check(is_wp_error(Roles::save_settings_grants(['projectpress_projects_view' => ['missing']])), 'Unknown role accepted');
$GLOBALS['option_failure'] = true;
check(is_wp_error(Roles::save_settings_grants([])), 'Role option failure hidden');
echo "PASS: isolated PHP smoke checks for migration, validation, defaults, membership isolation, API policy and table output.\n";
