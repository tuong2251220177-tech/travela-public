<?php

namespace Tests\Feature;

use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\ViewErrorBag;
use Tests\TestCase;

class PassengerLayoutTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['database.default'=>'sqlite', 'database.connections.sqlite.database'=>':memory:']);
        DB::purge('sqlite');
        Schema::create('tbl_contact', function (Blueprint $table) {
            $table->increments('contactId');
            $table->string('isReply')->default('n');
        });
    }

    public function test_list_and_drawer_preserve_booking_and_attendance_details(): void
    {
        $passenger = (object) [
            'bookingId'=>15, 'passengerNumber'=>1, 'fullName'=>'Khách kiểm tra',
            'passengerType'=>'adult', 'phoneNumber'=>null, 'bookingStatus'=>'y',
        ];
        $view = $this->view('admin.khach-theo-doan', $this->data([$passenger]));
        $view->assertSee('id="passenger-15-1"', false)
            ->assertSee('Chưa điểm danh')->assertSee('Đã xác nhận')
            ->assertSee('Chưa khai báo quốc tịch')->assertSee('trên trang đang xem')
            ->assertSee('Lịch sử điểm danh')->assertSee('Giấy tờ đã khai báo');
    }

    public function test_empty_list_is_explicit(): void
    {
        $this->view('admin.khach-theo-doan', $this->data([]))
            ->assertSee('Chưa có danh sách hành khách.')
            ->assertDontSee('class="guide-editor-drawer passenger-drawer"', false);
    }

    public function test_pending_booking_is_not_counted_as_unmarked(): void
    {
        $this->view('admin.partials.trang-thai-hanh-khach', [
            'passenger'=>(object) ['bookingId'=>15, 'passengerNumber'=>1, 'bookingStatus'=>'p'],
            'attendance'=>collect(), 'dailyReady'=>true,
        ])->assertSee('Chưa đủ điều kiện điểm danh')->assertDontSee('Chưa điểm danh');
    }

    private function data(array $passengers): array
    {
        return [
            'tour'=>(object) ['tourId'=>10, 'title'=>'Tour kiểm tra', 'startDate'=>'2026-11-10', 'endDate'=>'2026-11-12'],
            'group'=>1, 'title'=>'Danh sách khách theo đoàn', 'errors'=>new ViewErrorBag(),
            'passengers'=>new LengthAwarePaginator($passengers, count($passengers), 30),
            'attendance'=>collect(), 'attendanceDate'=>'2026-11-10',
            'attendanceDays'=>['2026-11-10'=>'10/11/2026'], 'dailyReady'=>true,
            'historyReady'=>true, 'history'=>collect(), 'profileHistory'=>collect(),
        ];
    }
}
