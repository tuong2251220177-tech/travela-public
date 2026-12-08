<?php

namespace Tests\Feature;

use App\Services\TongQuanQuanTri;
use Carbon\Carbon;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\ViewErrorBag;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class AdminDashboardDataTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow('2026-11-14 12:00:00');
        Schema::create('tbl_booking', function (Blueprint $table) {
            $table->increments('bookingId'); $table->integer('tourId'); $table->integer('groupNumber')->default(1);
            $table->string('bookingStatus')->default('b'); $table->dateTime('bookingDate');
            $table->integer('numAdults')->default(1); $table->integer('numChildren')->default(0);
            $table->string('fullName')->default('Khách thử nghiệm'); $table->string('phoneNumber')->default('0123456789');
            $table->integer('totalPrice')->default(100000); $table->integer('amountPaid')->default(0);
            $table->string('cancelStatus')->nullable(); $table->string('refundStatus')->nullable();
        });
        Schema::create('tbl_tours', function (Blueprint $table) {
            $table->increments('tourId'); $table->string('title'); $table->dateTime('startDate');
        });
        Schema::create('tbl_payment_receipts', function (Blueprint $table) {
            $table->increments('id'); $table->integer('bookingId'); $table->integer('amount');
            $table->boolean('isDemo')->default(false); $table->dateTime('created_at');
        });
        Schema::create('tbl_checkout', function (Blueprint $table) {
            $table->increments('id'); $table->integer('bookingId'); $table->string('paymentStatus');
            $table->integer('amount'); $table->dateTime('paymentDate')->nullable();
        });
        Schema::create('tbl_admin', function (Blueprint $table) {
            $table->increments('adminId'); $table->string('fullName');
        });
        Schema::create('tbl_guide_assignments', function (Blueprint $table) {
            $table->increments('assignment_id'); $table->integer('tour_id'); $table->integer('groupNumber');
            $table->integer('guide_id'); $table->string('tour_status'); $table->dateTime('updated_at');
        });
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_presets_and_custom_range_validation(): void
    {
        $service = new TongQuanQuanTri();
        $week = $service->period(Request::create('/', 'GET', ['overview_period'=>'week']));
        $this->assertSame('2026-11-08', $week['from']->toDateString());
        $month = $service->period(Request::create('/'));
        $this->assertSame('2026-11-01', $month['from']->toDateString());
        $this->assertSame('2026-11-14', $month['to']->toDateString());
        $this->expectException(ValidationException::class);
        $service->period(Request::create('/', 'GET', ['overview_period'=>'custom', 'overview_from'=>'2026-11-15', 'overview_to'=>'2026-11-14']));
    }

    public function test_daily_receipts_exclude_demo_and_count_legacy_once(): void
    {
        DB::table('tbl_booking')->insert([
            ['bookingId'=>1,'tourId'=>1,'bookingDate'=>'2026-11-14 00:00:00'],
            ['bookingId'=>2,'tourId'=>1,'bookingDate'=>'2026-11-13 23:59:59'],
        ]);
        DB::table('tbl_payment_receipts')->insert([
            ['bookingId'=>1,'amount'=>10000,'isDemo'=>false,'created_at'=>'2026-11-14 00:00:00'],
            ['bookingId'=>1,'amount'=>99999,'isDemo'=>true,'created_at'=>'2026-11-14 23:59:59'],
            ['bookingId'=>1,'amount'=>50000,'isDemo'=>false,'created_at'=>'2026-11-15 00:00:00'],
        ]);
        DB::table('tbl_checkout')->insert([
            ['bookingId'=>1,'paymentStatus'=>'y','amount'=>10000,'paymentDate'=>'2026-11-14 00:00:00'],
            ['bookingId'=>2,'paymentStatus'=>'y','amount'=>20000,'paymentDate'=>'2026-11-14 23:59:59'],
        ]);
        $service = new TongQuanQuanTri();
        $period = $service->period(Request::create('/', 'GET', ['overview_period'=>'today']));
        $this->assertSame(['2026-11-14'=>30000], $service->daily($period));
    }

    public function test_custom_range_is_bounded(): void
    {
        $this->expectException(ValidationException::class);
        (new TongQuanQuanTri())->period(Request::create('/', 'GET', [
            'overview_period'=>'custom', 'overview_from'=>'2026-01-01', 'overview_to'=>'2026-11-14',
        ]));
    }

    public function test_vietnamese_dates_are_parsed_without_swapping_month_and_day(): void
    {
        $period = (new TongQuanQuanTri())->period(Request::create('/', 'GET', [
            'overview_period'=>'custom', 'overview_from'=>'04/11/2026', 'overview_to'=>'14/11/2026',
        ]));
        $this->assertSame('2026-11-04', $period['from']->toDateString());
        $this->assertSame('2026-11-14 23:59:59', $period['to']->format('Y-m-d H:i:s'));
    }

    public function test_invalid_vietnamese_date_is_rejected(): void
    {
        $this->expectException(ValidationException::class);
        (new TongQuanQuanTri())->period(Request::create('/', 'GET', [
            'overview_period'=>'custom', 'overview_from'=>'31/02/2026', 'overview_to'=>'14/11/2026',
        ]));
    }

    public function test_custom_range_requires_both_dates(): void
    {
        $this->expectException(ValidationException::class);
        (new TongQuanQuanTri())->period(Request::create('/', 'GET', ['overview_period'=>'custom']));
    }

    public function test_groups_recent_orders_and_backlog_are_independent_of_period(): void
    {
        DB::table('tbl_tours')->insert(['tourId'=>1,'title'=>'<script>Tour</script>','startDate'=>'2026-11-15 08:00:00']);
        foreach (range(1, 6) as $id) {
            DB::table('tbl_booking')->insert(['bookingId'=>$id,'tourId'=>1,'groupNumber'=>$id < 3 ? 1 : $id,
                'bookingDate'=>'2026-10-'.(10+$id).' 10:00:00','bookingStatus'=>$id === 6 ? 'c' : 'b']);
        }
        DB::table('tbl_admin')->insert(['adminId'=>1,'fullName'=>'Hướng dẫn viên']);
        DB::table('tbl_guide_assignments')->insert([
            ['tour_id'=>1,'groupNumber'=>3,'guide_id'=>1,'tour_status'=>'assigned','updated_at'=>'2026-11-01'],
            ['tour_id'=>1,'groupNumber'=>3,'guide_id'=>1,'tour_status'=>'cancelled','updated_at'=>'2026-11-02'],
        ]);
        $service = new TongQuanQuanTri();
        $period = $service->period(Request::create('/'));
        $data = $service->data($period);
        $this->assertSame(0, $data['newOrders']);
        $this->assertSame(5, $data['pending']);
        $this->assertSame(3, $data['upcomingCount']);
        $this->assertSame(2, (int)$data['upcoming']->first()->guests);
        $this->assertSame([6,5,4,3,2], $data['recent']->pluck('bookingId')->all());
        $this->assertNull($data['attention'][2][1]);
        $this->view('admin.partials.dashboard-live', ['overview'=>$data, 'overviewPeriod'=>$period, 'errors'=>new ViewErrorBag()])
            ->assertSee('Đã hủy')->assertSee('Chưa có dữ liệu')
            ->assertSee('Tiền đã thu theo ngày')->assertSee('Chưa phân công')
            ->assertSee('dashboard-chart-axis', false)->assertSee('dashboard-unassigned', false)
            ->assertSee('value="01/11/2026"', false)
            ->assertDontSee('<script>Tour</script>', false);
    }
}
