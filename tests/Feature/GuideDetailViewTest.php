<?php

namespace Tests\Feature;

use Tests\TestCase;

class GuideDetailViewTest extends TestCase
{
    /** @dataProvider passengerCases */
    public function test_detail_page_renders_with_and_without_passengers(bool $hasPassenger): void
    {
        $this->travelTo(\Carbon\Carbon::parse('2026-11-14 08:00:00'));
        $tour = (object) [
            'title' => 'Test tour', 'groupNumber' => 1, 'tour_id' => 27,
            'destination' => 'Sa Pa', 'time' => '3N2D',
            'meeting_point' => null, 'departure_date' => '2026-11-14',
            'registered_guests' => $hasPassenger ? 1 : 0,
            'minGuests' => 1, 'maxGuests' => 30, 'tour_status' => 'assigned',
        ];
        $guests = collect($hasPassenger ? [(object) [
            'fullName' => 'Test passenger', 'phoneNumber' => null,
            'bookingId' => 1, 'passengerNumber' => 1, 'passengerType' => 'adult',
            'guest_status' => null, 'guest_note' => null,
            'attendance_updated_at' => '2026-11-14 07:30:00',
        ]] : []);
        $errors = new \Illuminate\Support\ViewErrorBag();
        $view = $this->view('guide.chi-tiet-tour', compact('tour', 'guests', 'errors') + [
            'dailyReady' => true, 'attendanceDate' => '2026-11-14',
            'attendanceDays' => ['2026-11-14' => '14/11/2026'],
        ]);
        $view->assertSee('Test tour')->assertSee('14/11/2026')
            ->assertSee('id="trip-status"', false)
            ->assertSee('id="passengers"', false)
            ->assertSee('id="trip-incidents"', false)
            ->assertSee('guide-dashboard-stitch.css', false)
            ->assertSee('guide-trip-stitch.css', false)
            ->assertSeeInOrder(['id="trip-overview"', 'id="trip-itinerary"', 'id="passengers"', 'id="trip-status"', 'id="trip-incidents"'], false)
            ->assertSee('Lưu cập nhật chuyến đi')
            ->assertSee('aria-current="step"', false);
        if ($hasPassenger) {
            $view->assertSee('Test passenger')->assertSee('name="passenger_number"', false)->assertSee('14/11/2026 07:30');
        } else {
            $view->assertDontSee('name="passenger_number"', false);
        }
    }

    public static function passengerCases(): array
    {
        return [[true], [false]];
    }

    public function test_itinerary_displays_text_without_executing_html(): void
    {
        $itinerary = collect([(object) [
            'title' => 'Ngày 1: Đón khách',
            'description' => '<p>07:30 tập trung</p><p>08:00 khởi hành</p><script>alert("unsafe")</script>',
        ]]);
        $this->view('guide.blocks.lich-trinh', compact('itinerary'))
            ->assertSee('Ngày 1: Đón khách')
            ->assertSee('07:30 tập trung')
            ->assertSee('08:00 khởi hành')
            ->assertDontSee('<script>', false)
            ->assertDontSee('alert');
    }

    public function test_missing_itinerary_has_an_honest_empty_state(): void
    {
        $this->view('guide.blocks.lich-trinh')
            ->assertSee('Tour chưa có lịch trình chi tiết');
    }
}
