<?php
/** ProjectPress REST API. @package ProjectPress */
namespace ProjectPress\API;
use ProjectPress\Includes\Settings\Settings;
use ProjectPress\Includes\Functions\Admin\FunctionsProjects;
use ProjectPress\Includes\Project\Collaboration\ContentRepository;
use ProjectPress\Includes\Project\Collaboration\AttachmentRepository;
use ProjectPress\Includes\Project\Core\ProjectSettingsRepository;
use ProjectPress\Includes\Project\Core\ProjectClassificationRepository;
use ProjectPress\Includes\Project\Tracking\ActivityRepository;
use ProjectPress\Includes\Project\Work\MilestoneRepository;
use ProjectPress\Includes\Project\Work\MilestoneService;
use ProjectPress\Includes\Licence\LicenceManager;
use ProjectPress\Includes\Project\Core\Project;
use ProjectPress\Includes\Project\Core\ProjectQuery;
use ProjectPress\Includes\Project\Core\ProjectPermissions;
use ProjectPress\Includes\Project\ProjectManager;
use ProjectPress\Includes\Project\Requirements\RequirementRepository;
use ProjectPress\Includes\Project\Requirements\RequirementService;
use ProjectPress\Includes\Project\Work\FeatureRepository;
use ProjectPress\Includes\Project\Work\FeatureService;
use ProjectPress\Includes\Project\Work\TaskRepository;
use ProjectPress\Includes\Project\Work\TaskService;
use ProjectPress\Includes\Project\Work\UserStoryRepository;
use ProjectPress\Includes\Project\Work\UserStoryService;
use WP_Error; use WP_REST_Request; use WP_REST_Response; use WP_REST_Server;
if(!defined('ABSPATH')){exit;}
final class Routes{
 public const NAMESPACE='projectpress/v1';
 private static ?ProjectManager $projects=null; private static ?ProjectPermissions $permissions=null;
 public static function register_routes():void{
  add_filter('rest_request_before_callbacks',array(self::class,'apply_resource_policy'),10,3);
  register_rest_route(self::NAMESPACE,'/licence/validate',array('methods'=>WP_REST_Server::CREATABLE,'callback'=>array(self::class,'validate_licence'),'permission_callback'=>'__return_true'));
  register_rest_route(self::NAMESPACE,'/projects',array(array('methods'=>WP_REST_Server::READABLE,'callback'=>array(self::class,'projects_index'),'permission_callback'=>array(self::class,'can_list_projects'),'args'=>self::collection_args()),array('methods'=>WP_REST_Server::CREATABLE,'callback'=>array(self::class,'project_create'),'permission_callback'=>array(self::class,'can_create_project'),'args'=>self::project_write_args(false))));
  register_rest_route(self::NAMESPACE,'/projects/(?P<project>[A-Za-z0-9_-]+)',array(array('methods'=>WP_REST_Server::READABLE,'callback'=>array(self::class,'project_read'),'permission_callback'=>array(self::class,'can_read_project')),array('methods'=>WP_REST_Server::EDITABLE,'callback'=>array(self::class,'project_update'),'permission_callback'=>array(self::class,'can_edit_project'),'args'=>self::project_write_args(true)),array('methods'=>WP_REST_Server::DELETABLE,'callback'=>array(self::class,'project_delete'),'permission_callback'=>array(self::class,'can_delete_project'))));
  register_rest_route(self::NAMESPACE,'/projects/(?P<project>[A-Za-z0-9_-]+)/archive',array('methods'=>WP_REST_Server::CREATABLE,'callback'=>array(self::class,'project_archive'),'permission_callback'=>array(self::class,'can_edit_project'))); register_rest_route(self::NAMESPACE,'/projects/(?P<project>[A-Za-z0-9_-]+)/restore',array('methods'=>WP_REST_Server::CREATABLE,'callback'=>array(self::class,'project_restore'),'permission_callback'=>array(self::class,'can_edit_project')));
  self::register_work_routes('tasks',array(self::class,'tasks_index'),array(self::class,'task_create'),array(self::class,'task_update'),array(self::class,'task_delete'),self::task_args());
  self::register_work_routes('requirements',array(self::class,'requirements_index'),array(self::class,'requirement_create'),array(self::class,'requirement_update'),array(self::class,'requirement_delete'),self::requirement_args());
  self::register_work_routes('features',array(self::class,'features_index'),array(self::class,'feature_create'),array(self::class,'feature_update'),array(self::class,'feature_delete'),self::feature_args());
  self::register_work_routes('user-stories',array(self::class,'stories_index'),array(self::class,'story_create'),array(self::class,'story_update'),array(self::class,'story_delete'),self::story_args());
  register_rest_route(self::NAMESPACE,'/projects/(?P<project>[A-Za-z0-9_-]+)/(?P<entity>milestones|discussions|notes|files|activity|settings)',array(array('methods'=>WP_REST_Server::READABLE,'callback'=>array(self::class,'related_index'),'permission_callback'=>array(self::class,'can_read_project')),array('methods'=>WP_REST_Server::CREATABLE,'callback'=>array(self::class,'related_create'),'permission_callback'=>array(self::class,'can_edit_project'))));
  register_rest_route(self::NAMESPACE,'/projects/(?P<project>[A-Za-z0-9_-]+)/(?P<entity>milestones|discussions|notes|files|settings)/(?P<id>\d+)',array('methods'=>WP_REST_Server::DELETABLE,'callback'=>array(self::class,'related_delete'),'permission_callback'=>array(self::class,'can_edit_project')));
 }
 /**
  * Apply global policy to all core project-resource routes without changing plugin routes.
  *
  * @param mixed $response Existing short-circuit response.
  * @param array $handler Matched route handler.
  * @param WP_REST_Request $request Request.
  * @return mixed
  */
 public static function apply_resource_policy($response,array $handler,WP_REST_Request $request){
  if(null!==$response||!preg_match('#^/projectpress/v1/projects(?:/|$)#',$request->get_route())){return$response;}
  $policy=Settings::get_group(Settings::API,array());
  if(empty($policy['resources_enabled'])){return new WP_Error('projectpress_api_disabled',__('The core project resource API is disabled globally.','projectpress'),array('status'=>403));}
  if(!in_array($request->get_method(),array('GET','HEAD','OPTIONS'),true)&&empty($policy['writes_enabled'])){return new WP_Error('projectpress_api_writes_disabled',__('Core project API writes are disabled globally.','projectpress'),array('status'=>403));}
  return$response;
 }
 private static function register_work_routes(string $entity,callable $index,callable $create,callable $update,callable $delete,array $args):void{register_rest_route(self::NAMESPACE,"/projects/(?P<project>[A-Za-z0-9_-]+)/{$entity}",array(array('methods'=>WP_REST_Server::READABLE,'callback'=>$index,'permission_callback'=>array(self::class,'can_read_project')),array('methods'=>WP_REST_Server::CREATABLE,'callback'=>$create,'permission_callback'=>array(self::class,'can_edit_project'),'args'=>$args)));register_rest_route(self::NAMESPACE,"/projects/(?P<project>[A-Za-z0-9_-]+)/{$entity}/(?P<id>\d+)",array(array('methods'=>WP_REST_Server::EDITABLE,'callback'=>$update,'permission_callback'=>array(self::class,'can_edit_project'),'args'=>$args),array('methods'=>WP_REST_Server::DELETABLE,'callback'=>$delete,'permission_callback'=>array(self::class,'can_edit_project'))));}
 public static function projects_index(WP_REST_Request $r):WP_REST_Response{$args=(new ProjectQuery(array_intersect_key($r->get_params(),array_flip(array_keys(self::collection_args())))))->to_array();return self::success(array_map(array(self::class,'project_data'),self::projects()->query($args)),200,array('total'=>self::projects()->count($args),'page'=>$args['page'],'per_page'=>$args['per_page']));}
 public static function project_read(WP_REST_Request $r){$p=self::resolve_project($r);return is_wp_error($p)?$p:self::success(self::project_data($p));} public static function project_create(WP_REST_Request $r){return self::domain_response(self::projects()->create(self::project_input($r)),201);} public static function project_update(WP_REST_Request $r){$p=self::resolve_project($r);return is_wp_error($p)?$p:self::domain_response(self::projects()->service()->update($p,self::project_input($r)));} public static function project_archive(WP_REST_Request $r){$p=self::resolve_project($r);return is_wp_error($p)?$p:self::domain_response(self::projects()->service()->archive($p));} public static function project_restore(WP_REST_Request $r){$p=self::resolve_project($r);return is_wp_error($p)?$p:self::domain_response(self::projects()->service()->restore($p));} public static function project_delete(WP_REST_Request $r){$p=self::resolve_project($r);if(is_wp_error($p))return$p;$x=self::projects()->service()->delete($p);return is_wp_error($x)?$x:self::success(array('deleted'=>true,'id'=>$p->get_id()));}
 public static function tasks_index(WP_REST_Request $r){return self::record_index($r,new TaskRepository());} public static function task_create(WP_REST_Request $r){$repo=new TaskRepository();return self::record_create($r,new TaskService($repo,self::projects()->repository(),self::permissions()),self::task_input($r));} public static function task_update(WP_REST_Request $r){$repo=new TaskRepository();return self::record_update($r,$repo,new TaskService($repo,self::projects()->repository(),self::permissions()),self::task_input($r),__('Task not found.','projectpress'));} public static function task_delete(WP_REST_Request $r){$repo=new TaskRepository();return self::record_delete($r,$repo,new TaskService($repo,self::projects()->repository(),self::permissions()),__('Task not found.','projectpress'));}
 public static function requirements_index(WP_REST_Request $r){return self::record_index($r,new RequirementRepository());} public static function requirement_create(WP_REST_Request $r){$repo=new RequirementRepository();return self::record_create($r,new RequirementService($repo,self::projects()->repository(),self::permissions()),self::work_input($r),201);} public static function requirement_update(WP_REST_Request $r){$repo=new RequirementRepository();return self::record_update($r,$repo,new RequirementService($repo,self::projects()->repository(),self::permissions()),self::work_input($r),__('Requirement not found.','projectpress'));} public static function requirement_delete(WP_REST_Request $r){$repo=new RequirementRepository();return self::record_delete($r,$repo,new RequirementService($repo,self::projects()->repository(),self::permissions()),__('Requirement not found.','projectpress'));}
 public static function features_index(WP_REST_Request $r){return self::record_index($r,new FeatureRepository());} public static function feature_create(WP_REST_Request $r){$repo=new FeatureRepository();return self::record_create($r,new FeatureService($repo,self::projects()->repository(),self::permissions()),self::work_input($r),201);} public static function feature_update(WP_REST_Request $r){$repo=new FeatureRepository();return self::record_update($r,$repo,new FeatureService($repo,self::projects()->repository(),self::permissions()),self::work_input($r),__('Feature not found.','projectpress'));} public static function feature_delete(WP_REST_Request $r){$repo=new FeatureRepository();return self::record_delete($r,$repo,new FeatureService($repo,self::projects()->repository(),self::permissions()),__('Feature not found.','projectpress'));}
 public static function stories_index(WP_REST_Request $r){return self::record_index($r,new UserStoryRepository());} public static function story_create(WP_REST_Request $r){$repo=new UserStoryRepository();return self::record_create($r,new UserStoryService($repo,self::projects()->repository(),self::permissions()),self::work_input($r),201);} public static function story_update(WP_REST_Request $r){$repo=new UserStoryRepository();return self::record_update($r,$repo,new UserStoryService($repo,self::projects()->repository(),self::permissions()),self::work_input($r),__('User story not found.','projectpress'));} public static function story_delete(WP_REST_Request $r){$repo=new UserStoryRepository();return self::record_delete($r,$repo,new UserStoryService($repo,self::projects()->repository(),self::permissions()),__('User story not found.','projectpress'));}
 private static function record_index(WP_REST_Request $r,$repo){$p=self::resolve_project($r);return is_wp_error($p)?$p:self::success(array_map(static fn($x)=>$x->to_array(),$repo->for_project($p->get_id())));} private static function record_create(WP_REST_Request $r,$service,array $input,int $status=201){$p=self::resolve_project($r);return is_wp_error($p)?$p:self::domain_response($service->create($p->get_id(),$input),$status);} private static function record_update(WP_REST_Request $r,$repo,$service,array $input,string $message){$p=self::resolve_project($r);if(is_wp_error($p))return$p;$item=$repo->find(absint($r['id']));if(!$item||$item->get_project_id()!==$p->get_id())return self::not_found($message);return self::domain_response($service->update($item,$input));} private static function record_delete(WP_REST_Request $r,$repo,$service,string $message){$p=self::resolve_project($r);if(is_wp_error($p))return$p;$item=$repo->find(absint($r['id']));if(!$item||$item->get_project_id()!==$p->get_id())return self::not_found($message);$x=$service->delete($item);return is_wp_error($x)?$x:self::success(array('deleted'=>(bool)$x,'id'=>$item->get_id()));}
 public static function related_index(WP_REST_Request $request) {
  $project = self::resolve_project($request);
  if (is_wp_error($project)) { return $project; }
  $id = $project->get_id();
  switch ($request['entity']) {
   case 'discussions':
   case 'notes':
    $type = 'discussions' === $request['entity'] ? 'pp_discussion' : 'pp_note';
    return self::success(array_map(static fn($post): array => $post->to_array(), (new ContentRepository())->for_project($type, $id)));
   case 'milestones':
    return self::success(array_map(static fn($record): array => $record->to_array(), (new MilestoneRepository())->for_project($id)));
   case 'files':
    return self::success(array_map(static fn($record): array => $record->to_array(), (new AttachmentRepository())->for_project($id)));
   case 'settings':
    return self::success((new ProjectSettingsRepository())->for_project($id));
   case 'activity':
    return self::success((new ActivityRepository())->for_project($id));
  }
  return self::not_found(__('Related entity not found.', 'projectpress'));
 }

