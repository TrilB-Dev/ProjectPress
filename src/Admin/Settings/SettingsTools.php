<?php
/**
 * ProjectPress tools settings.
 *
 * @package ProjectPress
 * @subpackage Admin\Settings
 * @since 1.0.0
 */

namespace ProjectPress\Admin\Settings;

use ProjectPress\Includes\Functions\Helpers\FormFieldHelper;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class SettingsTools {
	public function render( array $values ): void {
		$can_edit = current_user_can( 'manage_options' ) || current_user_can( 'projectpress_settings_tools_edit' );
		$fields = array(
			'debug_logging' => __( 'Enable server-side debug logging', 'projectpress' ),
			'console_logging' => __( 'Enable browser console logging', 'projectpress' ),
		);
		?>
		<?php if ( $can_edit ) : ?>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="projectpress-settings-form">
				<input type="hidden" name="action" value="projectpress_save_tools_settings" />
				<?php wp_nonce_field( 'projectpress_save_tools_settings' ); ?>
		<?php endif; ?>
		<div class="card border-0 shadow-sm">
			<div class="card-header bg-transparent border-bottom py-3">
				<h2 class="h5 mb-1"><?php esc_html_e( 'Diagnostics', 'projectpress' ); ?></h2>
				<p class="text-secondary mb-0"><?php esc_html_e( 'Configure diagnostic logging without exposing operational tools as settings.', 'projectpress' ); ?></p>
			</div>
			<table class="form-table table align-middle mb-0" role="presentation">
				<tbody>
					<?php foreach ( $fields as $key => $label ) : ?>
						<tr>
							<th scope="row"><?php echo esc_html( $label ); ?></th>
							<td>
								<?php echo FormFieldHelper::switch(
									'projectpress_tools[' . $key . ']',
									'1',
									__( 'Enabled', 'projectpress' ),
									array(
										'id' => 'projectpress-tools-' . $key,
										'checked' => ! empty( $values[ $key ] ),
										'disabled' => ! $can_edit,
									)
								); ?>
							</td>
						</tr>
					<?php endforeach; ?>
				</tbody>
			</table>
		</div>
		<?php if ( $can_edit ) : ?>
			<div class="d-flex justify-content-end mt-4 pt-3 border-top">
				<?php echo FormFieldHelper::button(
					'<i class="fa-solid fa-floppy-disk me-2" aria-hidden="true"></i>' . __( 'Save Tools Settings', 'projectpress' ),
					array( 'type' => 'submit', 'class' => 'btn-primary', 'raw' => true )
				); ?>
			</div>
			</form>
		<?php endif; ?>
		<?php
	}
}