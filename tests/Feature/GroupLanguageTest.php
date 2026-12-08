<?php
namespace Tests\Feature;
use Tests\TestCase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
class GroupLanguageTest extends TestCase
{
    public function test_summary_only_counts_confirmed_members_in_each_group_without_guessing(): void
    {
        Schema::create('tbl_booking', function ($t) {
            $t->integer('bookingId'); $t->integer('tourId'); $t->integer('groupNumber'); $t->string('bookingStatus');
        });
        Schema::create('tbl_booking_passengers', function ($t) { $t->integer('bookingId'); });
        $this->assertSame([],app(\App\Services\NgonNguDoan::class)->summaries());
        (require database_path('migrations/2026_10_26_000002_add_passenger_languages.php'))->up();
        foreach ([[1,1,'y'],[2,1,'c'],[3,2,'y'],[4,1,'p']] as [$id,$group,$state]) {
            DB::table('tbl_booking')->insert(['bookingId'=>$id,'tourId'=>10,'groupNumber'=>$group,'bookingStatus'=>$state]);
            DB::table('tbl_booking_passengers')->insert(['bookingId'=>$id,'nationality'=>'Hàn Quốc','preferredLanguage'=>$id===1 ? 'Tiếng Anh' : 'Tiếng Hàn']);
        }
        DB::table('tbl_booking_passengers')->insert(['bookingId'=>1]);
        $summary=app(\App\Services\NgonNguDoan::class)->summaries();
        $this->assertStringContainsString('Tiếng Anh (1 khách)',$summary['10:1']);
        $this->assertStringContainsString('Chưa khai báo (1 khách)',$summary['10:1']);
        $this->assertStringNotContainsString('Tiếng Hàn',$summary['10:1']);
        $this->assertStringContainsString('Tiếng Hàn (1 khách)',$summary['10:2']);
    }
}
