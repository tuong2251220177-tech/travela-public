<?php

namespace Tests\Feature;

use App\Models\guide\DuLieuPhanCongHuongDanVien;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class GuideJourneyTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:']);
        DB::purge('sqlite');
        $this->travelTo(now()->setDate(2026, 10, 15)->setTime(12, 0));
        Schema::create('tbl_admin', function (Blueprint $t) {
            $t->integer('adminId'); $t->string('username'); $t->string('role'); $t->boolean('guideEnabled');
        });
        DB::table('tbl_admin')->insert(['adminId'=>1, 'username'=>'guide-test', 'role'=>'guide', 'guideEnabled'=>true]);
        Schema::create('tbl_tours', function (Blueprint $t) {
            $t->integer('tourId'); $t->dateTime('startDate'); $t->dateTime('endDate');
            $t->integer('minGuests'); $t->integer('maxGuests');
            foreach (['title', 'destination', 'time', 'description', 'pickupPoint'] as $name) $t->string($name)->nullable();
            $t->integer('quantity')->default(30); $t->integer('priceAdult')->default(100); $t->integer('priceChild')->default(50);
        });
        DB::table('tbl_tours')->insert(['tourId'=>10, 'startDate'=>'2026-10-15 07:00:00', 'endDate'=>'2026-10-17 18:00:00', 'minGuests'=>2, 'maxGuests'=>30]);
        (require database_path('migrations/2026_08_29_000001_create_tbl_guide_assignments_table.php'))->up();
        Schema::table('tbl_guide_assignments', fn (Blueprint $t) => $t->integer('groupNumber')->default(1));
        DB::table('tbl_guide_assignments')->insert(['guide_id'=>1, 'tour_id'=>10, 'groupNumber'=>1, 'departure_date'=>'2026-10-15']);
        Schema::create('tbl_booking', function (Blueprint $t) {
            $t->integer('bookingId'); $t->integer('tourId'); $t->integer('groupNumber');
            $t->integer('numAdults')->default(2); $t->integer('numChildren')->default(0); $t->string('bookingStatus');
        });
        DB::table('tbl_booking')->insert([
            ['bookingId'=>100, 'tourId'=>10, 'groupNumber'=>1, 'bookingStatus'=>'y'],
            ['bookingId'=>200, 'tourId'=>10, 'groupNumber'=>2, 'bookingStatus'=>'y'],
        ]);
        (require database_path('migrations/2026_09_02_000001_create_tbl_booking_passengers_table.php'))->up();
        foreach ([100,200] as $booking) foreach ([1,2] as $number) {
            DB::table('tbl_booking_passengers')->insert(['bookingId'=>$booking, 'passengerNumber'=>$number, 'fullName'=>'Test passenger '.$number, 'passengerType'=>'adult']);
        }
        (require database_path('migrations/2026_10_13_000001_create_guide_passenger_attendance.php'))->up();
        (require database_path('migrations/2026_10_27_000001_add_daily_attendance.php'))->up();
        (require database_path('migrations/2026_10_30_000005_create_attendance_history.php'))->up();
        $this->withSession(['guide'=>'guide-test', 'guide_id'=>1]);
    }

    public function test_dashboard_filters_keep_totals_and_warn_without_changing_trip(): void
    {
        Schema::table('tbl_admin', fn (Blueprint $t) => $t->string('full_name')->nullable());
        DB::table('tbl_tours')->where('tourId',10)->update(['title'=>'Test Journey']);
        $this->travelTo(now()->setDate(2026,10,19));
        $this->get('/guide/dashboard?q=Test&status=assigned&date=2026-10-15')
            ->assertOk()->assertSee('Đã qua ngày khởi hành')->assertSee('Chờ admin bổ sung điểm tập trung')
            ->assertViewHas('visibleTours', fn ($rows) => $rows->count() === 1);
        $this->get('/guide/dashboard?status=completed')->assertOk()
            ->assertViewHas('visibleTours', fn ($rows) => $rows->isEmpty())
            ->assertViewHas('tours', fn ($rows) => $rows->count() === 1);
        $this->assertDatabaseHas('tbl_guide_assignments', ['tour_status'=>'assigned']);
        $this->getJson('/guide/dashboard?date=invalid')->assertStatus(422);
    }

    public function test_attendance_before_departure_and_missing_date_cannot_write(): void
    {
        $this->travelTo(now()->setDate(2026,10,14));
        $this->mark()->assertStatus(422);
        $this->assertDatabaseCount('tbl_guide_passenger_attendance', 0);
        DB::table('tbl_guide_assignments')->update(['departure_date'=>null]);
        $this->mark()->assertStatus(422);
        $this->assertDatabaseCount('tbl_guide_passenger_attendance', 0);
    }

    public function test_invalid_capacity_blocks_booking_and_departure(): void
    {
        DB::table('tbl_tours')->where('tourId',10)->update(['maxGuests'=>3490000]);
        $this->assertFalse(app(\App\Services\NhomTour::class)->summary(10,1)->ready);
        $this->transition('in_progress')->assertStatus(422);
        $this->expectException(\Illuminate\Validation\ValidationException::class);
        app(\App\Services\NhomTour::class)->allocate(DB::table('tbl_tours')->where('tourId',10)->first(),1);
    }

    private function mark(array $changes = [])
    {
        return $this->postJson('/guide/guest-status/10', array_merge([
            'attendance_date'=>now('Asia/Ho_Chi_Minh')->toDateString(), 'groupNumber'=>1, 'booking_id'=>100, 'passenger_number'=>1, 'guest_status'=>'present',
        ], $changes));
    }

    public function test_daily_records_are_independent_and_future_and_outside_dates_rejected(): void
    {
        $this->mark(['attendance_date'=>'2026-10-16'])->assertStatus(422);
        $this->mark(['attendance_date'=>'2026-10-14'])->assertStatus(422);
        $this->mark()->assertRedirect();
        $this->travelTo(now()->addDay());
        $this->mark(['guest_status'=>'absent'])->assertRedirect();
        $this->assertDatabaseCount('tbl_guide_passenger_attendance', 2);
        $this->assertDatabaseHas('tbl_guide_passenger_attendance', ['attendance_date'=>'2026-10-15','status'=>'present']);
        $this->assertDatabaseHas('tbl_guide_passenger_attendance', ['attendance_date'=>'2026-10-16','status'=>'absent']);
        $rows = app(DuLieuPhanCongHuongDanVien::class)->getPassengersForTour(10, 1, 1, '2026-10-15');
        $this->assertSame('present', $rows[0]->guest_status);
        $this->mark(['attendance_date'=>'2026-10-18'])->assertStatus(422);
        $this->get('/guide/tour-detail/10?attendance_date=2026-10-15')->assertOk()->assertSee('15/10/2026');
        $this->get('/guide/tour-detail/10?attendance_date=2026-10-20')->assertStatus(422);
    }

    public function test_admin_can_read_selected_day_and_legacy_is_not_daily_attendance(): void
    {
        DB::table('tbl_guide_passenger_attendance')->insert(['guide_id'=>1,'bookingId'=>100,'passengerNumber'=>2,'status'=>'present']);
        $this->mark()->assertRedirect();
        $controller = app(\App\Http\Controllers\admin\DieuKhienLichKhoiHanh::class);
        $view = $controller->passengers(\Illuminate\Http\Request::create('/', 'GET', ['attendance_date'=>'2026-10-15']), 10, 1);
        $data = $view->getData();
        $this->assertSame('present', $data['attendance']->get('100:1')->status);
        $this->assertNull($data['attendance']->get('100:2'));
        $view = $controller->passengers(\Illuminate\Http\Request::create('/', 'GET', ['attendance_date'=>'2026-10-16']), 10, 1);
        $this->assertCount(0, $view->getData()['attendance']);
        $this->assertDatabaseHas('tbl_guide_passenger_attendance', ['passengerNumber'=>2,'attendance_date'=>null,'status'=>'present']);
    }

    private function transition(string $status, array $extra = [])
    {
        return $this->postJson('/guide/tour-status/10', array_merge(['groupNumber'=>1, 'tour_status'=>$status], $extra));
    }

    public function test_attendance_is_individual_and_repeated_save_does_not_duplicate(): void
    {
        $this->mark()->assertRedirect();
        $this->mark(['guest_status'=>'absent'])->assertRedirect();
        $rows = app(DuLieuPhanCongHuongDanVien::class)->getPassengersForTour(10, 1, 1);
        $this->assertCount(2, $rows);
        $this->assertSame('absent', $rows[0]->guest_status);
        $this->assertSame(now()->format('Y-m-d H:i:s'), $rows[0]->attendance_updated_at);
        $this->assertNull($rows[1]->attendance_updated_at);
        $this->assertNull($rows[1]->guest_status);
        $this->assertSame(1, DB::table('tbl_guide_passenger_attendance')->count());
    }

    public function test_other_group_missing_passenger_and_invalid_state_are_rejected(): void
    {
        $this->mark(['booking_id'=>200])->assertForbidden();
        $this->mark(['groupNumber'=>2])->assertForbidden();
        $this->mark(['passenger_number'=>99])->assertForbidden();
        $this->mark(['guest_status'=>'completed'])->assertUnprocessable();
        $this->mark(['guest_note'=>str_repeat('x',1001)])->assertUnprocessable();
        $this->transition('in_progress', ['groupNumber'=>2])->assertForbidden();
        $this->get('/guide/tour-detail/10/manifest/pdf?groupNumber=2')->assertForbidden();
        $this->get('/guide/tour-detail/10?groupNumber=2')->assertRedirect(route('guide.dashboard'));
        $this->assertSame(0, DB::table('tbl_guide_passenger_attendance')->count());
    }

    public function test_cancelled_booking_and_closed_trip_cannot_be_marked(): void
    {
        DB::table('tbl_booking')->where('bookingId',100)->update(['bookingStatus'=>'c']);
        $this->mark()->assertForbidden();
        DB::table('tbl_booking')->where('bookingId',100)->update(['bookingStatus'=>'y']);
        DB::table('tbl_guide_assignments')->update(['tour_status'=>'completed']);
        $this->mark()->assertUnprocessable();
    }

    public function test_transition_order_and_dates_and_admin_schedule_are_preserved(): void
    {
        $this->transition('completed')->assertUnprocessable();
        $this->transition('cancelled')->assertUnprocessable();
        $this->transition('in_progress', ['departure_date'=>'2099-01-01'])->assertRedirect();
        $this->assertSame('2026-10-15', DB::table('tbl_guide_assignments')->value('departure_date'));
        $this->transition('assigned')->assertUnprocessable();
        $this->transition('completed')->assertUnprocessable();
        $this->travelTo(now()->addDays(3));
        $this->transition('completed', ['summary_report'=>'Trip completed'])->assertRedirect();
        $this->transition('in_progress')->assertUnprocessable();
    }

    public function test_cannot_start_before_departure_or_without_enough_confirmed_guests(): void
    {
        DB::table('tbl_guide_assignments')->update(['departure_date'=>'2026-10-16']);
        $this->transition('in_progress')->assertUnprocessable();
        DB::table('tbl_guide_assignments')->update(['departure_date'=>'2026-10-15']);
        DB::table('tbl_booking')->where('bookingId',100)->update(['bookingStatus'=>'p']);
        $this->transition('in_progress')->assertUnprocessable();
        $this->assertSame('assigned', DB::table('tbl_guide_assignments')->value('tour_status'));
    }

    public function test_disabled_guide_cannot_write(): void
    {
        DB::table('tbl_admin')->update(['guideEnabled'=>false]);
        $this->mark()->assertRedirect('/guide/login');
        $this->assertSame(0, DB::table('tbl_guide_passenger_attendance')->count());
    }
}
