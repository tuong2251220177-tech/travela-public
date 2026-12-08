<?php
namespace Tests\Feature;
use Tests\TestCase;
use App\Services\BoSungHanhKhach;
use Illuminate\Support\Facades\{DB,Schema};
use Illuminate\Database\Schema\Blueprint;
class PassengerProfileUpdateTest extends TestCase {
    protected function setUp(): void {
        parent::setUp();
        $this->travelTo(\Carbon\Carbon::parse('2026-11-01 10:00:00','Asia/Ho_Chi_Minh'));
        Schema::create('tbl_users',function(Blueprint $t){$t->integer('userId');$t->string('userName');$t->string('status')->default('a');$t->string('isActive')->default('y');});
        DB::table('tbl_users')->insert(['userId'=>1,'userName'=>'owner']);
        Schema::create('tbl_tours',function(Blueprint $t){$t->integer('tourId');$t->dateTime('startDate');});
        DB::table('tbl_tours')->insert(['tourId'=>10,'startDate'=>'2026-11-02 07:00:00']);
        Schema::create('tbl_booking',function(Blueprint $t){$t->integer('bookingId');$t->integer('userId');$t->integer('tourId');$t->integer('groupNumber');$t->string('bookingStatus');$t->string('cancelStatus')->nullable();});
        DB::table('tbl_booking')->insert([['bookingId'=>100,'userId'=>1,'tourId'=>10,'groupNumber'=>1,'bookingStatus'=>'y'],['bookingId'=>200,'userId'=>2,'tourId'=>10,'groupNumber'=>2,'bookingStatus'=>'y']]);
        Schema::create('tbl_booking_passengers',function(Blueprint $t){$t->integer('bookingId');$t->integer('passengerNumber');$t->string('fullName');foreach(BoSungHanhKhach::FIELDS as $field)$t->string($field)->nullable();$t->timestamps();});
        foreach([100,200] as $id)foreach([1,2] as $number)DB::table('tbl_booking_passengers')->insert(['bookingId'=>$id,'passengerNumber'=>$number,'fullName'=>'Original name']);
        (require database_path('migrations/2026_11_01_000001_create_passenger_profile_history.php'))->up();
        $this->withSession(['username'=>'owner','userId'=>1]);
    }
    private function data(): array {
        return ['version'=>BoSungHanhKhach::version(DB::table('tbl_booking_passengers')->where('bookingId',100)->where('passengerNumber',1)->first()),'nationality'=>'Hàn Quốc','preferredLanguage'=>'English','documentType'=>'passport','documentNumber'=>'m0123456'];
    }
    public function test_owner_can_update_only_selected_person_with_history_and_stale_protection(): void {
        $data=$this->data();
        $this->postJson('/bookings/100/passengers/1',$data+['fullName'=>'Injected name','userId'=>2])->assertRedirect();
        $this->assertDatabaseHas('tbl_booking_passengers',['bookingId'=>100,'passengerNumber'=>1,'fullName'=>'Original name','nationality'=>'Hàn Quốc','preferredLanguage'=>'Tiếng Anh','documentNumber'=>'M0123456']);
        $this->assertDatabaseHas('tbl_booking_passengers',['bookingId'=>100,'passengerNumber'=>2,'nationality'=>null]);
        $history=DB::table('tbl_passenger_profile_history')->first();
        $this->assertSame(1,(int)$history->userId);
        $this->assertNull(json_decode($history->before_data,true)['documentNumber']);
        $this->assertSame('M0123456',json_decode($history->after_data,true)['documentNumber']);
        $this->postJson('/bookings/100/passengers/1',$data)->assertUnprocessable();
        $this->postJson('/bookings/100/passengers/1',$this->data())->assertRedirect();
        $this->assertDatabaseCount('tbl_passenger_profile_history',1);
    }
    public function test_other_owner_and_invalid_person_cannot_write(): void {
        $this->postJson('/bookings/200/passengers/1',$this->data())->assertNotFound();
        $this->postJson('/bookings/100/passengers/99',$this->data())->assertNotFound();
        $this->assertDatabaseCount('tbl_passenger_profile_history',0);
    }
    public function test_departure_day_closed_or_cancel_pending_booking_is_locked(): void {
        foreach(['c','f'] as $state){
            DB::table('tbl_booking')->where('bookingId',100)->update(['bookingStatus'=>$state]);
            $this->postJson('/bookings/100/passengers/1',$this->data())->assertUnprocessable();
        }
        DB::table('tbl_booking')->where('bookingId',100)->update(['bookingStatus'=>'y','cancelStatus'=>'pending']);
        $this->postJson('/bookings/100/passengers/1',$this->data())->assertUnprocessable();
        DB::table('tbl_booking')->where('bookingId',100)->update(['cancelStatus'=>null]);
        $this->travelTo(\Carbon\Carbon::parse('2026-11-02 00:00:00','Asia/Ho_Chi_Minh'));
        $this->postJson('/bookings/100/passengers/1',$this->data())->assertUnprocessable();
        $this->assertDatabaseCount('tbl_passenger_profile_history',0);
    }
    public function test_document_validation_rolls_back_everything(): void {
        $data=$this->data();$data['documentType']='cccd';$data['documentNumber']='012345678901';
        $this->postJson('/bookings/100/passengers/1',$data)->assertUnprocessable();
        $this->assertDatabaseHas('tbl_booking_passengers',['bookingId'=>100,'passengerNumber'=>1,'nationality'=>null]);
        $this->assertDatabaseCount('tbl_passenger_profile_history',0);
    }
}
