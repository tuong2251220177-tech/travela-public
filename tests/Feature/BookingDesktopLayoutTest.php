<?php

namespace Tests\Feature;

use Tests\TestCase;

class BookingDesktopLayoutTest extends TestCase
{
    public function test_payment_and_summary_remain_inside_the_same_booking_form(): void
    {
        $tour = (object) [
            'tourId' => 30, 'title' => 'Tour kiểm tra giao diện', 'maxGuests' => 30,
            'priceAdult' => 1000000, 'priceChild' => 500000, 'images' => [],
            'startDate' => '2030-12-19', 'endDate' => '2030-12-21',
            'pickupPoint' => 'Điểm tập trung',
        ];
        $html = view('clients.dat-tour', [
            'title' => 'Đặt tour', 'tour' => $tour, 'bookingContact' => null,
            'suggestedCoupons' => collect(), 'transportOptions' => collect(),
            'errors' => new \Illuminate\Support\ViewErrorBag(),
        ])->render();
        $document = new \DOMDocument();
        $previous = libxml_use_internal_errors(true);
        $document->loadHTML('<?xml encoding="utf-8" ?>' . $html);
        libxml_clear_errors();
        libxml_use_internal_errors($previous);
        $xpath = new \DOMXPath($document);
        $form = '//form[contains(@class, "booking-container")]';
        $this->assertSame(1, $xpath->query($form)->length);
        $this->assertSame(1, $xpath->query($form . '//section[contains(@class, "checkout-payment")]//button[@type="submit"]')->length);
        $this->assertSame(2, $xpath->query($form . '//section[contains(@class, "checkout-payment")]//input[@name="payment"]')->length);
        $this->assertSame(1, $xpath->query($form . '//div[@class="booking-summary"]//input[@name="tourId"]')->length);
        $this->assertSame(1, $xpath->query($form . '//input[@name="bookingToken"]')->length);
        $this->assertStringContainsString('Đặt cọc 20%', $html);
        $this->assertStringContainsString('booking-stitch.css', $html);
    }
}
