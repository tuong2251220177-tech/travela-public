<?php
namespace Tests\Feature;
use Tests\TestCase;
use App\Services\ThongKeTour;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
class TourStatisticsTest extends TestCase {
    protected function setUp(): void {
        parent::setUp();
        config(['database.default'=>'sqlite','database.connections.sqlite.database'=>':memory:']); DB::purge('sqlite');
        Schema::create('tbl_tours', function(Blueprint $t) { $t->increments('tourId'); $t->dateTime('startDate')->nullable(); $t->string('title')->default('Test'); $t->string('destination')->default('Test'); $t->dateTime('endDate')->nullable(); $t->boolean('availability')->default(false); });
        Schema::create('tbl_admin', function(Blueprint $t) { $t->increments('adminId'); $t->string('role'); $t->boolean('guideEnabled')->default(false); });
        foreach (['2026-09-30 23:59:59','2026-10-01 00:00:00','2026-10-31 23:59:59','2026-11-01 00:00:00','2027-01-01 00:00:00',null] as $date) DB::table('tbl_tours')->insert(['startDate'=>$date]);
        DB::table('tbl_admin')->insert([['role'=>'guide','guideEnabled'=>true],['role'=>'guide','guideEnabled'=>false],['role'=>'admin','guideEnabled'=>true]]);
    }
    public function test_month_year_totals_and_details_use_same_departure_dates(): void {
        $s = app(ThongKeTour::class);
        $p = $s->period(Request::create('/', 'GET', ['stats_mode'=>'month','stats_year'=>2026,'stats_month'=>10]));
        $v = $s->summary($p);
        $this->assertSame(6,$v['total']); $this->assertSame(2,$v['selected']); $this->assertSame(4,$v['yearTotal']); $this->assertSame(2,$v['guides']); $this->assertSame(2,$v['months'][10]);
        $this->assertSame([2,3],$s->tours($p)->pluck('tourId')->all());
        $request = Request::create('/', 'GET', ['stats_mode'=>'month','stats_year'=>2026,'stats_month'=>10]);
        $view = app(\App\Http\Controllers\admin\DieuKhienBangDieuKhien::class)->tourStatistics($request);
        $this->assertSame(2,$view->getData()['tours']->total());
        $this->view('admin.partials.thong-ke-tour',['tourPeriod'=>$p,'tourStats'=>$v,'errors'=>new \Illuminate\Support\ViewErrorBag()])->assertSee('2026')->assertSee('stats_month=10',false);
    }
    public function test_range_includes_end_of_day(): void {
        $s=app(ThongKeTour::class);
        $p=$s->period(Request::create('/', 'GET', ['stats_mode'=>'range','stats_from'=>'31/10/2026','stats_to'=>'01/11/2026']));
        $this->assertSame([3,4],$s->tours($p)->pluck('tourId')->all());
    }
    public function test_reversed_range_is_rejected(): void {
        $this->expectException(\Illuminate\Validation\ValidationException::class);
        app(ThongKeTour::class)->period(Request::create('/', 'GET', ['stats_mode'=>'range','stats_from'=>'02/11/2026','stats_to'=>'01/11/2026']));
    }
}
