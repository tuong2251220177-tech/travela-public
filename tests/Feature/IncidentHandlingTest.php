<?php
namespace Tests\Feature;
use Illuminate\Support\Facades\DB;
class IncidentHandlingTest extends GuideIncidentTest {
    protected function setUp(): void {
        parent::setUp();
        \Illuminate\Support\Facades\Schema::create('tbl_contact', function (\Illuminate\Database\Schema\Blueprint $t) { $t->increments('contactId'); $t->string('isReply'); });
        (require database_path('migrations/2026_10_30_000003_add_incident_handling.php'))->up();
        DB::table('tbl_admin')->insert(['adminId'=>9,'username'=>'admin-handler','role'=>'admin','guideEnabled'=>true]);
    }
    private function incident(): int {
        $this->postJson('/guide/tour-detail/10/incidents',['groupNumber'=>1,'content'=>'Bus delayed','occurred_at'=>'2026-10-15T07:30','submission_key'=>(string)\Illuminate\Support\Str::uuid()])->assertRedirect();
        return DB::table('tbl_guide_incidents')->max('id');
    }
    public function test_admin_process_and_guide_feedback_with_immutable_history(): void {
        $id=$this->incident(); $this->withSession(['admin'=>'admin-handler']);
        $url='/admin/guide-incidents/'.$id.'/handle';
        $this->postJson($url,['status'=>'resolved','version'=>0,'response'=>'Done'])->assertUnprocessable();
        $this->postJson($url,['status'=>'in_progress','version'=>0,'response'=>'Contacting replacement bus','handled_by'=>'forged'])->assertRedirect();
        $this->postJson($url,['status'=>'resolved','version'=>0,'response'=>'Stale page'])->assertUnprocessable();
        $this->postJson($url,['status'=>'resolved','version'=>1,'response'=>''])->assertUnprocessable();
        $this->postJson($url,['status'=>'resolved','version'=>1,'response'=>'Replacement bus arrived'])->assertRedirect();
        $this->assertDatabaseHas('tbl_guide_incidents',['id'=>$id,'status'=>'resolved','handled_by'=>'admin-handler','content'=>'Bus delayed']);
        $this->assertDatabaseCount('tbl_incident_history',2);
        $this->postJson($url,['status'=>'in_progress','version'=>2,'response'=>'Reopen'])->assertUnprocessable();
        $this->get('/guide/tour-detail/10?groupNumber=1')->assertOk()->assertSee('Replacement bus arrived')->assertSee('Đã xử lý');
        $this->get('/admin/guide-incidents?status=resolved')->assertOk()->assertSee('Contacting replacement bus')->assertSee('Replacement bus arrived');
        $this->get('/admin/guide-incidents?status=pending')->assertOk()->assertDontSee('Replacement bus arrived');
    }
    public function test_guide_cannot_handle_report(): void {
        $id=$this->incident();
        $this->postJson('/admin/guide-incidents/'.$id.'/handle',['status'=>'in_progress','version'=>0,'response'=>'Unauthorized'])->assertRedirect('/admin/login');
        $this->assertDatabaseCount('tbl_incident_history',0);
    }
}
