<?php
/**
 * Project people and communication workspace controller.
 *
 * @package ProjectPress
 * @subpackage Admin/Manager/Projects
 * @since 1.0.0
 */
namespace ProjectPress\Admin\Manager\Projects;

use ProjectPress\Includes\Functions\Helpers\RequestHelper;
use ProjectPress\Includes\Functions\Helpers\FormFieldHelper;
use ProjectPress\Includes\Project\Communication\NotificationRepository;
use ProjectPress\Includes\Project\Communication\NotificationService;
use ProjectPress\Includes\Project\Core\Project;
use ProjectPress\Includes\Project\Core\ProjectPermissions;
use ProjectPress\Includes\Project\People\TimeSheetRepository;
use ProjectPress\Includes\Project\People\TimeSheetService;
use ProjectPress\Includes\Project\ProjectManager as DomainProjectManager;
use WP_Error;

if (!defined("ABSPATH")) {
	exit();
}

/**
 * Renders and handles timesheet and notification records.
 */
final class PeopleCommunication {
	/**
	 * Domain project manager.
	 *
	 * @var DomainProjectManager
	 */
	private DomainProjectManager $projects;

	/**
	 * Project permissions service.
	 *
	 * @var ProjectPermissions
	 */
	private ProjectPermissions $permissions;

	/**
	 * Constructor.
	 *
	 * @param DomainProjectManager|null $projects   Domain project manager.
	 * @param ProjectPermissions|null   $permissions Project permissions service.
	 */
	public function __construct(?DomainProjectManager $projects = null, ?ProjectPermissions $permissions = null) {
		$this->projects = $projects ?? DomainProjectManager::get_instance();
		$this->permissions = $permissions ?? new ProjectPermissions();
	}

