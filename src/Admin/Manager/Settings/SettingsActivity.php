<?php
/**
 * ProjectPress activity settings.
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
 * Render ProjectPress activity settings.
 *
 * @since 1.0.0
 */
final class SettingsActivity {
	/**
	 * Render the activity settings form.
	 *
	 * @param array<string, mixed> $values Current settings.
	 * @return void
	 * @since 1.0.0
	 */
	public function render( array $values ): void {
		$can_edit = current_user_can( 'manage_options' )
			|| current_user_can( 'projectpress_settings_activity_edit' );
		?>
		<?php if ( $can_edit ) : ?>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="projectpress-settings-form">
				<input type="hidden" name="action" value="projectpress_save_activity_settings" />
				<?php wp_nonce_field( 'projectpress_save_activity_settings' ); ?>
		<?php endif; ?>

		<div class="row g-4">
			<div class="col-12 col-xl-8">
				<div class="card border-0 shadow-sm h-100">
					<div class="card-header bg-transparent border-bottom py-3">
						<h2 class="h5 mb-1">
							<?php esc_html_e( 'Project Activity', 'projectpress' ); ?>
						</h2>
					</div>
					<div class="card-body p-4">
						<?php echo FormFieldHelper::switch(
							'projectpress_activity[enabled]',
							'1',
							__( 'Record project activity', 'projectpress' ),
							array(
								'id'       => 'projectpress-activity-enabled',
								'checked'  => ! empty( $values['enabled'] ),
								'disabled' => ! $can_edit,
							)
						); ?>
						<p class="form-text mt-3 mb-0">
							<?php esc_html_e( 'Activity records support project timelines, auditing and reporting features.', 'projectpress' ); ?>
						</p>
					</div>
				</div>
			</div>
		</div>

		<?php if ( $can_edit ) : ?>
			<div class="d-flex justify-content-end mt-4 pt-3 border-top">
				<?php echo FormFieldHelper::button(
					__( 'Save Activity Settings', 'projectpress' ),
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
