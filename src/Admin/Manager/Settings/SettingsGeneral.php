<?php
/**
 * General settings fields for ProjectPress.
 *
 * @package ProjectPress
 * @subpackage Admin\Manager\Settings
 * @since 1.0.0
 */

namespace ProjectPress\Admin\Manager\Settings;

use ProjectPress\Includes\Functions\Helpers\FormFieldHelper;
use ProjectPress\Includes\Functions\Helpers\SanitizationHelper;

if (!defined("ABSPATH")) {
    exit();
}

/**
 * Render the ProjectPress General settings page.
 *
 * @since 1.0.0
 */
final class SettingsGeneral {
    /**
     * Render the general ProjectPress settings fields.
     *
     * @param array<string, mixed> $values Current settings.
     * @return void
     * @since 1.0.0
     */
    public function render( array $values ): void {
		$can_edit            = current_user_can( 'manage_options' ) || current_user_can( 'projectpress_settings_general_edit' );
		$product_name        = SanitizationHelper::text( (string) ( $values['product_name'] ?? 'ProjectPress' ), 'ProjectPress' );
		$product_description = SanitizationHelper::text( (string) ( $values['product_description'] ?? '' ) );
		$items_per_page      = max( 1, min( 100, absint( $values['items_per_page'] ?? 20 ) ) );
		?>
		<?php if ( $can_edit ) : ?>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="projectpress-settings-form">
			<input type="hidden" name="action" value="projectpress_save_general_settings" />
			<input type="hidden" name="projectpress_tab" value="general" />
			<?php wp_nonce_field( 'projectpress_save_general_settings' ); ?>
		<?php endif; ?>

		<div class="row g-4">
			<div class="col-12 col-xl-8">
				<div class="card border-0 shadow-sm h-100">
					<div class="card-header bg-transparent border-bottom py-3">
						<div class="d-flex align-items-center gap-3">
							<span class="d-inline-flex align-items-center justify-content-center rounded-3 bg-primary-subtle text-primary p-3">
								<i class="fa-solid fa-sliders" aria-hidden="true"></i>
							</span>
							<div>
								<h2 class="h5 mb-1"><?php esc_html_e( 'General', 'projectpress' ); ?></h2>
								<p class="text-secondary mb-0"><?php esc_html_e( 'Configure the identity and default list behaviour used across ProjectPress.', 'projectpress' ); ?></p>
							</div>
						</div>
					</div>
					<div class="card-body p-4">
						<div class="mb-4">
							<?php echo FormFieldHelper::label(
								'projectpress-product-name',
								__( 'Product Name',
								'projectpress' ),
								array(
									'description' => __( 'The name displayed for this ProjectPress installation.', 'projectpress' ),
									'tooltip' => __( 'Use this if you want ProjectPress to appear under a customised name in its own interface.', 'projectpress' )
								)
							); ?>
							<?php echo FormFieldHelper::text_input(
								'projectpress_general[product_name]',
								$product_name,
								array(
									'id' => 'projectpress-product-name',
									'class' => 'w-100',
									'disabled' => ! $can_edit
								)
							); ?>
						</div>

						<div class="mb-4">
							<?php echo FormFieldHelper::label(
								'projectpress-product-description',
								__( 'Product Description', 'projectpress' ),
								array(
									'description' => __( 'A concise description of how ProjectPress is used on this site.', 'projectpress' ),
									'tooltip' => __( 'This value is available to ProjectPress interfaces and integrations that need descriptive context.', 'projectpress' )
								)
							); ?>
							<?php echo FormFieldHelper::textarea(
								'projectpress_general[product_description]',
								$product_description,
								array(
									'id' => 'projectpress-product-description',
									'rows' => 4,
									'class' => 'w-100',
									'disabled' => ! $can_edit
								)
							); ?>
						</div>

						<div>
							<?php echo FormFieldHelper::label(
								'projectpress-items-per-page',
								__( 'Items Per Page', 'projectpress' ),
								array(
									'description' => __( 'The default page size used by ProjectPress administration lists.', 'projectpress' ),
									'tooltip' => __( 'Individual screens can use a more specific value when required.', 'projectpress' )
								)
							); ?>
							<div class="row">
								<div class="col-sm-6 col-lg-4">
									<?php echo FormFieldHelper::input(
										'projectpress_general[items_per_page]',
										(string) $items_per_page,
										array(
											'id' => 'projectpress-items-per-page',
											'type' => 'number',
											'min' => 1,
											'max' => 100,
											'step' => 1,
											'disabled' => ! $can_edit
										)
									); ?>
								</div>
							</div>
						</div>
					</div>
				</div>
			</div>

			<div class="col-12 col-xl-4">
				<div class="card border-0 shadow-sm h-100">
					<div class="card-body p-4">
						<h2 class="h6 text-uppercase text-secondary mb-3">
							<?php esc_html_e( 'About these settings', 'projectpress' ); ?>
						</h2>
						<div class="d-flex gap-3 mb-3">
							<i class="fa-solid fa-circle-info text-primary mt-1" aria-hidden="true"></i>
							<p class="mb-0">
								<?php esc_html_e( 'General settings contain ProjectPress-wide defaults. Project-specific behaviour belongs with each project, while integrations keep their own settings.', 'projectpress' ); ?>
							</p>
						</div>
						<div class="d-flex gap-3">
							<i class="fa-solid fa-shield-halved text-success mt-1" aria-hidden="true"></i>
							<p class="mb-0">
								<?php echo esc_html( $can_edit ? __( 'You can edit these settings.', 'projectpress' ) : __( 'You have read-only access to these settings.', 'projectpress' ) ); ?>
							</p>
						</div>
					</div>
				</div>
			</div>
		</div>

		<?php if ( $can_edit ) : ?>
			<div class="projectpress-settings-actions d-flex justify-content-end mt-4 pt-3 border-top">
				<?php echo FormFieldHelper::button(
					'<i class="fa-solid fa-floppy-disk me-2" aria-hidden="true"></i>' . __( 'Save General Settings', 'projectpress' ),
					array(
						'type' => 'submit',
						'name' => 'submit',
						'class' => 'btn-primary',
						'raw' => true
					)
				); ?>
			</div>
		</form>
		<?php endif; ?>
		<?php
	}
}