	/**
	 * Render timesheets and notifications for a project.
	 *
	 * @param Project $project Project to render.
	 * @return void
	 */
	public function render(Project $project): void {
		$times = new TimeSheetRepository()->for_project($project->get_id());
		$notes = new NotificationRepository()->for_project($project->get_id());
		$can = $this->permissions->can_edit($project);
		?>
		<section class="ppw-page" data-ppw-page="people-communication" data-ppw-default-view="list">
			<div class="ppw-heading">
				<div>
					<h2><?php esc_html_e("People & Communication", "projectpress"); ?></h2>
					<p><?php esc_html_e("Timesheets and project notifications", "projectpress"); ?></p>
				</div>
			</div>
			<div class="ppw-toolbar">
				<div class="ppw-view-switch" role="group" aria-label="<?php esc_attr_e("Display view", "projectpress"); ?>">
					<button type="button" class="ppw-view-button is-active" data-ppw-switch="list" aria-pressed="true"><?php esc_html_e("List", "projectpress"); ?></button>
					<button type="button" class="ppw-view-button" data-ppw-switch="cards" aria-pressed="false"><?php esc_html_e("Cards", "projectpress"); ?></button>
				</div>
				<label class="ppw-search">
					<span class="screen-reader-text"><?php esc_html_e("Search records", "projectpress"); ?></span>
					<input class="form-control" type="search" data-ppw-search placeholder="<?php esc_attr_e("Search…", "projectpress"); ?>">
				</label>
			</div>
			<div class="ppw-panel" data-ppw-panel="list">
		<div class="row g-4">
			<div class="col-xl-6">
				<div class="card card-body">
					<h2 class="h4">
						<?php esc_html_e("Timesheets", "projectpress"); ?>
					</h2>

					<?php foreach ($times as $item): ?>
						<div class="border rounded p-2 mb-2" data-ppw-record>
							<strong>
								<?php
								echo esc_html(
									sprintf(
										__("%1$d minutes · User %2$d", "projectpress"),
										$item->get_minutes(),
										$item->get_user_id(),
									),
								);
								?>
							</strong>

							<?php if ($can): ?>
								<?php $this->delete_form("timesheet", $project->get_id(), $item->get_id()); ?>
							<?php endif; ?>
						</div>
					<?php endforeach; ?>

					<?php if ($can): ?>
						<form
							method="post"
							action="<?php echo esc_url(admin_url("admin-post.php")); ?>"
						>
							<?php echo FormFieldHelper::input( 'action', 'projectpress_workspace_people_save', array( 'type' => 'hidden' ) ); ?>
							<?php echo FormFieldHelper::input( 'project_id', (string) $project->get_id(), array( 'type' => 'hidden' ) ); ?>
							<?php echo FormFieldHelper::input( 'type', 'timesheet', array( 'type' => 'hidden' ) ); ?>
							<?php wp_nonce_field("projectpress_workspace_people_save"); ?>

							<?php echo FormFieldHelper::label( 'timesheet-user-id', __( "User ID", "projectpress" ) ); ?>
							<?php echo FormFieldHelper::input( 'user_id', '', array( 'id' => 'timesheet-user-id', 'type' => 'number', 'min' => 1, 'required' => true ) ); ?>

							<?php echo FormFieldHelper::label( 'timesheet-minutes', __( "Minutes", "projectpress" ), array( 'class' => 'mt-2' ) ); ?>
							<?php echo FormFieldHelper::input( 'minutes', '', array( 'id' => 'timesheet-minutes', 'type' => 'number', 'min' => 1, 'required' => true ) ); ?>

							<?php echo FormFieldHelper::label( 'timesheet-work-date', __( "Work date", "projectpress" ), array( 'class' => 'mt-2' ) ); ?>
							<?php echo FormFieldHelper::input( 'work_date', '', array( 'id' => 'timesheet-work-date', 'type' => 'date' ) ); ?>

							<?php echo FormFieldHelper::label( 'timesheet-description', __( "Description", "projectpress" ), array( 'class' => 'mt-2' ) ); ?>
							<?php echo FormFieldHelper::textarea( 'description', '', array( 'id' => 'timesheet-description', 'rows' => 4 ) ); ?>

							<?php echo FormFieldHelper::button( __( "Add Time", "projectpress" ), array( 'type' => 'submit', 'class' => 'btn-primary mt-3' ) ); ?>
						</form>
					<?php endif; ?>
				</div>
			</div>

			<div class="col-xl-6">
				<div class="card card-body">
					<h2 class="h4">
						<?php esc_html_e("Project Notifications", "projectpress"); ?>
					</h2>

					<?php foreach ($notes as $item): ?>
						<div class="border rounded p-2 mb-2" data-ppw-record>
							<strong>
								<?php echo esc_html(sprintf(__("User %d", "projectpress"), $item->get_recipient_id())); ?>
							</strong>
							<div>
								<?php echo esc_html($item->get_message()); ?>
							</div>

							<?php if ($can): ?>
								<?php $this->delete_form("notification", $project->get_id(), $item->get_id()); ?>
							<?php endif; ?>
						</div>
					<?php endforeach; ?>

					<?php if ($can): ?>
						<form
							method="post"
							action="<?php echo esc_url(admin_url("admin-post.php")); ?>"
						>
							<?php echo FormFieldHelper::input( 'action', 'projectpress_workspace_people_save', array( 'type' => 'hidden' ) ); ?>
							<?php echo FormFieldHelper::input( 'project_id', (string) $project->get_id(), array( 'type' => 'hidden' ) ); ?>
							<?php echo FormFieldHelper::input( 'type', 'notification', array( 'type' => 'hidden' ) ); ?>
							<?php wp_nonce_field("projectpress_workspace_people_save"); ?>

							<?php echo FormFieldHelper::label( 'notification-recipient-id', __( "Recipient User ID", "projectpress" ) ); ?>
							<?php echo FormFieldHelper::input( 'recipient_id', '', array( 'id' => 'notification-recipient-id', 'type' => 'number', 'min' => 1, 'required' => true ) ); ?>

							<?php echo FormFieldHelper::label( 'notification-message', __( "Message", "projectpress" ), array( 'class' => 'mt-2' ) ); ?>
							<?php echo FormFieldHelper::textarea( 'message', '', array( 'id' => 'notification-message', 'rows' => 4, 'required' => true ) ); ?>

							<?php echo FormFieldHelper::button( __( "Add Notification", "projectpress" ), array( 'type' => 'submit', 'class' => 'btn-primary mt-3' ) ); ?>
						</form>
					<?php endif; ?>
				</div>
			</div>
		</div>
			</div>
			<div class="ppw-panel" data-ppw-panel="cards" hidden>
				<div class="ppw-cards">
					<?php foreach ($times as $item): ?>
						<article class="ppw-record-card" data-ppw-record>
							<div class="ppw-record-icon"><i class="fa-regular fa-clock" aria-hidden="true"></i></div>
							<div>
								<h3><?php echo esc_html(sprintf(__("User %d", "projectpress"), $item->get_user_id())); ?></h3>
								<p><?php echo esc_html(sprintf(__("%d minutes", "projectpress"), $item->get_minutes())); ?></p>
							</div>
						</article>
					<?php endforeach; ?>
					<?php foreach ($notes as $item): ?>
						<article class="ppw-record-card" data-ppw-record>
							<div class="ppw-record-icon"><i class="fa-regular fa-bell" aria-hidden="true"></i></div>
							<div>
								<h3><?php echo esc_html(sprintf(__("User %d", "projectpress"), $item->get_recipient_id())); ?></h3>
								<p><?php echo esc_html($item->get_message()); ?></p>
							</div>
						</article>
					<?php endforeach; ?>
					<?php if (empty($times) && empty($notes)): ?>
						<p class="ppw-empty"><?php esc_html_e("No records to display yet.", "projectpress"); ?></p>
					<?php endif; ?>
				</div>
			</div>
		</section>
		<?php
	}

