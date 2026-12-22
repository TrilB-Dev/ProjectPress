<?php
/**
 * ProjectPress administration footer.
 *
 * @package ProjectPress
 * @since 1.0.0
 */
//prettier-ignore
namespace ProjectPress\Admin\Manager\UI;

if (!defined('ABSPATH')) { 
    exit; 
}
final class Footer {
    /**
     * Render the administration footer.
     *
     * @since 1.0.0
     */
    public static function render(): void {
        $version = defined('PROJECTPRESS_VERSION') ? (string) PROJECTPRESS_VERSION : '';
        ?>
                        </section>
                    </div>
                </main>
        <footer class="projectpress-footer">
            <div class="container-fluid px-3 px-lg-4 py-3 d-flex flex-wrap justify-content-between align-items-center gap-3">
                <div class="projectpress-footer-identity d-flex flex-wrap align-items-center gap-3">
                    <span class="projectpress-footer-mark" aria-hidden="true">P</span>
                    <strong>ProjectPress</strong>
                    <?php if ('' !== $version): ?><span class="projectpress-footer-version"><?php echo esc_html('v' . $version); ?></span><?php endif; ?>
                    <span class="projectpress-footer-copyright">&copy; <?php echo esc_html(gmdate('Y')); ?> TrilB.Dev</span>
                </div>
                <nav class="projectpress-footer-links d-flex flex-wrap align-items-center gap-3" aria-label="<?php esc_attr_e('ProjectPress resources', 'projectpress'); ?>">
                    <a href="<?php echo esc_url('https://trilb.dev/collection/web-extension/wordpress/projectpress'); ?>" target="_blank" rel="noopener noreferrer">
                        <i class="fa-solid fa-book-open" aria-hidden="true"></i> <?php esc_html_e('Documentation', 'projectpress'); ?> <span aria-hidden="true">↗</span></a>
                    <a href="<?php echo esc_url('https://trilb.dev/support'); ?>" target="_blank" rel="noopener noreferrer"><i class="fa-solid fa-life-ring" aria-hidden="true"></i> <?php esc_html_e('Support', 'projectpress'); ?> <span aria-hidden="true">↗</span></a>
                    <a href="<?php echo esc_url('https://trilb.dev/roadmap'); ?>" target="_blank" rel="noopener noreferrer"><i class="fa-solid fa-map" aria-hidden="true"></i> <?php esc_html_e('Roadmap', 'projectpress'); ?> <span aria-hidden="true">↗</span></a>
                </nav>
            </div>
        </footer>
            </div>
        </div>
        <?php
    }
}