 public static function related_create(WP_REST_Request $request) {
  $project = self::resolve_project($request);
  if (is_wp_error($project)) { return $project; }
  $id = $project->get_id();
  $entity = $request['entity'];
  if ('activity' === $entity) {
   return new WP_Error('projectpress_rest_activity_read_only', __('Activity is read only.', 'projectpress'), array('status' => 405));
  }
  if ('milestones' === $entity) {
   $repository = new MilestoneRepository();
   $service = new MilestoneService($repository, self::projects()->repository(), self::permissions());
   return self::domain_response($service->create($id, array_intersect_key($request->get_params(), array_flip(array('title', 'description', 'status', 'target_date')))), 201);
  }
  if (in_array($entity, array('discussions', 'notes'), true)) {
   $title = $request->get_param('title');
   $content = $request->get_param('content') ?? '';
   if (!is_string($title) || '' === sanitize_text_field($title) || !is_string($content)) {
    return new WP_Error('projectpress_rest_content_invalid', __('A title and valid content are required.', 'projectpress'), array('status' => 400));
   }
   $type = 'discussions' === $entity ? 'pp_discussion' : 'pp_note';
   $post = (new ContentRepository())->create($type, $id, array_intersect_key($request->get_params(), array_flip(array('title', 'content', 'post_status'))));
   if (is_wp_error($post)) { return $post; }
   return $post ? self::success($post->to_array(), 201)
    : new WP_Error('projectpress_rest_create_failed', __('The created content could not be loaded.', 'projectpress'), array('status' => 500));
  }
  if ('files' === $entity) {
   $repository = new AttachmentRepository();
   $attachment = $repository->find(absint($request->get_param('attachment_id')));
   if (!$attachment || ($attachment->get_project_id() && $attachment->get_project_id() !== $id)) {
    return new WP_Error('projectpress_rest_file_invalid', __('Select a valid attachment not assigned to another project.', 'projectpress'), array('status' => 400));
   }
   if (!current_user_can('edit_post', $attachment->get_id())) { return self::forbidden(); }
   $record = $repository->attach($id, $attachment->get_id(), sanitize_text_field((string) $request->get_param('label')));
   return $record ? self::domain_response($record, 201) : new WP_Error('projectpress_rest_create_failed', __('The attachment could not be linked.', 'projectpress'), array('status' => 500));
  }
  if ('settings' === $entity) {
   $key = sanitize_key((string) $request->get_param('key'));
   $value = $request->get_param('value') ?? '';
   if ('' === $key || !is_string($value)) {
    return new WP_Error('projectpress_rest_setting_invalid', __('A setting key and text value are required.', 'projectpress'), array('status' => 400));
   }
   $value = sanitize_textarea_field($value);
   return (new ProjectSettingsRepository())->save($id, $key, $value)
    ? self::success(array('project_id' => $id, 'setting_key' => $key, 'setting_value' => $value), 201)
    : new WP_Error('projectpress_rest_create_failed', __('The project setting could not be saved.', 'projectpress'), array('status' => 500));
  }
  return self::not_found(__('Related entity not found.', 'projectpress'));
 }

