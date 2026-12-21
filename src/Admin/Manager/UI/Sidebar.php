<?php
/**
 * ProjectPress administration sidebar, styled for the new project setup UI.
 * Keeps the existing dynamic sidebar group configuration and routing.
 *
 * @package ProjectPress
 */
//prettier-ignore
namespace ProjectPress\Admin\Manager\UI;

use ProjectPress\Includes\Functions\Admin\FunctionsSidebar;
use ProjectPress\Includes\Functions\Helpers\RequestHelper;
use ProjectPress\Assets\Assets;

if (!defined('ABSPATH')) { exit; }

final class Sidebar {
    /**
     * Render the project sidebar.
     *
     * @since 1.0.0
     */
    public static function render(): void {
        $current = RequestHelper::get_key('page', 'projectpress');
        $groups = FunctionsSidebar::get_sidebar_groups();
        $group_param = RequestHelper::get_key('group', '');
        $tab_param = RequestHelper::get_key('tab', '');
        $is_dashboard = 'projectpress' === $current && '' === $group_param && '' === $tab_param;
        ?>
        <aside class="col-12 col-lg-auto projectpress-sidebar-column pp-sidebar-column">
            <div class="projectpress-sidebar pp-sidebar position-sticky">
                <div class="pp-sidebar-brand">
                    <a href="<?php echo esc_url( admin_url( 'admin.php?page=projectpress' ) ); ?>">
						<img class="pp-brand-icon d-flex align-items-center gap-2" src="<?php echo esc_url( Assets::get_image( 'logo/ProjectPress-Logo.svg' ) ); ?>" alt="" />
					</a>
                </div>
                <nav class="pp-sidebar-nav" aria-label="<?php esc_attr_e('ProjectPress admin navigation', 'projectpress'); ?>">
                    <a class="pp-nav-link<?php echo $is_dashboard ? ' active' : ''; ?>" <?php echo $is_dashboard ? 'aria-current="page"' : ''; ?> href="<?php echo esc_url(admin_url('admin.php?page=projectpress')); ?>">
                        <?php echo self::render_icon_markup('fa-solid fa-gauge-high'); ?>
                        <span><?php esc_html_e('Dashboard', 'projectpress'); ?></span>
                    </a>
                    <div id="projectpress-sidebar-groups">
                        <?php foreach ($groups as $key => $group):
                            $expanded = self::group_is_expanded((string)$key, $group, $current);
                            $collapse_id = 'projectpress-group-' . sanitize_html_class((string)$key);
                        ?>
                        <div class="pp-nav-group">
                            <button type="button" class="pp-nav-link pp-nav-group-toggle<?php echo $expanded ? ' active' : ''; ?>" data-bs-toggle="collapse" data-bs-target="#<?php echo esc_attr($collapse_id); ?>" aria-expanded="<?php echo $expanded ? 'true' : 'false'; ?>" aria-controls="<?php echo esc_attr($collapse_id); ?>">
                                <?php echo self::render_icon_markup((string)($group['icon'] ?? '')); ?>
                                <span><?php echo esc_html((string)$group['label']); ?></span>
                                <i class="fa-solid fa-chevron-down pp-group-chevron" aria-hidden="true"></i>
                            </button>
                            <div id="<?php echo esc_attr($collapse_id); ?>" class="collapse<?php echo $expanded ? ' show' : ''; ?>">
                                <div class="pp-subnav">
                                <?php foreach (($group['items'] ?? []) as $slug => $item):
                                    $link = self::item_link((string)$slug, $item);
                                    $page = self::item_page($link);
                                    $query = self::item_query($link);
                                    $active = self::item_is_active($page, $query, $current);
                                ?>
                                    <a class="pp-subnav-link<?php echo $active ? ' active' : ''; ?>" <?php echo $active ? 'aria-current="page"' : ''; ?> href="<?php echo esc_url(self::item_url($page, $query)); ?>">
                                        <?php echo self::render_icon_markup((string)($item['icon'] ?? '')); ?>
                                        <span><?php echo esc_html((string)$item['label']); ?></span>
                                    </a>
                                <?php endforeach; ?>
                                </div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </nav>
            </div>
        </aside>
        <?php
    }
    /**
     * Render the icon markup for a sidebar item.
     *
     * @param string $icon Icon class or URL.
     * @return string HTML markup for the icon.
     * @since 1.0.0
     */
    private static function render_icon_markup(string $icon): string {
        $icon = trim($icon);
        if ('' === $icon) { return ''; }
        if (preg_match('/^(https?:)?\/\//i', $icon) || preg_match('/\.(svg|png|jpg|jpeg|webp)(\?.*)?$/i', $icon)) {
            return '<span class="pp-nav-icon" aria-hidden="true"><img src="' . esc_url($icon) . '" alt="" loading="lazy" /></span>';
        }
        return '<span class="pp-nav-icon" aria-hidden="true"><i class="' . esc_attr($icon) . '"></i></span>';
    }
    /**
     * Determine if a sidebar group is expanded.
     *
     * @param string $key Group key.
     * @param array $group Group data.
     * @param string $current Current page slug.
     * @return bool True if the group is expanded, false otherwise.
     * @since 1.0.0
     */
    private static function group_is_expanded(string $key, array $group, string $current): bool {
        if ($key === RequestHelper::get_key('group', '')) { return true; }
        foreach (($group['items'] ?? []) as $slug => $item) {
            $link = self::item_link((string)$slug, $item);
            if (self::item_is_active(self::item_page($link), self::item_query($link), $current)) { return true; }
        }
        return false;
    }
    /**
     * Get the page slug from a sidebar item link.
     *
     * @param string $slug Sidebar item slug.
     * @return string Page slug.
     * @since 1.0.0
     */
    private static function item_page(string $slug): string {
        $page = trim((string)strtok($slug, '&'));
        return '' === $page || preg_match('/^\d+$/', $page) ? 'projectpress' : $page;
    }
    /**
     * Get the full link for a sidebar item.
     *
     * @param string $slug Sidebar item slug.
     * @param array $item Sidebar item data.
     * @return string Full link URL.
     * @since 1.0.0
     */
    private static function item_link(string $slug, array $item): string {
        $link = trim((string)($item['link'] ?? ''));
        return '' !== $link ? $link : trim($slug);
    }

