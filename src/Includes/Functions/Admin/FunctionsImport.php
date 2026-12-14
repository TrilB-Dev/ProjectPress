<?php
/**
 * Import-related admin functions for ProjectPress.
 *
 * @package ProjectPress
 * @subpackage Includes\Functions\Admin
 * @since 1.0.0
 */
namespace ProjectPress\Includes\Functions\Admin;

use ProjectPress\Includes\Core\Defaults;
use ProjectPress\Includes\Tools\DataTransfer;
use ProjectPress\Includes\Tools\ImportValidator;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class FunctionsImport {

    /**
     * Import ProjectPress data from an uploaded JSON file.
     *
     * @return void
     */
    public function import_data(): void {
        if ( ! \current_user_can( 'projectpress_tools_import' ) ) {
            \wp_die( \esc_html__( 'You are not allowed to import ProjectPress data.', 'projectpress' ), 403 );
        }
        \check_admin_referer( 'projectpress_import' );
        $file = $_FILES['projectpress_import_file'] ?? array();
        if ( empty( $file['tmp_name'] ) || ( $file['error'] ?? UPLOAD_ERR_NO_FILE ) !== UPLOAD_ERR_OK ) {
            \wp_die( \esc_html__( 'Please upload a valid ProjectPress JSON export.', 'projectpress' ), 400 );
        }
        $result = ImportValidator::file( $file );
        if ( is_wp_error( $result ) ) {
            \wp_die( \esc_html( $result->get_error_message() ), 400 );
        }
        $result = DataTransfer::import( $result );
        if ( is_wp_error( $result ) ) {
            \wp_die( \esc_html( $result->get_error_message() ), 400 );
        }
        \wp_safe_redirect( \admin_url( 'admin.php?page=projectpress&group=tools&tab=import&imported=1' ) );
        exit;
    }

    public function import_group_defaults(): void {
        if ( ! \current_user_can( 'projectpress_tools_import' ) ) {
            \wp_die( \esc_html__( 'You are not allowed to import the default ProjectPress groups.', 'projectpress' ), 403 );
        }

        \check_admin_referer( 'projectpress_import_group_defaults', 'projectpress_import_group_defaults_nonce' );

        if ( empty( $_POST['confirm_default_reset'] ) || '1' !== (string) $_POST['confirm_default_reset'] ) {
            \wp_safe_redirect( \admin_url( 'admin.php?page=projectpress&group=tools&tab=import&default_groups_import_failed=1' ) );
            exit;
        }

        Defaults::install_default_settings();
        Defaults::default_terms();
        \wp_safe_redirect( \admin_url( 'admin.php?page=projectpress&group=tools&tab=import&defaults_imported=1' ) );
        exit;
    }
}

