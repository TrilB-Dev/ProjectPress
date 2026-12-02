<?php

declare( strict_types=1 );
namespace ProjectPress\Tests\Unit;
use PHPUnit\Framework\TestCase;use ProjectPress\Includes\Project\Core\Project;use ProjectPress\Includes\Project\Core\ProjectPermissions;
final class ProjectPermissionsTest extends TestCase{
 protected function setUp():void{parent::setUp();$GLOBALS['projectpress_test_user_id']=7;$GLOBALS['projectpress_test_caps']=array();}
 public function testPublicProjectCanBeViewedWithoutCapability():void{$project=new Project(array('id'=>1,'visibility'=>'public','owner_id'=>2));$this->assertTrue((new ProjectPermissions())->can_view($project,7));}
 public function testOwnerCanEditOwnProject():void{$project=new Project(array('id'=>1,'visibility'=>'private','owner_id'=>7));$this->assertTrue((new ProjectPermissions())->can_edit($project,7));}
 public function testUnprivilegedUserCannotEditAnotherUsersProject():void{$project=new Project(array('id'=>1,'visibility'=>'private','owner_id'=>8));$this->assertFalse((new ProjectPermissions())->can_edit($project,7));}
 public function testGlobalDeletionGrantDoesNotAllowDeletingUnrelatedProjects():void{$GLOBALS['projectpress_test_caps']=array('projectpress_projects_delete');$project=new Project(array('id'=>1,'visibility'=>'private','owner_id'=>8));$this->assertFalse((new ProjectPermissions())->can_delete($project));}
 public function testExplicitManageOthersGrantAllowsGlobalProjectManagement():void{$GLOBALS['projectpress_test_caps']=array('projectpress_projects_edit_others');$project=new Project(array('id'=>1,'visibility'=>'private','owner_id'=>8));$permissions=new ProjectPermissions();$this->assertTrue($permissions->can_view($project,7));$this->assertTrue($permissions->can_edit($project,7));}
 public function testGlobalGrantsRequireActiveProjectMembershipAndRespectViewerRoles():void {
  $database=$GLOBALS['wpdb']??null;
  $GLOBALS['wpdb']=new class {
   public string $prefix='wp_';
   public array $assignments=array();
   public array $members=array();
   public function prepare(string $query,...$values):string{return$query;}
   public function get_results(string $query,$output):array{return str_contains($query,'project_teams')?$this->assignments:$this->members;}
  };
  try {
   $GLOBALS['projectpress_test_caps']=array('projectpress_projects_view','projectpress_projects_edit');
   $project=new Project(array('id'=>1,'visibility'=>'private','owner_id'=>8));
   $permissions=new ProjectPermissions();
   $this->assertFalse($permissions->can_view($project,7));
   $this->assertFalse($permissions->can_edit($project,7));
   $GLOBALS['wpdb']->assignments=array(array('team_id'=>5,'team_role'=>'viewer'));
   $GLOBALS['wpdb']->members=array(array('user_id'=>7,'member_status'=>'active','member_role'=>'member'));
   $this->assertTrue($permissions->can_view($project,7));
   $this->assertFalse($permissions->can_edit($project,7));
   $GLOBALS['wpdb']->assignments[0]['team_role']='contributor';
   $this->assertTrue($permissions->can_edit($project,7));
   $GLOBALS['wpdb']->members[0]['member_status']='inactive';
   $this->assertFalse($permissions->can_view($project,7));
   $this->assertFalse($permissions->can_edit($project,7));
  } finally {
   $GLOBALS['wpdb']=$database;
  }
 }
}