    /**
     * Get the query parameters from a sidebar item slug.
     *
     * @param string $slug Sidebar item slug.
     * @return array Query parameters.
     * @since 1.0.0
     */
    private static function item_query(string $slug): array {
        $query = [];
        $pos = strpos($slug, '&');
        if (false !== $pos) { parse_str(substr($slug, $pos + 1), $query); }
        return $query;
    }

    /**
     * Build the full URL for a sidebar item.
     *
     * @param string $page Page slug.
     * @param array $query Query parameters.
     * @return string Full URL.
     * @since 1.0.0
     */
    private static function item_url(string $page, array $query): string {
        $page = trim($page);
        if ('' === $page || preg_match('/^\d+$/', $page)) { $page = 'projectpress'; }
        $query_string = http_build_query($query, '', '&', PHP_QUERY_RFC3986);
        if (in_array($page, ['edit.php', 'post-new.php'], true)) {
            return admin_url($page . ($query_string ? '?' . $query_string : ''));
        }
        return admin_url('admin.php?page=' . $page . ($query_string ? '&' . $query_string : ''));
    }

    /**
     * Determine if a sidebar item is active.
     *
     * @param string $page Page slug.
     * @param array $query Query parameters.
     * @param string $current Current page slug.
     * @return bool True if the item is active, false otherwise.
     * @since 1.0.0
     */
    private static function item_is_active(string $page, array $query, string $current): bool {
        if ($page !== $current) { return false; }
        foreach ($query as $key => $value) {
            if ((string)RequestHelper::value($_GET, (string)$key, '') !== (string)$value) { return false; }
        }
        return true;
    }
}
