<?php
/**
 * Settings-related admin functions for ProjectPress.
 *
 * @package ProjectPress
 * @subpackage Includes\Functions\Admin
 * @since 1.0.0
 */
namespace ProjectPress\Includes\Functions\Admin;
use ProjectPress\Includes\Settings\Settings;
if ( ! defined( 'ABSPATH' ) ) { exit; }
final class FunctionsSettings {
 private FunctionsPlugins $plugin_functions;
 public function __construct( FunctionsPlugins $plugin_functions ) { $this->plugin_functions = $plugin_functions; }
 public function register_settings(): void {}
 public function save_settings(): void {
  $action=isset($_POST['action'])?sanitize_key(wp_unslash($_POST['action'])):'';
  $map=array('projectpress_save_general_settings'=>'general_save','projectpress_save_projects_settings'=>'projects_save','projectpress_save_layout_settings'=>'layout_save','projectpress_save_access_settings'=>'access_save','projectpress_save_notifications_settings'=>'notifications_save','projectpress_save_activity_settings'=>'activity_save','projectpress_save_tools_settings'=>'tools_save');
  if(isset($map[$action])){$this->{$map[$action]}();}
 }
 public function general_save():void{$this->save_group(Settings::GENERAL,'projectpress_general','projectpress_save_general_settings',array($this,'sanitize_general'),'projectpress_settings_general_edit');}
 public function projects_save():void{$this->save_group(Settings::PROJECTS,'projectpress_projects','projectpress_save_projects_settings',array($this,'sanitize_projects'),'projectpress_settings_projects_edit');}
 public function layout_save():void{$this->save_group(Settings::LAYOUT,'projectpress_layout','projectpress_save_layout_settings',array($this,'sanitize_layout'),'projectpress_settings_layout_edit');}
 public function access_save():void{$this->save_group(Settings::ACCESS,'projectpress_access','projectpress_save_access_settings',array($this,'sanitize_access'),'projectpress_settings_access_edit');}
 public function notifications_save():void{$this->save_group(Settings::NOTIFICATIONS,'projectpress_notifications','projectpress_save_notifications_settings',array($this,'sanitize_notifications'),'projectpress_settings_notifications_edit');}
 public function activity_save():void{$this->save_group(Settings::ACTIVITY,'projectpress_activity','projectpress_save_activity_settings',array($this,'sanitize_activity'),'projectpress_settings_activity_edit');}
 public function tools_save():void{$this->save_group(Settings::TOOLS,'projectpress_tools','projectpress_save_tools_settings',array($this,'sanitize_tools'),'projectpress_settings_tools_edit');}
 private function save_group(string $group,string $field,string $nonce,callable $sanitize,string $capability):void{
  if(!current_user_can('manage_options')&&!current_user_can($capability)){wp_die(esc_html__('You are not allowed to change these ProjectPress settings.','projectpress'));}
  check_admin_referer($nonce);
  $input=isset($_POST[$field])&&is_array($_POST[$field])?wp_unslash($_POST[$field]):array();
  $result=Settings::set_group($group,call_user_func($sanitize,$input));
  $this->redirect_after_save($group,$result,$result?__('ProjectPress settings saved successfully.','projectpress'):__('Failed to save ProjectPress settings.','projectpress'));
 }
 public function sanitize_general( $input ): array {
  $input = is_array( $input ) ? $input : array();
  $working_days = isset( $input['project_working_days'] ) && is_array( $input['project_working_days'] )
   ? array_values( array_unique( array_map( 'intval', $input['project_working_days'] ) ) )
   : array( 1, 2, 3, 4, 5 );
  $working_days = array_values( array_intersect( $working_days, range( 0, 6 ) ) );

  return array(
   'product_name' => sanitize_text_field( $input['product_name'] ?? 'ProjectPress' ),
   'product_description' => sanitize_textarea_field( $input['product_description'] ?? '' ),
   'items_per_page' => max( 1, min( 100, absint( $input['items_per_page'] ?? 20 ) ) ),
   'root_name' => sanitize_text_field( $input['root_name'] ?? 'ProjectPress' ),
   'root_description' => sanitize_textarea_field( $input['root_description'] ?? '' ),
   'enable_frontend' => ! empty( $input['enable_frontend'] ),
   'frontend_page_id' => absint( $input['frontend_page_id'] ?? 0 ),
   'archive_title' => sanitize_text_field( $input['archive_title'] ?? __( 'Projects', 'projectpress' ) ),
   'archive_description' => sanitize_textarea_field( $input['archive_description'] ?? '' ),
   'root_slug' => sanitize_title( $input['root_slug'] ?? 'projects' ),
   'category_slug' => sanitize_title( $input['category_slug'] ?? 'project-category' ),
   'tag_slug' => sanitize_title( $input['tag_slug'] ?? 'project-tag' ),
   'type_slug' => sanitize_title( $input['type_slug'] ?? 'project-type' ),
   'permalink' => \ProjectPress\Includes\Functions\Helpers\PermalinkHelper::sanitize_pattern( sanitize_text_field( $input['permalink'] ?? '%project_root%/%project_slug%' ) ),
   'project_default_status' => sanitize_key( $input['project_default_status'] ?? 'planning' ),
   'project_default_priority' => sanitize_key( $input['project_default_priority'] ?? 'normal' ),
   'project_default_visibility' => sanitize_key( $input['project_default_visibility'] ?? 'private' ),
   'project_default_type_id' => absint( $input['project_default_type_id'] ?? 0 ),
   'project_default_owner_policy' => sanitize_key( $input['project_default_owner_policy'] ?? 'creator' ),
   'project_default_owner_id' => absint( $input['project_default_owner_id'] ?? 0 ),
   'project_default_team_id' => absint( $input['project_default_team_id'] ?? 0 ),
   'project_key_generation_mode' => sanitize_key( $input['project_key_generation_mode'] ?? 'automatic_with_manual_override' ),
   'project_key_prefix' => strtoupper( sanitize_key( $input['project_key_prefix'] ?? '' ) ),
   'project_slug_generation' => sanitize_key( $input['project_slug_generation'] ?? 'from_name_with_manual_override' ),
   'frontend_landing_destination' => sanitize_key( $input['frontend_landing_destination'] ?? 'projects' ),
   'backend_landing_destination' => sanitize_key( $input['backend_landing_destination'] ?? 'projects' ),
   'project_default_workspace_tab' => sanitize_key( $input['project_default_workspace_tab'] ?? 'overview' ),
   'frontend_projects_per_page' => max( 1, min( 100, absint( $input['frontend_projects_per_page'] ?? 20 ) ) ),
   'backend_projects_per_page' => max( 1, min( 100, absint( $input['backend_projects_per_page'] ?? 20 ) ) ),
   'project_list_order_by' => sanitize_key( $input['project_list_order_by'] ?? 'updated_at' ),
   'project_list_order' => sanitize_key( strtoupper( (string) ( $input['project_list_order'] ?? 'DESC' ) ) ),
   'project_list_include_archived' => ! empty( $input['project_list_include_archived'] ),
   'project_date_format' => sanitize_text_field( $input['project_date_format'] ?? '' ),
   'project_time_format' => sanitize_text_field( $input['project_time_format'] ?? '' ),
   'project_week_start' => sanitize_key( $input['project_week_start'] ?? 'inherit' ),
   'project_working_days' => $working_days,
   'project_working_hours_per_day' => max( 1, min( 24, absint( $input['project_working_hours_per_day'] ?? 8 ) ) ),
   'project_allow_calendar_overrides' => ! empty( $input['project_allow_calendar_overrides'] ),
   'frontend_allow_indexing' => ! empty( $input['frontend_allow_indexing'] ),
   'frontend_include_in_sitemap' => ! empty( $input['frontend_include_in_sitemap'] ),
   'frontend_enable_structured_metadata' => ! empty( $input['frontend_enable_structured_metadata'] ),
  );
 }
 public function sanitize_projects($input):array{$input=is_array($input)?$input:array();$output=array();foreach(array('default_status','default_priority','default_visibility','default_task_status','default_task_priority','default_milestone_status','default_requirement_status','default_feature_status','default_story_status') as $key){$output[$key]=sanitize_key((string)($input[$key]??''));}return $output;}
 public function sanitize_layout($input):array{$input=is_array($input)?$input:array();$current=Settings::get_group(Settings::LAYOUT,array());return array_merge($current,array('workspace_compact_header'=>!empty($input['workspace_compact_header']),'workspace_show_activity'=>!empty($input['workspace_show_activity']),'dashboard_show_summary'=>!empty($input['dashboard_show_summary'])));}
 public function sanitize_access($input):array{$input=is_array($input)?$input:array();$allowed=array('manage_options','edit_posts','publish_posts');$output=array();foreach(array('create_projects','manage_project_content','view_reports','manage_plugins') as $key){$values=isset($input[$key])?(array)$input[$key]:array('manage_options');$values=array_values(array_unique(array_intersect($allowed,array_map('sanitize_key',$values))));$output[$key]=empty($values)?array('manage_options'):$values;}return $output;}
 public function sanitize_notifications($input):array{$input=is_array($input)?$input:array();$output=array();foreach(array('enabled','assignment_notifications','due_date_notifications','milestone_notifications') as $key){$output[$key]=!empty($input[$key]);}return $output;}
 public function sanitize_activity($input):array{return array('enabled'=>!empty(is_array($input)?$input['enabled']??false:false));}
 public function sanitize_tools($input):array{$input=is_array($input)?$input:array();return array('debug_logging'=>!empty($input['debug_logging']),'console_logging'=>!empty($input['console_logging']));}
 private function redirect_after_save(string $tab,bool $success,string $message):void{wp_safe_redirect(add_query_arg(array('page'=>'projectpress','group'=>'settings','tab'=>$tab,$success?'settings_saved':'settings_failed'=>'1','settings_message'=>rawurlencode($message)),admin_url('admin.php')));exit;}
}
