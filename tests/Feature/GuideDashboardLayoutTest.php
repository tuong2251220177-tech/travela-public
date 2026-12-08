<?php

namespace Tests\Feature;

use Illuminate\Support\ViewErrorBag;
use Tests\TestCase;

class GuideDashboardLayoutTest extends TestCase
{
    public function test_empty_dashboard_does_not_invent_a_trip(): void
    {
        $this->view('guide.bang-dieu-khien', [
            'guideName' => 'Hướng dẫn viên thử nghiệm',
            'tours' => collect(),
            'visibleTours' => collect(),
            'errors' => new ViewErrorBag(),
        ])->assertSee('Bạn chưa có chuyến đi được phân công')
            ->assertDontSee('id="priority-title"', false);
    }

    public function test_dashboard_prioritizes_active_trip_and_preserves_group_link(): void
    {
        $trip = (object) [
            'title' => 'Hành trình thử nghiệm', 'destination' => 'Đà Nẵng',
            'tour_status' => 'in_progress', 'departure_date' => today()->toDateString(),
            'groupNumber' => 3, 'tour_id' => 42, 'registered_guests' => 12,
            'meeting_point' => 'Điểm hẹn thử nghiệm', 'meeting_time' => '07:30:00',
        ];
        $this->view('guide.bang-dieu-khien', [
            'guideName' => 'Hướng dẫn viên thử nghiệm',
            'tours' => collect([$trip]), 'visibleTours' => collect([$trip]),
            'errors' => new ViewErrorBag(),
        ])->assertSee('CHUYẾN ĐI ĐANG DIỄN RA')
            ->assertSee('12 khách')
            ->assertSee(route('guide.tour-detail', ['tourId' => 42, 'groupNumber' => 3]), false);
    }

    public function test_action_items_include_missing_details_and_summary_but_not_cancelled_trips(): void
    {
        $tours = collect([
            (object) ['title' => 'Chuyến thiếu điểm hẹn', 'tour_status' => 'assigned', 'departure_date' => null, 'tour_id' => 1, 'groupNumber' => 2],
            (object) ['title' => 'Chuyến thiếu tổng kết', 'tour_status' => 'completed', 'summary_report' => '', 'tour_id' => 2, 'groupNumber' => 1],
            (object) ['title' => 'Chuyến đã hủy', 'tour_status' => 'cancelled', 'tour_id' => 3, 'groupNumber' => 1],
            (object) ['title' => 'Chuyến đã tổng kết', 'tour_status' => 'completed', 'summary_report' => 'Đã hoàn tất', 'tour_id' => 4, 'groupNumber' => 1],
        ]);
        $this->view('guide.blocks.viec-can-xu-ly', compact('tours'))
            ->assertSee('2 chuyến')
            ->assertSee('Chuyến thiếu điểm hẹn')
            ->assertSee('Chuyến thiếu tổng kết')
            ->assertDontSee('Chuyến đã hủy')
            ->assertDontSee('Chuyến đã tổng kết');
    }
}
