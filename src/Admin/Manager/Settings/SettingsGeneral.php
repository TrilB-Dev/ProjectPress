<?php
/**
 * General settings fields for ProjectPress.
 *
 * @package ProjectPress
 * @subpackage Admin\Settings
 * @since 1.0.0
 */
//prettier-ignore
namespace ProjectPress\Admin\Manager\Settings;

use ProjectPress\Includes\Functions\Helpers\FormFieldHelper;
use ProjectPress\Includes\Functions\Helpers\SanitizationHelper;
use ProjectPress\Includes\Project\Core\TeamRepository;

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
    //prettier-ignore
    public function render( array $values ): void {
		$can_edit            = current_user_can( 'manage_options' ) || current_user_can( 'projectpress_settings_general_edit' );
		$root_name           = SanitizationHelper::text( (string) ( $values['root_name'] ?? $values['product_name'] ?? 'ProjectPress' ), 'ProjectPress' );
		$root_description    = SanitizationHelper::textarea( (string) ( $values['root_description'] ?? $values['product_description'] ?? '' ) );
		$enable_frontend     = in_array( $values['enable_frontend'] ?? false, array( true, 1, '1' ), true );
		$frontend_page_id    = absint( $values['frontend_page_id'] ?? 0 );
		$archive_title       = SanitizationHelper::text( (string) ( $values['archive_title'] ?? __( 'Projects', 'projectpress' ) ) );
		$archive_description = SanitizationHelper::textarea( (string) ( $values['archive_description'] ?? '' ) );
		$root_slug           = SanitizationHelper::slug( (string) ( $values['root_slug'] ?? 'projects' ), 'projects' );
		$category_slug       = SanitizationHelper::slug( (string) ( $values['category_slug'] ?? 'project-category' ), 'project-category' );
		$tag_slug            = SanitizationHelper::slug( (string) ( $values['tag_slug'] ?? 'project-tag' ), 'project-tag' );
		$type_slug           = SanitizationHelper::slug( (string) ( $values['type_slug'] ?? 'project-type' ), 'project-type' );
		$permalink           = SanitizationHelper::text( (string) ( $values['permalink'] ?? '%project_root%/%project_slug%' ) );
		$project_default_status = SanitizationHelper::key( (string) ( $values['project_default_status'] ?? 'planning' ), 'planning' );
		$project_default_priority = SanitizationHelper::key( (string) ( $values['project_default_priority'] ?? 'normal' ), 'normal' );
		$project_default_visibility = SanitizationHelper::key( (string) ( $values['project_default_visibility'] ?? 'private' ), 'private' );
		$project_default_type_id = absint( $values['project_default_type_id'] ?? 0 );
		$project_default_owner_policy = SanitizationHelper::key( (string) ( $values['project_default_owner_policy'] ?? 'creator' ), 'creator' );
		$project_default_owner_id = absint( $values['project_default_owner_id'] ?? 0 );
		$project_default_team_id = absint( $values['project_default_team_id'] ?? 0 );
		$project_key_generation_mode = SanitizationHelper::key( (string) ( $values['project_key_generation_mode'] ?? 'automatic_with_manual_override' ), 'automatic_with_manual_override' );
		$project_key_prefix = strtoupper( SanitizationHelper::key( (string) ( $values['project_key_prefix'] ?? '' ) ) );
		$project_slug_generation = SanitizationHelper::key( (string) ( $values['project_slug_generation'] ?? 'from_name_with_manual_override' ), 'from_name_with_manual_override' );
		$frontend_landing_destination = SanitizationHelper::key( (string) ( $values['frontend_landing_destination'] ?? 'projects' ), 'projects' );
		$backend_landing_destination = SanitizationHelper::key( (string) ( $values['backend_landing_destination'] ?? 'projects' ), 'projects' );
		$project_default_workspace_tab = SanitizationHelper::key( (string) ( $values['project_default_workspace_tab'] ?? 'overview' ), 'overview' );
		$frontend_projects_per_page = absint( $values['frontend_projects_per_page'] ?? 20 );
		$backend_projects_per_page = absint( $values['backend_projects_per_page'] ?? 20 );
		$project_list_order_by = SanitizationHelper::key( (string) ( $values['project_list_order_by'] ?? 'updated_at' ), 'updated_at' );
		$project_list_order = SanitizationHelper::key( (string) ( $values['project_list_order'] ?? 'DESC' ), 'DESC' );
		$project_list_include_archived = in_array( $values['project_list_include_archived'] ?? false, array( true, 1, '1' ), true );
		$project_date_format = SanitizationHelper::text( (string) ( $values['project_date_format'] ?? '' ) );
		$project_time_format = SanitizationHelper::text( (string) ( $values['project_time_format'] ?? '' ) );
		$project_week_start = SanitizationHelper::key( (string) ( $values['project_week_start'] ?? 'inherit' ), 'inherit' );
		$project_working_days = array_map( 'intval', is_array( $values['project_working_days'] ?? null ) ? $values['project_working_days'] : array( 1, 2, 3, 4, 5 ) );
		$project_working_hours_per_day = absint( $values['project_working_hours_per_day'] ?? 8 );
		$project_allow_calendar_overrides = in_array( $values['project_allow_calendar_overrides'] ?? false, array( true, 1, '1' ), true );
		$frontend_allow_indexing = in_array( $values['frontend_allow_indexing'] ?? false, array( true, 1, '1' ), true );
		$frontend_include_in_sitemap = in_array( $values['frontend_include_in_sitemap'] ?? false, array( true, 1, '1' ), true );
		$frontend_enable_structured_metadata = in_array( $values['frontend_enable_structured_metadata'] ?? false, array( true, 1, '1' ), true );
		$client_account_numbers_enabled = in_array( $values['client_account_numbers_enabled'] ?? true, array( true, 1, '1' ), true );
		$client_account_number_format = SanitizationHelper::text( (string) ( $values['client_account_number_format'] ?? '{prefix}-{number}' ) );
		$client_account_number_prefix = SanitizationHelper::text( (string) ( $values['client_account_number_prefix'] ?? 'CLI' ) );
		$client_account_number_start = max( 1, absint( $values['client_account_number_start'] ?? 1 ) );
		$client_account_number_length = min( 12, max( 1, absint( $values['client_account_number_length'] ?? 5 ) ) );
		$client_account_number_next = max( 1, absint( $values['client_account_number_next'] ?? $client_account_number_start ) );
		$client_account_number_manual = in_array( $values['client_account_number_manual'] ?? false, array( true, 1, '1' ), true );
		$status_options = array();
		$priority_options = array();
		$visibility_options = array();

		$status_terms = get_terms( array( 'taxonomy' => 'pp_project_status', 'hide_empty' => false ) );
		foreach ( is_wp_error( $status_terms ) ? array() : $status_terms as $term ) {
			$enabled = get_term_meta( $term->term_id, '_pp_enabled', true );
			if ( '' !== (string) $enabled && ! in_array( $enabled, array( true, 1, '1' ), true ) ) {
				continue;
			}
			$status_options[ $term->slug ] = $term->name;
		}

		$priority_terms = get_terms( array( 'taxonomy' => 'pp_project_priority', 'hide_empty' => false ) );
		foreach ( is_wp_error( $priority_terms ) ? array() : $priority_terms as $term ) {
			$enabled = get_term_meta( $term->term_id, '_pp_enabled', true );
			if ( '' !== (string) $enabled && ! in_array( $enabled, array( true, 1, '1' ), true ) ) {
				continue;
			}
			$priority_options[ $term->slug ] = $term->name;
		}

		$visibility_terms = get_terms( array( 'taxonomy' => 'pp_project_visibility', 'hide_empty' => false ) );
		foreach ( is_wp_error( $visibility_terms ) ? array() : $visibility_terms as $term ) {
			$enabled = get_term_meta( $term->term_id, '_pp_enabled', true );
			if ( '' !== (string) $enabled && ! in_array( $enabled, array( true, 1, '1' ), true ) ) {
				continue;
			}
			$visibility_options[ $term->slug ] = $term->name;
		}
		$weekday_options = array(
			0 => __( 'Sunday', 'projectpress' ),
			1 => __( 'Monday', 'projectpress' ),
			2 => __( 'Tuesday', 'projectpress' ),
			3 => __( 'Wednesday', 'projectpress' ),
			4 => __( 'Thursday', 'projectpress' ),
			5 => __( 'Friday', 'projectpress' ),
			6 => __( 'Saturday', 'projectpress' ),
		);
		$frontend_page_options = array();
		foreach ( get_pages( array( 'sort_column' => 'post_title', 'sort_order' => 'ASC' ) ) as $page ) {
			$frontend_page_options[ (int) $page->ID ] = $page->post_title;
		}
		$project_type_options = array();
		$type_terms = get_terms( array( 'taxonomy' => 'pp_project_type', 'hide_empty' => false ) );
		if ( ! is_wp_error( $type_terms ) ) {
			foreach ( $type_terms as $term ) {
				$project_type_options[ (int) $term->term_id ] = $term->name;
			}
		}

		$project_owner_options = array();

		foreach ( get_users( array( 'fields' => array( 'ID', 'display_name' ), 'orderby' => 'display_name' ) ) as $user ) {

			$project_owner_options[ (int) $user->ID ] = $user->display_name;

		}
		$project_team_options = array();

		$team_repository = new TeamRepository();

		foreach ( $team_repository->all() as $team ) {

			$project_team_options[ (int) $team['id'] ] = $team['team_name'];

		}
		?>
		<?php if ( $can_edit ) : ?>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="projectpress-settings-form">
			<input type="hidden" name="action" value="projectpress_save_general_settings" />
			<input type="hidden" name="projectpress_tab" value="general" />
			<?php wp_nonce_field( 'projectpress_save_general_settings' ); ?>
		<?php endif; ?>

		<div class="card border-0 shadow-sm">
			<div class="card-header bg-transparent border-bottom py-3">
				<div class="d-flex align-items-center gap-3">
					<span class="d-inline-flex align-items-center justify-content-center rounded-3 bg-primary-subtle text-primary p-3">
						<i class="fa-solid fa-sliders" aria-hidden="true"></i>
					</span>
					<div>
						<h2 class="h5 mb-1"><?php esc_html_e( 'General', 'projectpress' ); ?></h2>
						<p class="text-secondary mb-0"><?php esc_html_e( 'Configure identity, project defaults, navigation, localisation, and public discoverability.', 'projectpress' ); ?></p>
					</div>
				</div>
			</div>
			<div class="card-body p-0">
				<table class="form-table table align-middle mb-0" role="presentation">
					<tbody>
						<tr>
							<th colspan="2">
								<h2>
									<?php esc_html_e( 'Identity', 'projectpress' ); ?>
								</h2>
							</th>
						</tr>
						<tr>
							<th scope="row">
								<?php echo FormFieldHelper::label(
									'projectpress-root-name',
									__( 'ProjectPress Display Name', 'projectpress' ),
									array(
										'description' => __( 'The name displayed for the project-management area.', 'projectpress' )
									)
								); ?>
							</th>
							<td>
								<?php echo FormFieldHelper::text_input(
									'projectpress_general[root_name]',
									$root_name,
									array(
										'id' => 'projectpress-root-name',
										'class' => 'w-100',
										'disabled' => ! $can_edit
									)
								); ?>
							</td>
						</tr>
						<tr>
							<th scope="row">
								<?php echo FormFieldHelper::label(
									'projectpress-root-description',
									__( 'ProjectPress Description', 'projectpress' )
								); ?>
							</th>
							<td>
								<?php echo FormFieldHelper::textarea(
									'projectpress_general[root_description]',
									$root_description,
									array(
										'id' => 'projectpress-root-description',
										'rows' => 3,
										'class' => 'w-100',
										'disabled' => ! $can_edit
									)
								); ?>
							</td>
						</tr>

						<tr>
							<th colspan="2">
								<h2>
									<?php esc_html_e( 'Frontend and Permalinks', 'projectpress' ); ?>
								</h2>
							</th>
						</tr>
						<tr>
							<th scope="row">
								<?php echo FormFieldHelper::label(
									'projectpress-enable-frontend',
									__( 'Frontend Interface', 'projectpress' )
								); ?>
							</th>
							<td>
								<input type="hidden" name="projectpress_general[enable_frontend]" value="0" />
								<?php echo FormFieldHelper::checkbox(
									'projectpress_general[enable_frontend]',
									'1',
									__( 'Enable the frontend interface', 'projectpress' ),
									array(
										'id' => 'projectpress-enable-frontend',
										'checked' => $enable_frontend,
										'class' => 'w-100',
										'disabled' => ! $can_edit
									)
								); ?>
							</td>
						</tr>
						<tr>
							<th scope="row">
								<?php echo FormFieldHelper::label(
									'projectpress-frontend-page',
									__( 'Frontend Landing Page', 'projectpress' )
								); ?>
							</th>
							<td>
								<?php echo FormFieldHelper::select(
									'projectpress_general[frontend_page_id]',
									array(
										0 => __( 'Select a page', 'projectpress' )
									) + $frontend_page_options,
									$frontend_page_id,
									array(
										'id' => 'projectpress-frontend-page',
										'class' => 'w-100',
										'disabled' => ! $can_edit
									)
								); ?>
							</td>
						</tr>
						<tr>
							<th scope="row">
								<?php echo FormFieldHelper::label(
									'projectpress-archive-title',
									__( 'Project Directory Title', 'projectpress' )
								); ?>
							</th>
							<td>
								<?php echo FormFieldHelper::text_input(
									'projectpress_general[archive_title]',
									$archive_title,
									array(
										'id' => 'projectpress-archive-title',
										'class' => 'w-100',
										'disabled' => ! $can_edit
									)
								); ?>
							</td>
						</tr>
						<tr>
							<th scope="row">
								<?php echo FormFieldHelper::label(
									'projectpress-archive-description',
									__( 'Project Directory Description', 'projectpress' )
								); ?>
							</th>
							<td>
								<?php echo FormFieldHelper::textarea(
									'projectpress_general[archive_description]',
									$archive_description,
									array(
										'id' => 'projectpress-archive-description',
										'rows' => 3,
										'class' => 'w-100',
										'disabled' => ! $can_edit
									)
								); ?>
							</td>
						</tr>
						<tr>
							<th scope="row">
								<?php echo FormFieldHelper::label(
									'projectpress-root-slug',
									__( 'Frontend Base Path', 'projectpress' )
								); ?>
							</th>
							<td>
								<?php echo FormFieldHelper::text_input(
									'projectpress_general[root_slug]',
									$root_slug,
									array(
										'id' => 'projectpress-root-slug',
										'class' => 'w-100',
										'disabled' => ! $can_edit
									)
								); ?>
							</td>
						</tr>
						<tr>
							<th scope="row">
								<?php echo FormFieldHelper::label(
									'projectpress-permalink',
									__( 'Project Permalink Structure', 'projectpress' )
								); ?>
							</th>
							<td>
								<?php echo FormFieldHelper::text_input(
									'projectpress_general[permalink]',
									$permalink,
									array(
										'id' => 'projectpress-permalink',
										'data-permalink-field' => 'permalink',
										'class' => 'w-100',
										'disabled' => ! $can_edit
									)
								); ?>
							</td>
						</tr>
						<tr>
							<th scope="row">
								<?php echo FormFieldHelper::label(
									'projectpress-category-slug',
									__( 'Project Category Base', 'projectpress' )
								); ?>
							</th>
							<td>
								<?php echo FormFieldHelper::text_input(
									'projectpress_general[category_slug]',
									$category_slug,
									array(
										'id' => 'projectpress-category-slug',
										'class' => 'w-100',
										'disabled' => ! $can_edit
									)
								); ?>
							</td>
						</tr>
						<tr>
							<th scope="row">
								<?php echo FormFieldHelper::label(
									'projectpress-tag-slug',
									__( 'Project Tag Base', 'projectpress' )
								); ?>
							</th>
							<td>
								<?php echo FormFieldHelper::text_input(
									'projectpress_general[tag_slug]',
									$tag_slug,
									array(
										'id' => 'projectpress-tag-slug',
										'class' => 'w-100',
										'disabled' => ! $can_edit
									)
								); ?>
							</td>
						</tr>
						<tr>
							<th scope="row">
								<?php echo FormFieldHelper::label(
									'projectpress-type-slug',
									__( 'Project Type Base', 'projectpress' )
								); ?>
							</th>
							<td>
								<?php echo FormFieldHelper::text_input(
									'projectpress_general[type_slug]',
									$type_slug,
									array(
										'id' => 'projectpress-type-slug' ,
										'class' => 'w-100',
										'disabled' => ! $can_edit
									)
								); ?>
							</td>
						</tr>

						<tr>
							<th colspan="2">
								<h2>
									<?php esc_html_e( 'New-project Defaults', 'projectpress' ); ?>
								</h2>
							</th>
						</tr>
						<tr>
							<th scope="row">
								<?php echo FormFieldHelper::label(
									'projectpress-default-status',
									__( 'Default Project Status', 'projectpress' )
								); ?>
							</th>
							<td>
								<?php echo FormFieldHelper::select(
									'projectpress_general[project_default_status]',
									$status_options,
									$project_default_status,
									array(
										'id' => 'projectpress-default-status',
										'class' => 'w-100',
										'disabled' => ! $can_edit
									)
								); ?>
							</td>
						</tr>
						<tr>
							<th scope="row">
								<?php echo FormFieldHelper::label(
									'projectpress-default-priority',
									__( 'Default Project Priority', 'projectpress' )
								); ?>
							</th>
							<td>
								<?php echo FormFieldHelper::select(
									'projectpress_general[project_default_priority]',
									$priority_options,
									$project_default_priority,
									array(
										'id' => 'projectpress-default-priority',
										'class' => 'w-100',
										'disabled' => ! $can_edit
									)
								); ?>
							</td>
						</tr>
						<tr>
							<th scope="row">
								<?php echo FormFieldHelper::label(
									'projectpress-default-visibility',
									__( 'Default Project Visibility', 'projectpress' )
								); ?>
							</th>
							<td>
								<?php echo FormFieldHelper::select(
									'projectpress_general[project_default_visibility]',
									$visibility_options,
									$project_default_visibility,
									array(
										'id' => 'projectpress-default-visibility',
										'class' => 'w-100',
										'disabled' => ! $can_edit
									)
								); ?>
							</td>
						</tr>
						<tr>
							<th scope="row">
								<?php echo FormFieldHelper::label(
									'projectpress-default-type',
									__( 'Default Project Type', 'projectpress' )
								); ?>
							</th>
							<td>
								<?php echo FormFieldHelper::select(
									'projectpress_general[project_default_type_id]',
									array( 0 => __( 'No default type', 'projectpress' ) ) + $project_type_options,
									$project_default_type_id,
									array(
										'id' => 'projectpress-default-type',
										'class' => 'w-100',
										'disabled' => ! $can_edit
									)
								); ?>
							</td>
						</tr>
						<tr>
							<th scope="row">
								<?php echo FormFieldHelper::label(
									'projectpress-owner-policy',
									__( 'Default Owner Policy', 'projectpress' )
								); ?>
							</th>
							<td>
								<?php echo FormFieldHelper::select(
									'projectpress_general[project_default_owner_policy]',
									array(
										'creator'       => __( 'Project creator', 'projectpress' ),
										'selected_user' => __( 'Selected user', 'projectpress' ),
									),
									$project_default_owner_policy,
									array(
										'id' => 'projectpress-owner-policy',
										'class' => 'w-100',
										'disabled' => ! $can_edit
									)
								); ?>
							</td>
						</tr>
						<tr>
							<th scope="row">
								<?php echo FormFieldHelper::label(
									'projectpress-default-owner',
									__( 'Default Project Owner', 'projectpress' )
								); ?>
							</th>
							<td>
								<?php echo FormFieldHelper::select(
									'projectpress_general[project_default_owner_id]',
									array( 0 => __( 'Select a user', 'projectpress' ) ) + $project_owner_options,
									$project_default_owner_id,
									array(
										'id' => 'projectpress-default-owner',
										'class' => 'w-100',
										'disabled' => ! $can_edit
									)
								); ?>
							</td>
						</tr>
						<tr>
							<th scope="row">
								<?php echo FormFieldHelper::label(
									'projectpress-default-team',
									__( 'Default Project Team', 'projectpress' )
								); ?>
							</th>
							<td>
								<?php echo FormFieldHelper::select(
									'projectpress_general[project_default_team_id]',
									array( 0 => __( 'No default team', 'projectpress' ) ) + $project_team_options,
									$project_default_team_id,
									array(
										'id' => 'projectpress-default-team',
										'class' => 'w-100',
										'disabled' => ! $can_edit
									)
								); ?>
							</td>
						</tr>
						<tr>
							<th scope="row">
								<?php echo FormFieldHelper::label(
									'projectpress-key-generation',
									__( 'Project Key Generation', 'projectpress' )
								); ?>
							</th>
							<td>
								<?php echo FormFieldHelper::select(
									'projectpress_general[project_key_generation_mode]',
									array(
										'automatic'                        => __( 'Automatic', 'projectpress' ),
										'automatic_with_manual_override'   => __( 'Automatic with authorised manual entry', 'projectpress' ),
									),
									$project_key_generation_mode,
									array(
										'id' => 'projectpress-key-generation',
										'class' => 'w-100',
										'disabled' => ! $can_edit
									)
								); ?>
							</td>
						</tr>
						<tr>
							<th scope="row">
								<?php echo FormFieldHelper::label(
									'projectpress-key-prefix',
									__( 'Automatic Project Key Prefix', 'projectpress' )
								); ?>
							</th>
							<td>
								<?php echo FormFieldHelper::text_input(
									'projectpress_general[project_key_prefix]',
									$project_key_prefix,
									array(
										'id' => 'projectpress-key-prefix',
										'class' => 'w-100',
										'disabled' => ! $can_edit
									)
								); ?>
							</td>
						</tr>
						<tr>
							<th scope="row">
								<?php echo FormFieldHelper::label(
									'projectpress-slug-generation',
									__( 'Project Slug Generation', 'projectpress' )
								); ?>
							</th>
							<td>
								<?php echo FormFieldHelper::select(
									'projectpress_general[project_slug_generation]',
									array(
										'from_name'                        => __( 'Generate from project name', 'projectpress' ),
										'from_name_with_manual_override'   => __( 'Generate from name with authorised manual entry', 'projectpress' ),
									),
									$project_slug_generation,
									array(
										'id' => 'projectpress-slug-generation',
										'class' => 'w-100',
										'disabled' => ! $can_edit
									)
								); ?>
							</td>
						</tr>

						<tr><th colspan="2"><h2><?php esc_html_e( 'Navigation and Project Lists', 'projectpress' ); ?></h2></th></tr>
						<tr>
							<th scope="row">
								<?php echo FormFieldHelper::label(
									'projectpress-frontend-destination',
									__( 'Frontend Landing Destination', 'projectpress' )
								); ?>
							</th>
							<td>
								<?php echo FormFieldHelper::select(
									'projectpress_general[frontend_landing_destination]',
									array(
										'projects' => __( 'Project directory', 'projectpress' ),
										'dashboard' => __( 'Project dashboard', 'projectpress' )
									),
									$frontend_landing_destination,
									array(
										'id' => 'projectpress-frontend-destination',
										'class' => 'w-100',
										'disabled' => ! $can_edit
									)
								); ?></td>
						</tr>
						<tr>
							<th scope="row">
								<?php echo FormFieldHelper::label(
									'projectpress-backend-destination',
									__( 'Backend Landing Destination', 'projectpress' )
								); ?>
							</th>
							<td>
								<?php echo FormFieldHelper::select(
									'projectpress_general[backend_landing_destination]',
									array(
										'projects' => __( 'Project list', 'projectpress' ),
										'dashboard' => __( 'Project dashboard', 'projectpress' )
									),
									$backend_landing_destination,
									array(
										'id' => 'projectpress-backend-destination',
										'class' => 'w-100',
										'disabled' => ! $can_edit
									)
								); ?>
							</td>
						</tr>
						<tr>
							<th scope="row">
								<?php echo FormFieldHelper::label(
									'projectpress-workspace-tab',
									__( 'Default Project Workspace Section', 'projectpress' )
								); ?>
							</th>
							<td>
								<?php echo FormFieldHelper::select(
									'projectpress_general[project_default_workspace_tab]',
									array(
										'overview' => __( 'Overview', 'projectpress' ),
										'details' => __( 'Details', 'projectpress' ),
										'members' => __( 'Members', 'projectpress' ),
										'tasks' => __( 'Tasks', 'projectpress' ),
										'milestones' => __( 'Milestones', 'projectpress' ),
										'planning' => __( 'Planning', 'projectpress' )
									),
									$project_default_workspace_tab,
									array(
										'id' => 'projectpress-workspace-tab',
										'class' => 'w-100',
										'disabled' => ! $can_edit
									)
								); ?>
							</td>
						</tr>
						<tr>
							<th scope="row">
								<?php echo FormFieldHelper::label(
									'projectpress-frontend-per-page',
									__( 'Frontend Projects Per Page', 'projectpress' )
								); ?>
							</th>
							<td>
								<?php echo FormFieldHelper::input(
									'projectpress_general[frontend_projects_per_page]',
									(string) $frontend_projects_per_page,
									array(
										'id' => 'projectpress-frontend-per-page',
										'type' => 'number',
										'min' => 1,
										'max' => 100,
										'step' => 1,
										'class' => 'w-100',
										'disabled' => ! $can_edit
									)
								); ?>
							</td>
						</tr>
						<tr>
							<th scope="row">
								<?php echo FormFieldHelper::label(
									'projectpress-backend-per-page',
									__( 'Backend Projects Per Page', 'projectpress' )
								); ?>
							</th>
							<td>
								<?php echo FormFieldHelper::input(
									'projectpress_general[backend_projects_per_page]',
									(string) $backend_projects_per_page,
									array(
										'id' => 'projectpress-backend-per-page',
										'type' => 'number',
										'min' => 1,
										'max' => 100,
										'step' => 1,
										'class' => 'w-100',
										'disabled' => ! $can_edit
									)
								); ?>
							</td>
						</tr>
						<tr>
							<th scope="row">
								<?php echo FormFieldHelper::label(
									'projectpress-list-order-by',
									__( 'Default Project Sorting', 'projectpress' )
								); ?>
							</th>
							<td>
								<?php echo FormFieldHelper::select(
									'projectpress_general[project_list_order_by]',
									array(
										'id' => __( 'Project ID', 'projectpress' ),
										'project_name' => __( 'Project name', 'projectpress' ),
										'status' => __( 'Status', 'projectpress' ),
										'priority' => __( 'Priority', 'projectpress' ),
										'start_date' => __( 'Start date', 'projectpress' ),
										'target_end_date' => __( 'Target end date', 'projectpress' ),
										'created_at' => __( 'Created date', 'projectpress' ),
										'updated_at' => __( 'Last updated', 'projectpress' )
									),
									$project_list_order_by,
									array(
										'id' => 'projectpress-list-order-by',
										'class' => 'w-100',
										'disabled' => ! $can_edit
									)
								); ?>
							</td>
						</tr>
						<tr>
							<th scope="row">
								<?php echo FormFieldHelper::label(
									'projectpress-list-order',
									__( 'Default Sort Direction', 'projectpress' )
								); ?>
							</th>
							<td>
								<?php echo FormFieldHelper::select(
									'projectpress_general[project_list_order]',
									array(
										'ASC' => __( 'Ascending', 'projectpress' ),
										'DESC' => __( 'Descending', 'projectpress' )
									),
									$project_list_order,
									array(
										'id' => 'projectpress-list-order',
										'class' => 'w-100',
										'disabled' => ! $can_edit
									)
								); ?>
							</td>
						</tr>
						<tr>
							<th scope="row">
								<?php echo FormFieldHelper::label(
									'projectpress-include-archived',
									__( 'Archived Projects', 'projectpress' )
								); ?>
							</th>
							<td>
								<input type="hidden" name="projectpress_general[project_list_include_archived]" value="0" />
								<?php echo FormFieldHelper::checkbox(
									'projectpress_general[project_list_include_archived]',
									'1',
									__( 'Include archived projects in lists by default', 'projectpress' ),
									array(
										'id' => 'projectpress-include-archived',
										'checked' => $project_list_include_archived,
										'class' => 'w-100',
										'disabled' => ! $can_edit
									)
								); ?>
							</td>
						</tr>

						<tr><th colspan="2"><h2><?php esc_html_e( 'Dates and Localisation', 'projectpress' ); ?></h2></th></tr>
						<tr>
							<th scope="row">
								<?php echo FormFieldHelper::label(
									'projectpress-date-format',
									__( 'Date Format', 'projectpress' )
								); ?>
							</th>
							<td>
								<?php echo FormFieldHelper::text_input(
									'projectpress_general[project_date_format]',
									$project_date_format,
									array(
										'id' => 'projectpress-date-format',
										'class' => 'w-100',
										'disabled' => ! $can_edit
									)
								); ?>
							</td>
						</tr>
						<tr>
							<th scope="row">
								<?php echo FormFieldHelper::label(
									'projectpress-time-format',
									__( 'Time Format', 'projectpress' )
								); ?>
							</th>
							<td>
								<?php echo FormFieldHelper::text_input(
									'projectpress_general[project_time_format]',
									$project_time_format,
									array(
										'id' => 'projectpress-time-format',
										'class' => 'w-100',
										'disabled' => ! $can_edit
									)
								); ?>
							</td>
						</tr>
						<tr>
							<th scope="row">
								<?php echo FormFieldHelper::label(
									'projectpress-week-start',
									__( 'Week Starts On', 'projectpress' )
								); ?>
							</th>
							<td>
								<?php echo FormFieldHelper::select(
									'projectpress_general[project_week_start]',
									array( 'inherit' => __( 'Inherit WordPress setting', 'projectpress' ) ) + $weekday_options,
									$project_week_start,
									array(
										'id' => 'projectpress-week-start',
										'class' => 'w-100',
										'disabled' => ! $can_edit
									)
								); ?>
							</td>
						</tr>

						<tr><th colspan="2"><h2><?php esc_html_e( 'Working Calendar', 'projectpress' ); ?></h2></th></tr>
						<tr>
							<th scope="row">
								<?php echo FormFieldHelper::label(
									'projectpress-working-days',
									__( 'Working Days', 'projectpress' )
								); ?>
							</th>
							<td>
								<?php echo FormFieldHelper::select(
									'projectpress_general[project_working_days][]',
									$weekday_options,
									$project_working_days,
									array(
										'id' => 'projectpress-working-days',
										'multiple' => true,
										'size' => 7,
										'class' => 'w-100',
										'disabled' => ! $can_edit
									)
								); ?>
							</td>
						</tr>
						<tr>
							<th scope="row">
								<?php echo FormFieldHelper::label(
									'projectpress-working-hours',
									__( 'Standard Working Hours Per Day', 'projectpress' )
								); ?>
							</th>
							<td>
								<?php echo FormFieldHelper::input(
									'projectpress_general[project_working_hours_per_day]',
									(string) $project_working_hours_per_day,
									array(
										'id' => 'projectpress-working-hours',
										'type' => 'number',
										'min' => 1,
										'max' => 24,
										'step' => 1,
										'class' => 'w-100',
										'disabled' => ! $can_edit
									)
								); ?>
							</td>
						</tr>
						<tr>
							<th scope="row">
								<?php echo FormFieldHelper::label(
									'projectpress-calendar-overrides',
									__( 'Project Calendar Overrides', 'projectpress' )
								); ?>
							</th>
							<td>
								<input type="hidden" name="projectpress_general[project_allow_calendar_overrides]" value="0" />
								<?php echo FormFieldHelper::checkbox(
									'projectpress_general[project_allow_calendar_overrides]',
									'1',
									__( 'Allow authorised project-specific calendar overrides', 'projectpress' ),
									array(
										'id' => 'projectpress-calendar-overrides',
										'checked' => $project_allow_calendar_overrides,
										'class' => 'w-100',
										'disabled' => ! $can_edit
									)
								); ?>
							</td>
						</tr>

						<tr><th colspan="2"><h2><?php esc_html_e( 'Frontend Discoverability', 'projectpress' ); ?></h2></th></tr>
						<tr>
							<th scope="row">
								<?php echo FormFieldHelper::label(
									'projectpress-allow-indexing',
									__( 'Search-engine Indexing', 'projectpress' )
								); ?>
							</th>
							<td>
								<input type="hidden" name="projectpress_general[frontend_allow_indexing]" value="0" />
								<?php echo FormFieldHelper::checkbox(
									'projectpress_general[frontend_allow_indexing]',
									'1',
									__( 'Allow indexing of public project pages', 'projectpress' ),
									array(
										'id' => 'projectpress-allow-indexing',
										'checked' => $frontend_allow_indexing,
										'class' => 'w-100',
										'disabled' => ! $can_edit
									)
								); ?>
							</td>
						</tr>
						<tr>
							<th scope="row">
								<?php echo FormFieldHelper::label(
									'projectpress-include-sitemap',
									__( 'Project Sitemap', 'projectpress' )
								); ?>
							</th>
							<td>
								<input type="hidden" name="projectpress_general[frontend_include_in_sitemap]" value="0" />
								<?php echo FormFieldHelper::checkbox(
									'projectpress_general[frontend_include_in_sitemap]',
									'1',
									__( 'Include public projects in the sitemap', 'projectpress' ),
									array(
										'id' => 'projectpress-include-sitemap',
										'checked' => $frontend_include_in_sitemap,
										'class' => 'w-100',
										'disabled' => ! $can_edit
									)
								); ?>
							</td>
						</tr>
						<tr>
							<th scope="row">
								<?php echo FormFieldHelper::label(
									'projectpress-structured-metadata',
									__( 'Frontend Structured Metadata', 'projectpress' )
								); ?>
							</th>
							<td>
								<input type="hidden" name="projectpress_general[frontend_enable_structured_metadata]" value="0" />
								<?php echo FormFieldHelper::checkbox(
									'projectpress_general[frontend_enable_structured_metadata]',
									'1',
									__( 'Output supported structured metadata for public project pages', 'projectpress' ),
									array(
										'id' => 'projectpress-structured-metadata',
										'checked' => $frontend_enable_structured_metadata,
										'class' => 'w-100',
										'disabled' => ! $can_edit
									)
								); ?>
							</td>
						</tr>
						<tr>
							<th colspan="2">
								<h2><?php esc_html_e( 'Client Account Numbers', 'projectpress' ); ?></h2>
								<p class="text-secondary mb-0"><?php esc_html_e( 'Configure how account numbers are generated and assigned to clients.', 'projectpress' ); ?></p>
							</th>
						</tr>
						<tr data-client-account-setting>
							<th scope="row">
								<?php echo FormFieldHelper::label(
									'projectpress-client-account-enabled',
									__( 'Enable Client Account Numbers', 'projectpress' ),
									array(
										'description' => __( 'Automatically assign a unique account number when a new client is created.', 'projectpress' ),
										'tooltip' => __( 'When enabled, ProjectPress generates a client account number using the configured format and numbering rules.', 'projectpress' )
									)
								); ?>
							</th>
							<td>
								<input type="hidden" name="projectpress_general[client_account_numbers_enabled]" value="0" />
								<?php echo FormFieldHelper::switch(
									'projectpress_general[client_account_numbers_enabled]',
									'1',
									__( 'Enabled', 'projectpress' ),
									array(
										'id' => 'projectpress-client-account-enabled',
										'checked' => $client_account_numbers_enabled,
										'disabled' => ! $can_edit
									)
								); ?>
							</td>
						</tr>
						<tr data-client-account-generated>
							<th scope="row">
								<?php echo FormFieldHelper::label(
									'projectpress-client-account-format',
									__( 'Account Number Format', 'projectpress' ),
									array(
										'description' => __( 'Available placeholders: {prefix}, {number}, {year}, {year_short}, {month}, {day}.', 'projectpress' ),
										'tooltip' => __( 'The format must contain {number}. Unsupported placeholders are invalid.', 'projectpress' )
									)
								); ?>
							</th>
							<td>
								<?php echo FormFieldHelper::text_input(
									'projectpress_general[client_account_number_format]',
									$client_account_number_format,
									array(
										'id' => 'projectpress-client-account-format',
										'placeholder' => '{prefix}-{number}',
										'class' => 'w-100',
										'disabled' => ! $can_edit || ! $client_account_numbers_enabled
									)
								); ?>
							</td>
						</tr>
						<tr data-client-account-generated>
							<th scope="row">
								<?php echo FormFieldHelper::label(
									'projectpress-client-account-prefix',
									__( 'Account Number Prefix', 'projectpress' ),
									array(
										'description' => __( 'Text used for the {prefix} placeholder.', 'projectpress' ),
										'tooltip' => __( 'Prefix changes apply only to new client account numbers.', 'projectpress' )
									)
								); ?>
							</th>
							<td>
								<?php echo FormFieldHelper::text_input(
									'projectpress_general[client_account_number_prefix]',
									$client_account_number_prefix,
									array(
										'id' => 'projectpress-client-account-prefix',
										'placeholder' => 'CLI',
										'class' => 'w-100',
										'disabled' => ! $can_edit || ! $client_account_numbers_enabled
									)
								); ?>
								<small class="text-secondary d-block mt-1" data-client-account-prefix-status></small>
							</td>
						</tr>
						<tr data-client-account-generated>
							<th scope="row">
								<?php echo FormFieldHelper::label(
									'projectpress-client-account-start',
									__( 'Starting Number', 'projectpress' ),
									array(
										'description' => __( 'Set the first sequential number used when numbering begins.', 'projectpress' ),
										'tooltip' => __( 'Once client numbers have started, changing this value does not renumber existing clients.', 'projectpress' )
									)
								); ?>
							</th>
							<td>
								<?php echo FormFieldHelper::input(
									'projectpress_general[client_account_number_start]',
									(string) $client_account_number_start,
									array(
										'id' => 'projectpress-client-account-start',
										'type' => 'number',
										'min' => 1,
										'class' => 'w-100',
										'disabled' => ! $can_edit || ! $client_account_numbers_enabled
									)
								); ?>
							</td>
						</tr>
						<tr data-client-account-generated>
							<th scope="row">
								<?php echo FormFieldHelper::label(
									'projectpress-client-account-length',
									__( 'Number Length', 'projectpress' ),
									array(
										'description' => __( 'Minimum number of digits used for the sequential number.', 'projectpress' ),
										'tooltip' => __( 'Leading zeroes are added automatically. The number can exceed this length naturally.', 'projectpress' )
									)
								); ?>
							</th>
							<td>
								<?php echo FormFieldHelper::input(
									'projectpress_general[client_account_number_length]',
									(string) $client_account_number_length,
									array(
										'id' => 'projectpress-client-account-length',
										'type' => 'number',
										'min' => 1,
										'max' => 12,
										'class' => 'w-100',
										'disabled' => ! $can_edit || ! $client_account_numbers_enabled
									)
								); ?>
							</td>
						</tr>
						<tr data-client-account-generated>
							<th scope="row">
								<?php echo FormFieldHelper::label(
									'projectpress-client-account-next',
									__( 'Next Account Number', 'projectpress' ),
									array(
										'description' => __( 'Shows the next sequential number that will be used.', 'projectpress' )
									)
								); ?>
							</th>
							<td>
								<div class="d-flex align-items-center gap-2">
									<?php echo FormFieldHelper::input(
										'projectpress_general[client_account_number_next]',
										(string) $client_account_number_next,
										array(
											'id' => 'projectpress-client-account-next',
											'type' => 'number',
											'min' => 1,
											'class' => 'w-auto',
											'disabled' => true
										)
									); ?>
									<button type="button" class="btn btn-outline-primary" data-bs-toggle="modal" data-bs-target="#projectpress-client-account-sequence-modal">
										<?php esc_html_e( 'Change Sequence', 'projectpress' ); ?>
									</button>
								</div>
							</td>
						</tr>
						<tr data-client-account-setting>
							<th scope="row">
								<?php echo FormFieldHelper::label(
									'projectpress-client-account-manual',
									__( 'Allow Manual Account Numbers', 'projectpress' ),
									array(
										'description' => __( 'Allow administrators to manually specify or change a client account number.', 'projectpress' ),
										'tooltip' => __( 'Manual values must remain unique. They do not advance the automatic sequence.', 'projectpress' )
									)
								); ?>
							</th>
							<td>
								<input type="hidden" name="projectpress_general[client_account_number_manual]" value="0" />
								<?php echo FormFieldHelper::switch(
									'projectpress_general[client_account_number_manual]',
									'1',
									__( 'Allow Manual Account Numbers', 'projectpress' ),
									array(
										'id' => 'projectpress-client-account-manual',
										'checked' => $client_account_number_manual,
										'disabled' => ! $can_edit
									)
								); ?>
							</td>
						</tr>
						<tr data-client-account-generated>
							<th scope="row">
								<?php echo FormFieldHelper::label(
									'projectpress-client-account-preview',
									__( 'Account Number Preview', 'projectpress' )
								); ?>
							</th>
							<td>
								<div class="alert alert-info mb-0" role="status">
									<span class="d-block fw-semibold"><?php esc_html_e( 'Next client account number', 'projectpress' ); ?></span>
									<code class="fs-5" data-client-account-preview><?php echo esc_html( '' ); ?></code>
								</div>
							</td>
						</tr>
					</tbody>
				</table>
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

		<div class="modal fade" id="projectpress-client-account-sequence-modal" tabindex="-1" aria-hidden="true">
			<div class="modal-dialog modal-dialog-centered">
				<div class="modal-content">
					<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
						<div class="modal-header">
							<h5 class="modal-title"><?php esc_html_e( 'Change Client Account Sequence', 'projectpress' ); ?></h5>
							<button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="<?php esc_attr_e( 'Close', 'projectpress' ); ?>"></button>
						</div>
						<div class="modal-body">
							<?php echo FormFieldHelper::input( 'action', 'projectpress_client_account_sequence_save', array( 'type' => 'hidden' ) ); ?>
							<?php wp_nonce_field( 'projectpress_client_account_sequence_save' ); ?>
							<?php echo FormFieldHelper::label( 'projectpress-client-account-sequence-next', __( 'Next Sequence Number', 'projectpress' ), array( 'description' => __( 'Changing the sequence could affect future account numbers and cannot create duplicates.', 'projectpress' ), 'tooltip' => __( 'The value must be positive and the generated account number must not already exist.', 'projectpress' ) ) ); ?>
							<?php echo FormFieldHelper::input(
								'client_account_number_next',
								(string) $client_account_number_next,
								array(
									'id' => 'projectpress-client-account-sequence-next',
									'type' => 'number',
									'min' => 1,
									'class' => 'w-100',
									'disabled' => ! $can_edit
								)
							); ?>
						</div>
						<div class="modal-footer">
							<?php echo FormFieldHelper::button( __( 'Cancel', 'projectpress' ), array( 'type' => 'button', 'class' => 'btn-outline-secondary', 'data-bs-dismiss' => 'modal' ) ); ?>
							<?php echo FormFieldHelper::button( __( 'Change Sequence', 'projectpress' ), array( 'type' => 'submit', 'class' => 'btn-primary', 'disabled' => ! $can_edit ) ); ?>
						</div>
					</form>
				</div>
			</div>
		</div>
		<?php
	}
}
