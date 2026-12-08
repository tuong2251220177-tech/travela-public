<?php

namespace Tests\Feature;

use Carbon\Carbon;
use Illuminate\Pagination\LengthAwarePaginator;
use Tests\TestCase;

class TourStatisticsDetailLayoutTest extends TestCase
{
    private function data(bool $all, array $items = []): array
    {
        return [
            'all' => $all,
            'tourPeriod' => ['from' => Carbon::parse('2026-11-01'), 'to' => Carbon::parse('2026-11-30')],
            'tours' => new LengthAwarePaginator($items, count($items) ? 28 : 0, 20, 1, ['path' => '/admin/tour-statistics', 'query' => ['all' => '1']]),
        ];
    }

    public function test_table_shows_real_data_statuses_and_pagination(): void
    {
        $items = [
            (object) ['tourId' => 45, 'title' => '<script>bad</script>', 'destination' => 'Đà Nẵng', 'startDate' => '2026-11-15', 'endDate' => null, 'availability' => 1, 'privateRequestId' => 9],
            (object) ['tourId' => 46, 'title' => 'Huế', 'destination' => 'Huế', 'startDate' => null, 'endDate' => null, 'availability' => 0],
        ];
        $this->view('admin.partials.tour-statistics-detail', $this->data(true, $items))
            ->assertSee('Tất cả tour')->assertSee('Mọi thời gian')->assertSee('Tổng cộng 28 tour')
            ->assertSee('Đang mở đặt')->assertSee('Ngừng mở đặt')->assertSee('Tour riêng')
            ->assertSee('15/11/2026')->assertSee('Chưa có ngày')
            ->assertSee('Hiển thị 1–2 trong tổng số 28 tour')->assertSee('Trang 1 / 2')
            ->assertSee('all=1')->assertDontSee('<script>bad</script>', false)
            ->assertDontSee('Không có tour trong khoảng thời gian này');
    }

    public function test_empty_filtered_period_has_no_pagination(): void
    {
        $this->view('admin.partials.tour-statistics-detail', $this->data(false))
            ->assertSee('01/11/2026 – 30/11/2026')
            ->assertSee('Không có tour trong khoảng thời gian này')
            ->assertSee('Tổng quan thống kê')
            ->assertDontSee('Phân trang thống kê tour');
    }
}
