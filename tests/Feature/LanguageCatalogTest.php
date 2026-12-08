<?php
namespace Tests\Feature;
use Tests\TestCase;
use App\Services\{DanhMucNgonNgu,GiayToHanhKhach,HoSoHuongDanVien,NgonNguDoan};
use Illuminate\Support\Facades\{DB,Schema};
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
class LanguageCatalogTest extends TestCase {
    public function test_aliases_are_normalized_and_ambiguous_legacy_text_is_preserved(): void {
        $this->assertSame(['Tiếng Hàn','Tiếng Anh','Anh Hàn'],DanhMucNgonNgu::split('hàn; English; Anh Hàn; ko'));
        $p=DanhMucNgonNgu::passenger(['nationality'=>'Hàn Quốc','preferredLanguage'=>'English']);
        $this->assertSame('Tiếng Anh',$p['preferredLanguage']);
        $this->assertSame('Hàn Quốc',$p['nationality']);
    }
    public function test_guide_multi_selection_saves_and_clears_explicitly(): void {
        Schema::create('tbl_admin',fn(Blueprint $t)=>$t->string('languages')->nullable());
        $v=HoSoHuongDanVien::validated(Request::create('/', 'POST',['language_selection'=>'1','language_choices'=>['Tiếng Hàn','Tiếng Anh','Tiếng Hàn','Hàn — giao tiếp']]));
        $this->assertSame('Tiếng Hàn; Tiếng Anh; Hàn — giao tiếp',$v['languages']);
        $v=HoSoHuongDanVien::validated(Request::create('/', 'POST',['language_selection'=>'1']));
        $this->assertSame('',$v['languages']);
    }
    public function test_foreign_national_cccd_is_rejected_but_missing_child_document_is_allowed(): void {
        $this->assertNull(GiayToHanhKhach::validate(['passengerType'=>'child','nationality'=>'Việt Nam'])['documentNumber']);
        $this->expectException(\Illuminate\Validation\ValidationException::class);
        GiayToHanhKhach::validate(['nationality'=>'Hàn Quốc','documentType'=>'cccd','documentNumber'=>'012345678901']);
    }
    public function test_group_match_uses_only_confirmed_language_and_counts_unknown(): void {
        Schema::create('tbl_booking',function(Blueprint $t){$t->integer('bookingId');$t->integer('tourId');$t->integer('groupNumber');$t->string('bookingStatus');});
        Schema::create('tbl_booking_passengers',function(Blueprint $t){$t->integer('bookingId');$t->string('preferredLanguage')->nullable();});
        DB::table('tbl_booking')->insert([['bookingId'=>1,'tourId'=>10,'groupNumber'=>1,'bookingStatus'=>'y'],['bookingId'=>2,'tourId'=>10,'groupNumber'=>2,'bookingStatus'=>'y'],['bookingId'=>3,'tourId'=>10,'groupNumber'=>1,'bookingStatus'=>'c']]);
        DB::table('tbl_booking_passengers')->insert([['bookingId'=>1,'preferredLanguage'=>'hàn'],['bookingId'=>1,'preferredLanguage'=>null],['bookingId'=>2,'preferredLanguage'=>'English'],['bookingId'=>3,'preferredLanguage'=>'Tiếng Nhật']]);
        $needs=app(NgonNguDoan::class)->requirements();
        $this->assertSame(['languages'=>['Tiếng Hàn'],'unknown'=>1],$needs['10:1']);
        $this->assertSame(['Tiếng Anh'],$needs['10:2']['languages']);
    }
}
