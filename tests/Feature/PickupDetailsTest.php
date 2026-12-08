<?php
namespace Tests\Feature;
use Tests\TestCase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use App\Services\DiemDonTour;

class PickupDetailsTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['database.default'=>'sqlite','database.connections.sqlite.database'=>':memory:']);
        DB::purge('sqlite');
        Schema::create('tbl_tours', function (Blueprint $t) {
            $t->integer('tourId'); $t->string('pickupPoint')->nullable();
            $t->dateTime('startDate')->default('2026-10-16 07:00:00'); $t->dateTime('endDate')->default('2026-10-18 18:00:00');
            $t->boolean('availability')->default(true); $t->integer('minGuests')->default(5); $t->integer('maxGuests')->default(30);
        });
        DB::table('tbl_tours')->insert([
            ['tourId'=>10, 'pickupPoint'=>'Điểm đón A'], ['tourId'=>20, 'pickupPoint'=>'Điểm đón C'],
        ]);
        Schema::create('tbl_admin', function(Blueprint $t) {
            $t->increments('adminId'); $t->string('username'); $t->string('full_name'); $t->boolean('guideEnabled')->default(true);
        });
        (require database_path('migrations/2026_08_29_000001_create_tbl_guide_assignments_table.php'))->up();
        Schema::table('tbl_guide_assignments', fn(Blueprint $t) => $t->integer('groupNumber')->default(1));
        Schema::table('tbl_guide_assignments', fn(Blueprint $t) => $t->dropUnique(['guide_id','tour_id']));
        (require database_path('migrations/2026_09_30_000002_add_pickup_details.php'))->up();
        DB::table('tbl_admin')->insert(['adminId'=>1,'username'=>'guide','full_name'=>'Hướng dẫn viên A']);
        DB::table('tbl_admin')->insert(['adminId'=>2,'username'=>'guide2','full_name'=>'Hướng dẫn viên B']);
        DB::table('tbl_admin')->insert(['adminId'=>3,'username'=>'guide3','full_name'=>'Hướng dẫn viên C']);
        foreach ([[10,1,'Điểm đón A'],[10,2,'Điểm đón B'],[20,1,'Điểm đón C']] as [$tour,$group,$point]) {
            DB::table('tbl_guide_assignments')->insert(['guide_id'=>$tour === 20 ? 3 : $group,'tour_id'=>$tour,'groupNumber'=>$group,'meeting_point'=>$point,'departure_date'=>'2026-10-16','meeting_time'=>'07:30','contact_phone'=>'0901234567','updated_at'=>now()]);
        }
    }
    public function test_pickup_is_scoped_to_tour_and_group(): void
    {
        $service=app(DiemDonTour::class);
        $this->assertSame('Điểm đón A',$service->forGroup(10,2)->meeting_point);
        $this->assertSame('Điểm đón C',$service->forGroup(20,1)->meeting_point);
        $this->assertSame('Điểm đón A',$service->forGroup(10,3)->meeting_point);
        DB::table('tbl_admin')->update(['guideEnabled'=>false]);
        $this->assertSame('Điểm đón A',$service->forGroup(10,1)->meeting_point);
        $this->assertNull($service->forGroup(10,1)->guideUsername);
    }
    public function test_admin_updates_only_the_selected_group_and_validates_fields(): void
    {
        $id=DB::table('tbl_guide_assignments')->where('tour_id',10)->where('groupNumber',2)->value('assignment_id');
        $data=['meeting_point'=>'Bến xe Đà Nẵng','departure_date'=>'2026-10-16','meeting_time'=>'06:45','contact_phone'=>'0907654321'];
        $this->withAdminSession(['admin'=>'admin'])->post('/admin/guide-assignment/'.$id.'/pickup',$data)->assertRedirect()->assertSessionHasNoErrors();
        $this->assertSame('Điểm đón A',app(DiemDonTour::class)->forGroup(10,2)->meeting_point);
        $this->assertSame('06:45',app(DiemDonTour::class)->forGroup(10,2)->meeting_time);
        $this->assertSame('Điểm đón A',app(DiemDonTour::class)->forGroup(10,1)->meeting_point);
        $this->postJson('/admin/guide-assignment/'.$id.'/pickup',array_merge($data,['meeting_time'=>'99:99','contact_phone'=>'abc']))->assertUnprocessable()->assertJsonValidationErrors(['meeting_time','contact_phone']);
    }
    public function test_customer_cannot_edit_pickup(): void
    {
        $this->post('/admin/guide-assignment/1/pickup',[])->assertRedirect('/admin/login');
    }

    public function test_preview_matches_transport_and_available_group_without_creating_booking(): void
    {
        Schema::create('tbl_booking', function (Blueprint $t) {
            $t->integer('tourId'); $t->integer('groupNumber'); $t->integer('transportOptionId')->nullable();
            $t->integer('numAdults'); $t->integer('numChildren')->default(0); $t->string('bookingStatus')->default('p');
        });
        Schema::create('tbl_tour_transport_options', function (Blueprint $t) {
            $t->integer('id'); $t->integer('tourId'); $t->string('name'); $t->integer('surcharge'); $t->string('chargeUnit'); $t->boolean('active');
        });
        DB::table('tbl_tour_transport_options')->insert(['id'=>7,'tourId'=>10,'name'=>'Limousine','surcharge'=>200000,'chargeUnit'=>'person','active'=>true]);
        DB::table('tbl_booking')->insert([
            ['tourId'=>10,'groupNumber'=>1,'transportOptionId'=>null,'numAdults'=>29],
            ['tourId'=>10,'groupNumber'=>2,'transportOptionId'=>7,'numAdults'=>3],
        ]);
        $this->withSession(['username'=>'customer'])->getJson('/booking/pickup-preview?tourId=10&adults=1&children=0')->assertOk()->assertJsonPath('point','Điểm đón A');
        $this->getJson('/booking/pickup-preview?tourId=10&adults=1&children=0&transportOptionId=7')->assertOk()->assertJsonPath('point','Điểm đón A');
        $this->getJson('/booking/pickup-preview?tourId=10&adults=2&children=0')->assertOk()->assertJsonPath('point','Điểm đón A');
        $this->getJson('/booking/pickup-preview?tourId=10&adults=1&children=0&transportOptionId=999')->assertUnprocessable();
        $this->assertSame(2,DB::table('tbl_booking')->count());
    }
}