 public static function related_delete(WP_REST_Request $request) {
  $project = self::resolve_project($request);
  if (is_wp_error($project)) { return $project; }
  $id = absint($request['id']);
  $project_id = $project->get_id();
  $entity = $request['entity'];
  if (in_array($entity, array('discussions', 'notes'), true)) {
   $repository = new ContentRepository();
   $type = 'discussions' === $entity ? 'pp_discussion' : 'pp_note';
   $post = $repository->find($type, $id);
   if (!$post || $project_id !== absint(get_post_meta($id, '_pp_project_id', true))) {
    return self::not_found(__('Related record not found.', 'projectpress'));
   }
   $deleted = $repository->delete($type, $project_id, $id);
  } elseif ('milestones' === $entity) {
   $repository = new MilestoneRepository();
   $record = $repository->find($id);
   if (!$record || $project_id !== $record->get_project_id()) { return self::not_found(__('Milestone not found.', 'projectpress')); }
   $deleted = (new MilestoneService($repository, self::projects()->repository(), self::permissions()))->delete($record);
  } elseif ('files' === $entity) {
   $repository = new AttachmentRepository();
   $record = $repository->find($id);
   if (!$record || $project_id !== $record->get_project_id()) { return self::not_found(__('Attachment not found.', 'projectpress')); }
   $deleted = $repository->detach($project_id, $id);
  } elseif ('settings' === $entity) {
   $repository = new ProjectSettingsRepository();
   $records = array_filter($repository->for_project($project_id), static fn(array $record): bool => $id === (int) $record['id']);
   if (!$records) { return self::not_found(__('Project setting not found.', 'projectpress')); }
   $deleted = $repository->delete($project_id, $id);
  } else {
   return self::not_found(__('Related entity not found.', 'projectpress'));
  }
  if (is_wp_error($deleted)) { return $deleted; }
  return $deleted ? self::success(array('deleted' => true, 'id' => $id))
   : new WP_Error('projectpress_rest_delete_failed', __('The related record could not be deleted.', 'projectpress'), array('status' => 500));
 }
 public static function can_list_projects(){return current_user_can('manage_options')||current_user_can('projectpress_projects_view')?true:self::forbidden();} public static function can_create_project(){return self::permissions()->can_create()?true:self::forbidden();} public static function can_read_project(WP_REST_Request $r){$p=self::resolve_project($r);return is_wp_error($p)?$p:(self::permissions()->can_view($p)?true:self::forbidden());} public static function can_edit_project(WP_REST_Request $r){$p=self::resolve_project($r);return is_wp_error($p)?$p:(self::permissions()->can_edit($p)?true:self::forbidden());} public static function can_delete_project(WP_REST_Request $r){$p=self::resolve_project($r);return is_wp_error($p)?$p:(self::permissions()->can_delete($p)?true:self::forbidden());}
 private static function collection_args():array{return array('status'=>array('sanitize_callback'=>'sanitize_key'),'priority'=>array('sanitize_callback'=>'sanitize_key'),'visibility'=>array('sanitize_callback'=>'sanitize_key'),'owner_id'=>array('sanitize_callback'=>'absint'),'parent_id'=>array('sanitize_callback'=>'absint'),'project_type'=>array('sanitize_callback'=>'absint'),'project_category'=>array('sanitize_callback'=>'absint'),'project_tag'=>array('sanitize_callback'=>'absint'),'project_label'=>array('sanitize_callback'=>'absint'),'search'=>array('sanitize_callback'=>'sanitize_text_field'),'order_by'=>array('sanitize_callback'=>'sanitize_key'),'order'=>array('sanitize_callback'=>'sanitize_text_field'),'page'=>array('sanitize_callback'=>'absint'),'per_page'=>array('sanitize_callback'=>'absint'));}   private static function project_write_args(bool $partial):array{return array('name'=>array('required'=>!$partial,'type'=>'string','sanitize_callback'=>'sanitize_text_field'),'description'=>array('type'=>'string','sanitize_callback'=>'sanitize_textarea_field'),'slug'=>array('type'=>'string','sanitize_callback'=>'sanitize_title'),'key'=>array('type'=>'string','sanitize_callback'=>'sanitize_key'),'owner_id'=>array('type'=>'integer','sanitize_callback'=>'absint'),'parent_id'=>array('type'=>'integer','sanitize_callback'=>'absint'),'status'=>array('type'=>'string','enum'=>ProjectClassificationRepository::value_slugs('pp_status'),'sanitize_callback'=>'sanitize_key'),'priority'=>array('type'=>'string','enum'=>ProjectClassificationRepository::value_slugs('pp_priority'),'sanitize_callback'=>'sanitize_key'),'visibility'=>array('type'=>'string','enum'=>array_keys(FunctionsProjects::project_visibility_labels()),'sanitize_callback'=>'sanitize_key'),'start_date'=>array('type'=>'string'),'target_end_date'=>array('type'=>'string'),'actual_end_date'=>array('type'=>'string'));}   private static function task_args():array{return array('title'=>array('type'=>'string','sanitize_callback'=>'sanitize_text_field'),'description'=>array('type'=>'string','sanitize_callback'=>'sanitize_textarea_field'),'status'=>array('type'=>'string','enum'=>TaskService::statuses(),'sanitize_callback'=>'sanitize_key'),'priority'=>array('type'=>'string','enum'=>TaskService::priorities(),'sanitize_callback'=>'sanitize_key'),'assignee_id'=>array('type'=>'integer','sanitize_callback'=>'absint'),'due_date'=>array('type'=>'string'));} private static function requirement_args():array{return array('title'=>array('type'=>'string','sanitize_callback'=>'sanitize_text_field'),'description'=>array('type'=>'string','sanitize_callback'=>'sanitize_textarea_field'),'status'=>array('type'=>'string','enum'=>RequirementService::statuses(),'sanitize_callback'=>'sanitize_key'),'priority'=>array('type'=>'string','enum'=>RequirementService::priorities(),'sanitize_callback'=>'sanitize_key'),'sort_order'=>array('type'=>'integer','sanitize_callback'=>'absint'));} private static function feature_args():array{return array('title'=>array('type'=>'string','sanitize_callback'=>'sanitize_text_field'),'description'=>array('type'=>'string','sanitize_callback'=>'sanitize_textarea_field'),'status'=>array('type'=>'string','enum'=>FeatureService::statuses(),'sanitize_callback'=>'sanitize_key'),'sort_order'=>array('type'=>'integer','sanitize_callback'=>'absint'));} private static function story_args():array{return array('title'=>array('type'=>'string','sanitize_callback'=>'sanitize_text_field'),'description'=>array('type'=>'string','sanitize_callback'=>'sanitize_textarea_field'),'status'=>array('type'=>'string','enum'=>UserStoryService::statuses(),'sanitize_callback'=>'sanitize_key'),'points'=>array('type'=>'integer','sanitize_callback'=>'absint'),'sort_order'=>array('type'=>'integer','sanitize_callback'=>'absint'));}
 private static function project_input(WP_REST_Request $r):array{return array_intersect_key($r->get_params(),array_flip(array_keys(self::project_write_args(true))));} private static function task_input(WP_REST_Request $r):array{return array_intersect_key($r->get_params(),array_flip(array_keys(self::task_args())));} private static function work_input(WP_REST_Request $r):array{return array_intersect_key($r->get_params(),array_flip(array('title','description','status','priority','points','sort_order')));}
 private static function resolve_project(WP_REST_Request $r){$id=sanitize_text_field((string)$r->get_param('project'));if(''===$id)return new WP_Error('projectpress_rest_project_required',__('A project identifier is required.','projectpress'),array('status'=>400));$x=self::projects()->resolve($id);if(is_wp_error($x)&&!isset($x->error_data[$x->get_error_code()]))$x->add_data(array('status'=>404),$x->get_error_code());return$x;} private static function project_data(Project $p):array{return$p->to_array();} private static function success($data,int $status=200,array $meta=array()):WP_REST_Response{$body=array('success'=>true,'data'=>$data);if($meta)$body['meta']=$meta;return new WP_REST_Response($body,$status);} private static function domain_response($x,int $status=200){return is_wp_error($x)?$x:self::success(is_object($x)&&method_exists($x,'to_array')?$x->to_array():$x,$status);} private static function forbidden():WP_Error{return new WP_Error('projectpress_rest_forbidden',__('You do not have permission to perform this action.','projectpress'),array('status'=>rest_authorization_required_code()));} private static function not_found(string $m):WP_Error{return new WP_Error('projectpress_rest_not_found',$m,array('status'=>404));} private static function projects():ProjectManager{return self::$projects??=ProjectManager::get_instance();} private static function permissions():ProjectPermissions{return self::$permissions??=new ProjectPermissions();}
 public static function validate_licence(WP_REST_Request $r):WP_REST_Response|WP_Error{$token=sanitize_text_field((string)$r->get_param('token'));$product=sanitize_key((string)$r->get_param('product_id'));$site=esc_url_raw((string)$r->get_param('site_url'));if(''===$token||''===$product)return new WP_Error('invalid_request','A licence token and product id are required.',array('status'=>400));$valid=LicenceManager::validate_license($token,$product,''!==$site?$site:null);return new WP_REST_Response(array('valid'=>$valid,'token'=>$token,'product_id'=>$product),$valid?200:400);}
}
