<?php
/**
 * ProjectPress tools settings.
 *
 * @package ProjectPress
 * @subpackage Admin\Manager\Settings
 * @since 1.0.0
 */

namespace ProjectPress\Admin\Manager\Settings;

use ProjectPress\Includes\Functions\Helpers\FormFieldHelper;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Render ProjectPress developer and diagnostic settings.
 *
 * @since 1.0.0
 */
final class SettingsTools {
	/**
	 * Render the tools settings form.
	 *
	 * @param array<string, mixed> $values Current settings.
	 * @return void
	 * @since 1.0.0
	 */
	public function render( array $values ): void {
		$can_edit = current_user_can( 'manage_options' );
		?>
		<?php if ( $can_edit ) : ?>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="projectpress-settings-form">
			<input type="hidden" name="action" value="projectpress_save_tools_settings" />
			<?php wp_nonce_field( 'projectpress_save_tools_settings' ); ?>
		<?php endif; ?>
		<div class="row g-4">
			<div class="col-12 col-xl-8"><div class="card border-0 shadow-sm h-100"><div class="card-header bg-transparent border-bottom py-3"><div class="d-flex align-items-center gap-3"><span class="d-inline-flex p-3 rounded-3 bg-secondary-subtle text-secondary"><i class="fa-solid fa-screwdriver-wrench" aria-hidden="true"></i></span><div><h2 class="h5 mb-1"><?php esc_html_e( 'Diagnostics', 'projectpress' ); ?></h2><p class="text-secondary mb-0"><?php esc_html_e( 'Control diagnostic output used while developing or troubleshooting ProjectPress.', 'projectpress' ); ?></p></div></div></div><div class="list-group list-group-flush"><div class="list-group-item p-4"><div class="d-flex justify-content-between align-items-center gap-4"><div><h3 class="h6 mb-1"><?php esc_html_e( 'Debug Logging', 'projectpress' ); ?></h3><p class="text-secondary mb-0"><?php esc_html_e( 'Allow ProjectPress diagnostic information to be written through its logging infrastructure.', 'projectpress' ); ?></p></div><?php echo FormFieldHelper::switch( 'projectpress_tools[debug_logging]', '1', __( 'Enabled', 'projectpress' ), array( 'id' => 'projectpress-tools-debug-logging', 'checked' => ! empty( $values['debug_logging'] ), 'disabled' => ! $can_edit ) ); ?></div></div><div class="list-group-item p-4"><div class="d-flex justify-content-between align-items-center gap-4"><div><h3 class="h6 mb-1"><?php esc_html_e( 'Console Logging', 'projectpress' ); ?></h3><p class="text-secondary mb-0"><?php esc_html_e( 'Allow ProjectPress client-side components to emit diagnostic console messages when supported.', 'projectpress' ); ?></p></div><?php echo FormFieldHelper::switch( 'projectpress_tools[console_logging]', '1', __( 'Enabled', 'projectpress' ), array( 'id' => 'projectpress-tools-console-logging', 'checked' => ! empty( $values['console_logging'] ), 'disabled' => ! $can_edit ) ); ?></div></div></div></div></div>
			<div class="col-12 col-xl-4"><div class="card border-0 shadow-sm h-100"><div class="card-body p-4"><h2 class="h6 text-uppercase text-secondary mb-3"><?php esc_html_e( 'Use with care', 'projectpress' ); ?></h2><div class="d-flex gap-3"><i class="fa-solid fa-triangle-exclamation text-warning mt-1" aria-hidden="true"></i><p class="mb-0"><?php esc_html_e( 'Diagnostic logging should normally stay disabled on production sites unless it is needed to investigate a problem.', 'projectpress' ); ?></p></div></div></div></div>
		</div>
		<?php if ( $can_edit ) : ?><div class="d-flex justify-content-end mt-4 pt-3 border-top"><?php echo FormFieldHelper::button( '<i class="fa-solid fa-floppy-disk me-2" aria-hidden="true"></i>' . __( 'Save Tools Settings', 'projectpress' ), array( 'type' => 'submit', 'class' => 'btn-primary', 'raw' => true ) ); ?></div></form><?php endif; ?>
		<?php
	}
}