	/**
	 * Render a delete form for a people or communication record.
	 *
	 * @param string $type       Record type.
	 * @param int    $project_id Project ID.
	 * @param int    $id         Record ID.
	 * @return void
	 */
	private function delete_form(string $type, int $project_id, int $id): void {
		?>
		<form
			class="mt-2"
			method="post"
			action="<?php echo esc_url(admin_url("admin-post.php")); ?>"
		>
			<?php echo FormFieldHelper::input( 'action', 'projectpress_workspace_people_delete', array( 'type' => 'hidden' ) ); ?>
			<?php echo FormFieldHelper::input( 'project_id', (string) $project_id, array( 'type' => 'hidden' ) ); ?>
			<?php echo FormFieldHelper::input( 'type', (string) $type, array( 'type' => 'hidden' ) ); ?>
			<?php echo FormFieldHelper::input( 'record_id', (string) $id, array( 'type' => 'hidden' ) ); ?>
			<?php wp_nonce_field("projectpress_workspace_people_delete"); ?>

			<?php echo FormFieldHelper::button( __( "Delete", "projectpress" ), array( 'type' => 'submit', 'class' => 'btn-sm btn-outline-danger' ) ); ?>
		</form>
		<?php
	}

	/**
	 * Handle timesheet or notification creation.
	 *
	 * @return void
	 */
	public function handle_save(): void {
		check_admin_referer("projectpress_workspace_people_save");
		$id = RequestHelper::integer($_POST, "project_id", 0);
		$type = RequestHelper::key($_POST, "type", "");

		if ("timesheet" === $type) {
			$repo = new TimeSheetRepository();
			$result = new TimeSheetService(
				$repo,
				$this->projects->repository(),
				$this->permissions,
			)->create($id, [
				"user_id" => RequestHelper::integer($_POST, "user_id", 0),
				"minutes" => RequestHelper::integer($_POST, "minutes", 0),
				"work_date" => RequestHelper::text($_POST, "work_date", ""),
				"description" => RequestHelper::text($_POST, "description", ""),
			]);
		} elseif ("notification" === $type) {
			$repo = new NotificationRepository();
			$result = new NotificationService(
				$repo,
				$this->projects->repository(),
				$this->permissions,
			)->create($id, [
				"recipient_id" => RequestHelper::integer($_POST, "recipient_id", 0),
				"message" => RequestHelper::text($_POST, "message", ""),
			]);
		} else {
			$result = new WP_Error("projectpress_people_type_invalid", __("Invalid record type.", "projectpress"));
		}

		$this->redirect($id, $result);
	}

	/**
	 * Handle timesheet or notification deletion.
	 *
	 * @return void
	 */
	public function handle_delete(): void {
		check_admin_referer("projectpress_workspace_people_delete");
		$id = RequestHelper::integer($_POST, "project_id", 0);
		$type = RequestHelper::key($_POST, "type", "");

		if ("timesheet" === $type) {
			$repo = new TimeSheetRepository();
			$record = $repo->find(RequestHelper::integer($_POST, "record_id", 0));
			$result =
				$record && $record->get_project_id() === $id
					? new TimeSheetService(
						$repo,
						$this->projects->repository(),
						$this->permissions,
					)->delete($record)
					: new WP_Error(
						"projectpress_timesheet_not_found",
						__("Timesheet not found.", "projectpress"),
					);
		} else {
			$repo = new NotificationRepository();
			$record = $repo->find(RequestHelper::integer($_POST, "record_id", 0));
			$result =
				$record && $record->get_project_id() === $id
					? new NotificationService(
						$repo,
						$this->projects->repository(),
						$this->permissions,
					)->delete($record)
					: new WP_Error(
						"projectpress_notification_not_found",
						__("Notification not found.", "projectpress"),
					);
		}

		$this->redirect($id, $result);
	}

	/**
	 * Redirect back to the people and communication workspace tab.
	 *
	 * @param int   $id     Project ID.
	 * @param mixed $result Service or validation result.
	 * @return void
	 */
	private function redirect(int $id, $result): void {
		$url = add_query_arg(
			[
				"page" => "projectpress",
				"group" => "projects",
				"project_id" => absint($id),
				"tab" => "people-communication",
			],
			admin_url("admin.php"),
		);
		$url = is_wp_error($result)
			? add_query_arg("project_error", rawurlencode($result->get_error_message()), $url)
			: add_query_arg("project_saved", "1", $url);

		wp_safe_redirect($url);
		exit();
	}
}
