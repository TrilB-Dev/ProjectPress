<?php
/**
 * ProjectPress notification settings.
 *
 * @package ProjectPress
 * @subpackage Admin\Settings
 * @since 1.0.0
 */
namespace ProjectPress\Admin\Manager\Settings;

use ProjectPress\Includes\Functions\Helpers\FormFieldHelper;
use ProjectPress\Includes\Plugins\FontAwesome\Includes\Functions\Helpers\FAHelper;

if (!defined("ABSPATH")) {
    exit();
}

final class SettingsNotifications {
    public function render(array $values): void {
        $can_edit =
            current_user_can( 'manage_options' )
            || current_user_can( 'projectpress_settings_notifications_edit' );
        ?>
        <?php if ( $can_edit ) : ?>
            <form
                method="post"
                action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>"
                class="projectpress-settings-form"
            >
                <?php echo FormFieldHelper::input(
                    'action',
                    'projectpress_save_notifications_settings',
                    array( 
						'type' => 'hidden' 
					)
                ); ?>
                <?php echo FormFieldHelper::input(
                    'projectpress_tab',
                    'notifications',
                    array( 
						'type' => 'hidden' )
                ); ?>
                <?php wp_nonce_field( 'projectpress_save_notifications_settings' ); ?>
        <?php endif; ?>

        <div class="card border-0 shadow-sm">
            <div class="card-header bg-transparent border-bottom py-3">
                <div class="d-flex align-items-center gap-3">
                    <span class="d-inline-flex align-items-center justify-content-center rounded-3 bg-primary-subtle text-primary p-3">
                        <?php echo FAHelper::icon( 'bell', array( 'aria-hidden' => 'true' ) ); ?>
                    </span>
                    <div>
                        <h2 class="h5 mb-1">
                            <?php esc_html_e( 'Notifications', 'projectpress' ); ?>
                        </h2>
                        <p class="text-secondary mb-0">
                            <?php esc_html_e( 'Choose which ProjectPress events can generate notifications.','projectpress'); ?>
                        </p>
                    </div>
                </div>
            </div>
            <div class="card-body p-0">
                <table class="form-table table align-middle mb-0" role="presentation">
                    <tbody>
                        <tr>
                            <th scope="row">
                                <?php echo FormFieldHelper::label(
                                    'projectpress-notifications-enabled',
                                    __( 'Enable ProjectPress notifications globally', 'projectpress' ),
                                    array(
                                        'description' => __( 'Master switch for all ProjectPress notifications.', 'projectpress' ),
                                    )
                                ); ?>
                            </th>
                            <td>
                                <?php echo FormFieldHelper::switch(
                                    'projectpress_notifications[enabled]',
                                    '1',
                                    __( 'Enabled', 'projectpress' ),
                                    array(
                                        'id'       => 'projectpress-notifications-enabled',
                                        'checked'  => ! empty( $values['enabled'] ),
                                        'disabled' => ! $can_edit,
                                    )
                                ); ?>
                            </td>
                        </tr>
                        <tr>
                            <th scope="row">
                                <?php echo FormFieldHelper::label(
                                    'projectpress-notifications-assignment_notifications',
                                    __( 'Notify users about new assignments', 'projectpress' ),
                                    array(
                                        'description' => __( 'Generate notifications when users receive assignments.', 'projectpress' ),
                                    )
                                ); ?>
                            </th>
                            <td>
                                <?php echo FormFieldHelper::switch(
                                    'projectpress_notifications[assignment_notifications]',
                                    '1',
                                    __( 'Enabled', 'projectpress' ),
                                    array(
                                        'id'       => 'projectpress-notifications-assignment_notifications',
                                        'checked'  => ! empty( $values['assignment_notifications'] ),
                                        'disabled' => ! $can_edit,
                                    )
                                ); ?>
                            </td>
                        </tr>
                        <tr>
                            <th scope="row">
                                <?php echo FormFieldHelper::label(
                                    'projectpress-notifications-due_date_notifications',
                                    __( 'Allow due-date and deadline notifications', 'projectpress' ),
                                    array(
                                        'description' => __( 'Generate notifications for upcoming due dates and deadlines.', 'projectpress' ),
                                    )
                                ); ?>
                            </th>
                            <td>
                                <?php echo FormFieldHelper::switch(
                                    'projectpress_notifications[due_date_notifications]',
                                    '1',
                                    __( 'Enabled', 'projectpress' ),
                                    array(
                                        'id'       => 'projectpress-notifications-due_date_notifications',
                                        'checked'  => ! empty( $values['due_date_notifications'] ),
                                        'disabled' => ! $can_edit,
                                    )
                                ); ?>
                            </td>
                        </tr>
                        <tr>
                            <th scope="row">
                                <?php echo FormFieldHelper::label(
                                    'projectpress-notifications-milestone_notifications',
                                    __( 'Allow milestone notifications', 'projectpress' ),
                                    array(
                                        'description' => __( 'Generate notifications for milestone events.', 'projectpress' ),
                                    )
                                ); ?>
                            </th>
                            <td>
                                <?php echo FormFieldHelper::switch(
                                    'projectpress_notifications[milestone_notifications]',
                                    '1',
                                    __( 'Enabled', 'projectpress' ),
                                    array(
                                        'id'       => 'projectpress-notifications-milestone_notifications',
                                        'checked'  => ! empty( $values['milestone_notifications'] ),
                                        'disabled' => ! $can_edit,
                                    )
                                ); ?>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <?php if ( $can_edit ) : ?>
            <div class="d-flex justify-content-end mt-4 pt-3 border-top">
                <?php echo FormFieldHelper::button(
                    FAHelper::icon(
                        'floppy-disk',
                        array(
                            'class'       => 'me-2',
                            'aria-hidden' => 'true',
                        )
                    ) . __( 'Save Notification Settings', 'projectpress' ),
                    array(
                        'type' => 'submit',
                        'class' => 'btn-primary',
                        'raw' => true,
                    )
                ); ?>
            </div>
            </form>
        <?php endif; ?>
        <?php
    }
}
