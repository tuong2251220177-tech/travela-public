<?php

namespace Tests\Feature;

use Illuminate\Pagination\LengthAwarePaginator;
use Tests\TestCase;

class BookingHistoryLayoutTest extends TestCase
{
    private function renderHistory(string $status, bool $reviewing = false, string $paymentStatus = 'n', int $paid = 0): string
    {
        $tour = (object) [
            'bookingId' => 118, 'bookingStatus' => $status, 'amountPaid' => $paid,
            'totalPrice' => 1000000, 'transferReportedAt' => null, 'cancelStatus' => null,
            'paymentStatus' => $paymentStatus, 'images' => collect(), 'time' => '3 ngày 2 đêm',
            'title' => 'Hành trình Việt Nam', 'bookingDate' => '2026-11-08',
            'destination' => 'Quy Nhơn', 'startDate' => '2026-12-19', 'endDate' => '2026-12-21',
            'numAdults' => 1, 'numChildren' => 0,
        ];
        return view('clients.tour-cua-toi', [
            'title' => 'Tour đã đặt', 'status' => 'all', 'period' => 'all',
            'search' => '', 'sort' => 'newest', 'tourCounts' => ['all' => 1],
            'myTours' => new LengthAwarePaginator([$tour], 1, 6),
            'bankReviews' => $reviewing ? collect([118 => collect(['review'])]) : collect(),
            'errors' => new \Illuminate\Support\ViewErrorBag(),
        ])->render();
    }

    public function test_pending_order_has_payment_guidance(): void
    {
        $html = $this->renderHistory('p');
        $this->assertStringContainsString('Hướng dẫn thanh toán ↗', $html);
        $this->assertStringContainsString('history-card', $html);
        $this->assertStringContainsString('Những hành trình của bạn', $html);
        $this->assertStringContainsString('Đã thanh toán:', $html);
        $this->assertSame(1, substr_count($html, '<footer class="site-footer">'));
    }

    public function test_payment_badges_have_distinct_states(): void
    {
        $this->assertStringContainsString('data-payment-state="unpaid"', $this->renderHistory('p'));
        $this->assertStringContainsString('data-payment-state="partial"', $this->renderHistory('y', false, 'n', 200000));
        $this->assertStringContainsString('data-payment-state="paid"', $this->renderHistory('y', false, 'y', 1000000));
        $this->assertStringContainsString('data-payment-state="reviewing"', $this->renderHistory('b', true, 'n', 200000));
    }

    public function test_reviewing_and_closed_orders_do_not_prompt_payment(): void
    {
        $this->assertStringNotContainsString('Hướng dẫn thanh toán ↗', $this->renderHistory('p', true));
        $this->assertStringContainsString('Theo dõi thanh toán', $this->renderHistory('p', true));
        foreach (['c', 'f'] as $status) {
            $this->assertStringNotContainsString('Hướng dẫn thanh toán ↗', $this->renderHistory($status));
            $this->assertStringContainsString('data-status="' . $status . '"', $this->renderHistory($status));
        }
    }
}
