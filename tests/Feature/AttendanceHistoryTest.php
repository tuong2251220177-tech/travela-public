<?php
namespace Tests\Feature;
use Illuminate\Support\Facades\DB;
class AttendanceHistoryTest extends GuideJourneyTest {
    private function saveMark(array $extra=[]) {
        return $this->postJson('/guide/guest-status/10',array_merge(['groupNumber'=>1,'booking_id'=>100,'passenger_number'=>1,'attendance_date'=>'2026-10-15','guest_status'=>'present'],$extra));
    }
    public function test_each_change_keeps_before_after_and_repeat_is_not_logged(): void {
        $this->saveMark(['guide_id'=>99])->assertRedirect();
        $this->saveMark()->assertRedirect();
        $this->assertDatabaseCount('tbl_attendance_history',1);
        $this->saveMark(['guest_status'=>'absent','guest_note'=>'Returned to hotel'])->assertRedirect();
        $this->saveMark(['guest_status'=>'absent','guest_note'=>'Returned with family'])->assertRedirect();
        $rows=DB::table('tbl_attendance_history')->orderBy('id')->get();
        $this->assertCount(3,$rows);
        $this->assertSame('unmarked',$rows[0]->before_status);
        $this->assertSame('present',$rows[1]->before_status);
        $this->assertSame('absent',$rows[1]->after_status);
        $this->assertSame('Returned to hotel',$rows[2]->before_note);
        $this->assertSame('Returned with family',$rows[2]->after_note);
        $this->assertSame('guide-test',$rows[2]->actor);
        $this->assertSame(1,(int)$rows[2]->guide_id);
    }
    public function test_past_day_requires_reason_and_history_is_scoped(): void {
        $this->saveMark()->assertRedirect();
        $this->travelTo(now()->addDay());
        $this->saveMark(['guest_status'=>'absent'])->assertUnprocessable()->assertJsonValidationErrors('change_reason');
        $this->assertDatabaseCount('tbl_attendance_history',1);
        $this->assertDatabaseHas('tbl_guide_passenger_attendance',['status'=>'present']);
        $this->saveMark(['guest_status'=>'absent','change_reason'=>'Corrected after checking passenger list'])->assertRedirect();
        $controller=app(\App\Http\Controllers\admin\DieuKhienLichKhoiHanh::class);
        $view=$controller->passengers(\Illuminate\Http\Request::create('/', 'GET',['attendance_date'=>'2026-10-15']),10,1);
        $this->assertCount(2,$view->getData()['history']->get('100:1'));
        $view=$controller->passengers(\Illuminate\Http\Request::create('/', 'GET',['attendance_date'=>'2026-10-16']),10,1);
        $this->assertCount(0,$view->getData()['history']);
        $view=$controller->passengers(\Illuminate\Http\Request::create('/', 'GET',['attendance_date'=>'2026-10-15']),10,2);
        $this->assertCount(0,$view->getData()['history']);
        DB::table('tbl_guide_assignments')->update(['tour_status'=>'completed']);
        $this->saveMark(['guest_status'=>'present','change_reason'=>'Attempt after closed trip'])->assertUnprocessable();
        $this->assertDatabaseCount('tbl_attendance_history',2);
    }
}
