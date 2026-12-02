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
 * Render ProjectPress tools and diagnostics settings.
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
		$can_edit = current_user_can( 'manage_options' )
			|| current_user_can( 'projectpress_settings_tools_edit' );
		?>
		<?php if ( $can_edit ) : ?>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="projectpress-settings-form">
				<input type="hidden" name="action" value="projectpress_save_tools_settings" />
				<?php wp_nonce_field( 'projectpress_save_tools_settings' ); ?>
		<?php endif; ?>

		<div class="card border-0 shadow-sm">
			<div class="card-header bg-transparent border-bottom py-3">
				<h2 class="h5 mb-1"><?php esc_html_e( 'Diagnostics', 'projectpress' ); ?></h2>
			</div>
			<div class="list-group list-group-flush">
				<div class="list-group-item p-4">
					<?php echo FormFieldHelper::switch(
						'projectpress_tools[debug_logging]',
						'1',
						__( 'Enable debug logging', 'projectpress' ),
						array(
							'id'       => 'projectpress-tools-debug-logging',
							'checked'  => ! empty( $values['debug_logging'] ),
							'disabled' => ! $can_edit,
						)
					); ?>
				</div>
				<div class="list-group-item p-4">
					<?php echo FormFieldHelper::switch(
						'projectpress_tools[console_logging]',
						'1',
						__( 'Enable console logging', 'projectpress' ),
						array(
							'id'       => 'projectpress-tools-console-logging',
							'checked'  => ! empty( $values['console_logging'] ),
							'disabled' => ! $can_edit,
						)
					); ?>
				</div>
			</div>
		</div>

		<?php if ( $can_edit ) : ?>
			<div class="d-flex justify-content-end mt-4 pt-3 border-top">
				<?php echo FormFieldHelper::button(
					__( 'Save Tools Settings', 'projectpress' ),
					array(
						'type'  => 'submit',
						'class' => 'btn-primary',
					)
				); ?>
			</div>
			</form>
		<?php endif; ?>
		<?php
	}
}
