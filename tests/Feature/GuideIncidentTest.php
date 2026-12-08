<?php
namespace Tests\Feature;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
class GuideIncidentTest extends GuideJourneyTest {
    protected function setUp(): void {
        parent::setUp();
        (require database_path('migrations/2026_10_27_000002_create_guide_incidents.php'))->up();
    }
    private function report(array $changes=[]) {
        return $this->postJson('/guide/tour-detail/10/incidents', array_merge([
            'groupNumber'=>1,'content'=>'Vehicle delayed','note'=>'Contacted dispatcher',
            'occurred_at'=>'2026-10-15T07:30','submission_key'=>(string)Str::uuid(),
        ],$changes));
    }
    public function test_reports_keep_history_and_do_not_trust_submitted_guide(): void {
        $key=(string)Str::uuid();
        $this->report(['submission_key'=>$key,'guide_id'=>99])->assertRedirect();
        $this->report(['submission_key'=>$key])->assertRedirect();
        $this->assertDatabaseCount('tbl_guide_incidents',1);
        $this->report(['content'=>'Second incident'])->assertRedirect();
        $this->assertDatabaseCount('tbl_guide_incidents',2);
        $this->assertDatabaseHas('tbl_guide_incidents',['guide_id'=>1,'tour_id'=>10,'groupNumber'=>1,'guide_name'=>'guide-test','content'=>'Vehicle delayed']);
        $this->get('/guide/tour-detail/10?groupNumber=1')->assertOk()->assertSee('Vehicle delayed')->assertSee('Second incident');
        $controller=app(\App\Http\Controllers\admin\DieuKhienBaoCaoSuCo::class);
        $view=$controller->index(\Illuminate\Http\Request::create('/', 'GET',['tour_id'=>10,'groupNumber'=>1]));
        $this->assertSame(2,$view->getData()['reports']->total());
        $view=$controller->index(\Illuminate\Http\Request::create('/', 'GET',['tour_id'=>10,'groupNumber'=>2]));
        $this->assertSame(0,$view->getData()['reports']->total());
    }
    public function test_wrong_group_future_time_and_empty_content_rejected(): void {
        $this->report(['groupNumber'=>2])->assertForbidden();
        $this->report(['occurred_at'=>'2026-10-16T07:30'])->assertUnprocessable();
        $this->report(['content'=>''])->assertUnprocessable();
        $this->assertDatabaseCount('tbl_guide_incidents',0);
    }
}
