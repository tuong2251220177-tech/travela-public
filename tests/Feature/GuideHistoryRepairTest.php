<?php
namespace Tests\Feature;
use Illuminate\Support\Facades\DB;
use Illuminate\Http\Request;
class GuideHistoryRepairTest extends GuideJourneyTest {
    protected function setUp(): void {
        parent::setUp();
        (require database_path('migrations/2026_10_30_000001_preserve_guide_history.php'))->up();
    }
    public function test_new_guide_sees_old_mark_without_changing_author(): void {
        app(\App\Services\HanhTrinhHuongDanVien::class)->attendance(1,10,1,['booking_id'=>100,'passenger_number'=>1,'attendance_date'=>'2026-10-15','guest_status'=>'present']);
        DB::table('tbl_guide_assignments')->update(['guide_id'=>2]);
        $rows=app(\App\Models\guide\DuLieuPhanCongHuongDanVien::class)->getPassengersForTour(10,2,1,'2026-10-15');
        $this->assertSame('present',$rows[0]->guest_status);
        $this->assertDatabaseHas('tbl_guide_passenger_attendance',['guide_id'=>1,'status'=>'present']);
        app(\App\Services\HanhTrinhHuongDanVien::class)->attendance(2,10,1,['booking_id'=>100,'passenger_number'=>1,'attendance_date'=>'2026-10-15','guest_status'=>'absent']);
        $this->assertDatabaseCount('tbl_guide_passenger_attendance',2);
        $rows=app(\App\Models\guide\DuLieuPhanCongHuongDanVien::class)->getPassengersForTour(10,2,1,'2026-10-15');
        $this->assertCount(2,$rows); $this->assertSame('absent',$rows[0]->guest_status);
    }
    public function test_completion_at_scheduled_end_requires_report(): void {
        DB::table('tbl_guide_assignments')->update(['tour_status'=>'in_progress']);
        $this->travelTo(\Carbon\Carbon::parse('2026-10-17 18:00:00'));
        $this->postJson('/guide/tour-status/10',['groupNumber'=>1,'tour_status'=>'completed'])->assertUnprocessable();
        $this->postJson('/guide/tour-status/10',['groupNumber'=>1,'tour_status'=>'completed','summary_report'=>'All guests returned'])->assertRedirect();
        $this->assertDatabaseHas('tbl_guide_assignments',['tour_status'=>'completed']);
    }
    public function test_duplicate_resolution_archives_both_rows_and_keeps_chosen_one(): void {
        $keep=DB::table('tbl_guide_assignments')->value('assignment_id');
        DB::table('tbl_guide_assignments')->insert(['guide_id'=>2,'tour_id'=>10,'groupNumber'=>1]);
        $request=Request::create('/', 'POST',['tour_id'=>10,'groupNumber'=>1,'keep_id'=>$keep,'reason'=>'Confirmed with both guides','action'=>'duplicate']);
        $request->setLaravelSession(app('session.store')); $request->session()->put('admin','review-admin');
        app(\App\Http\Controllers\admin\DieuKhienDoiSoatChuyen::class)->resolve($request);
        $this->assertDatabaseCount('tbl_guide_assignments',1);
        $log=DB::table('tbl_assignment_resolution_log')->first();
        $this->assertCount(2,json_decode($log->before_data,true));
        $this->assertSame('review-admin',$log->actor);
        (require database_path('migrations/2026_10_30_000002_unique_tour_group_assignment.php'))->up();
        $this->expectException(\Illuminate\Database\QueryException::class);
        DB::table('tbl_guide_assignments')->insert(['guide_id'=>3,'tour_id'=>10,'groupNumber'=>1]);
    }
    public function test_overdue_resolution_keeps_reason_and_does_not_change_bookings(): void {
        $this->travelTo(\Carbon\Carbon::parse('2026-10-20'));
        $request=Request::create('/', 'POST',['tour_id'=>10,'groupNumber'=>1,'keep_id'=>DB::table('tbl_guide_assignments')->value('assignment_id'),'reason'=>'Tour did not operate as confirmed','action'=>'cancelled']);
        $request->setLaravelSession(app('session.store')); $request->session()->put('admin','review-admin');
        app(\App\Http\Controllers\admin\DieuKhienDoiSoatChuyen::class)->resolve($request);
        $this->assertDatabaseHas('tbl_guide_assignments',['tour_status'=>'cancelled']);
        $this->assertDatabaseHas('tbl_booking',['bookingId'=>100,'bookingStatus'=>'y']);
        $this->assertDatabaseCount('tbl_assignment_resolution_log',1);
    }
}
