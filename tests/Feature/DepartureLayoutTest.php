<?php

namespace Tests\Feature;

use Carbon\Carbon;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\ViewErrorBag;
use Tests\TestCase;

class DepartureLayoutTest extends TestCase
{
    public function test_list_and_drawer_render_with_missing_pickup(): void
    {
        config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:']);
        \Illuminate\Support\Facades\DB::purge('sqlite');
        \Illuminate\Support\Facades\Schema::create('tbl_contact', function (\Illuminate\Database\Schema\Blueprint $table) {
            $table->increments('contactId');
            $table->string('isReply')->default('n');
        });
        $departure = (object) [
            'tourId' => 10, 'groupNumber' => 2, 'title' => 'Tour kiểm tra',
            'startDate' => '2026-11-01', 'endDate' => '2026-11-03',
            'confirmed' => 3, 'registered' => 4, 'minGuests' => 5, 'maxGuests' => 20,
            'transportName' => null, 'pickup' => null, 'tripStatus' => null, 'overdue' => true,
        ];
        $this->view('admin.lich-khoi-hanh', [
            'departures' => new LengthAwarePaginator([$departure], 1, 15),
            'from' => Carbon::parse('2026-11-01'), 'to' => Carbon::parse('2026-11-30'),
            'errors' => new ViewErrorBag(), 'title' => 'Lịch khởi hành',
        ])->assertSee('departure-table', false)
            ->assertSee('id="departure-10-2"', false)
            ->assertSee('Chưa phân công')
            ->assertSee('Quá ngày khởi hành')
            ->assertSee('Chưa đủ khách')
            ->assertSee('Danh sách khách');
    }

    public function test_completed_trip_has_explicit_status_without_overdue_warning(): void
    {
        $this->view('admin.partials.trang-thai-khoi-hanh', [
            'departure' => (object) ['tripStatus' => 'completed', 'overdue' => false],
        ])->assertSee('Đã hoàn thành')->assertDontSee('Quá ngày khởi hành');
    }
}
