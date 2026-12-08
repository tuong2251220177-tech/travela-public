<?php
namespace Tests\Feature;

use Tests\TestCase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Mail;
use Illuminate\Database\Schema\Blueprint;

class AdminGuideScheduleTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['database.default'=>'sqlite','database.connections.sqlite.database'=>':memory:']);
        DB::purge('sqlite');
        $this->travelTo(now()->setDate(2026,10,13)->setTime(12,0));
        Schema::create('tbl_admin', function (Blueprint $t) {
            $t->increments('adminId'); $t->string('username'); $t->string('role');
            $t->boolean('guideEnabled')->default(true); $t->string('email')->nullable();
        });
        DB::table('tbl_admin')->insert([
            ['adminId'=>1,'username'=>'admin','role'=>'admin'],
            ['adminId'=>2,'username'=>'guide-test','role'=>'guide'],
            ['adminId'=>3,'username'=>'guide-other','role'=>'guide'],
        ]);
        Schema::create('tbl_tours', function (Blueprint $t) {
            $t->integer('tourId'); $t->string('title')->default('Test tour'); $t->dateTime('startDate'); $t->dateTime('endDate');
        });
        DB::table('tbl_tours')->insert([
            ['tourId'=>10,'startDate'=>'2026-10-15','endDate'=>'2026-10-17'],
            ['tourId'=>20,'startDate'=>'2026-10-17','endDate'=>'2026-10-19'],
            ['tourId'=>30,'startDate'=>'2026-10-18','endDate'=>'2026-10-20'],
        ]);
        Schema::create('tbl_booking', function (Blueprint $t) {
            $t->integer('bookingId'); $t->integer('tourId'); $t->integer('groupNumber'); $t->string('bookingStatus')->default('y');
        });
        foreach ([10,20,30] as $id) foreach ([1,2] as $group) {
            DB::table('tbl_booking')->insert(['bookingId'=>$id+$group,'tourId'=>$id,'groupNumber'=>$group]);
        }
        (require database_path('migrations/2026_08_29_000001_create_tbl_guide_assignments_table.php'))->up();
        Schema::table('tbl_guide_assignments', function (Blueprint $t) {
            $t->dropUnique(['guide_id','tour_id']); $t->integer('groupNumber')->default(1);
            $t->unique(['guide_id','tour_id','groupNumber']);
        });
        (require database_path('migrations/2026_09_30_000002_add_pickup_details.php'))->up();
        (require database_path('migrations/2026_11_06_000001_create_guide_assignment_events.php'))->up();
        $this->withSession(['admin'=>'admin']);
    }

    private function assign(string $tour = '10:1', array $extra = [])
    {
        return $this->postJson('/admin/guide-assignment', array_merge(['guide_id'=>2,'tour_id'=>$tour], $extra));
    }

    public function test_overlapping_tours_and_other_groups_are_rejected_but_later_trip_is_allowed(): void
    {
        $this->assign()->assertRedirect();
        $this->assign('20:1')->assertUnprocessable()->assertJsonValidationErrors('guide_id');
        $this->assign('10:2')->assertUnprocessable();
        $this->assign('30:1')->assertRedirect();
        $this->assertSame(2, DB::table('tbl_guide_assignments')->count());
    }

    public function test_reassign_preserves_progress_and_rejects_status_override(): void
    {
        $this->assign()->assertRedirect();
        DB::table('tbl_guide_assignments')->update(['tour_status'=>'in_progress','summary_report'=>'keep report']);
        $this->assign()->assertRedirect();
        $this->assertSame('in_progress', DB::table('tbl_guide_assignments')->value('tour_status'));
        $this->assertSame('keep report', DB::table('tbl_guide_assignments')->value('summary_report'));
        $this->assign('10:1',['tour_status'=>'assigned'])->assertUnprocessable();
        DB::table('tbl_guide_assignments')->update(['tour_status'=>'completed']);
        $this->assign()->assertUnprocessable();
    }

    public function test_replacing_guide_keeps_one_assignment_and_progress(): void
    {
        $this->assign('10:1',['contact_phone'=>'0901234567'])->assertRedirect();
        DB::table('tbl_guide_assignments')->update(['tour_status'=>'in_progress','summary_report'=>'Saved report']);
        $this->assign('10:1',['guide_id'=>3])->assertUnprocessable();
        $this->assertDatabaseHas('tbl_guide_assignments',['guide_id'=>2]);
        $this->assign('10:1',['guide_id'=>3,'contact_phone'=>'','change_reason'=>'Bàn giao do HDV bị ốm','confirm_reassignment'=>true])->assertRedirect();
        $this->assertDatabaseHas('tbl_guide_assignment_events',['old_guide_id'=>2,'guide_id'=>3,'actor'=>'admin','reason'=>'Bàn giao do HDV bị ốm']);
        $this->assertDatabaseCount('tbl_guide_assignments',1);
        $this->assertDatabaseHas('tbl_guide_assignments',['guide_id'=>3,'tour_status'=>'in_progress','summary_report'=>'Saved report','contact_phone'=>'0901234567']);
    }

    public function test_date_mismatch_and_closed_pickup_edit_are_rejected(): void
    {
        $this->assign('10:1',['departure_date'=>'2026-10-16'])->assertUnprocessable();
        $this->assign()->assertRedirect();
        $id = DB::table('tbl_guide_assignments')->value('assignment_id');
        $data = ['departure_date'=>'2026-10-16','meeting_time'=>'06:30','contact_phone'=>'0900000000'];
        $this->postJson('/admin/guide-assignment/'.$id.'/pickup',$data)->assertUnprocessable();
        $data['departure_date']='2026-10-15';
        $this->postJson('/admin/guide-assignment/'.$id.'/pickup',$data)->assertRedirect();
        $this->assertSame('06:30', DB::table('tbl_guide_assignments')->value('meeting_time'));
        DB::table('tbl_guide_assignments')->update(['tour_status'=>'completed']);
        $this->postJson('/admin/guide-assignment/'.$id.'/pickup',$data)->assertUnprocessable();
    }

    public function test_manifest_cannot_be_sent_to_wrong_guide_or_group(): void
    {
        Mail::fake();
        $this->assign()->assertRedirect();
        $this->postJson('/admin/guide-assignment/send-manifest',['guide_id'=>3,'tour_id'=>10,'groupNumber'=>1,'format'=>'pdf'])->assertUnprocessable();
        $this->postJson('/admin/guide-assignment/send-manifest',['guide_id'=>2,'tour_id'=>10,'groupNumber'=>2,'format'=>'xls'])->assertUnprocessable();
        Mail::assertNothingSent();
    }
}
