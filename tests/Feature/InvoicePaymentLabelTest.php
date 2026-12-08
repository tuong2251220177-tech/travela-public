<?php

namespace Tests\Feature;

use Tests\TestCase;

class InvoicePaymentLabelTest extends TestCase
{
    private function renderInvoice(string $method, string $status = 'y', string $bookingStatus = 'y'): string
    {
        return view('admin.emails.hoa-don', ['invoice_booking' => (object) [
            'fullName' => 'Khách thử nghiệm', 'title' => 'Tour thử nghiệm',
            'bookingDate' => '2026-12-04', 'address' => '', 'phoneNumber' => '',
            'email' => 'guest@example.test', 'checkoutId' => 1, 'transactionId' => '',
            'paymentDate' => '2026-12-04', 'userId' => 1, 'numAdults' => 1,
            'numChildren' => 0, 'priceAdult' => 10000, 'priceChild' => 0,
            'destination' => 'Đà Nẵng', 'paymentMethod' => $method,
            'paymentStatus' => $status, 'bookingStatus' => $bookingStatus,
            'totalPrice' => 10000, 'amount' => 10000, 'startDate' => '2026-12-19',
        ]])->render();
    }

    public function test_bank_transfer_label_preserves_original_invoice_content(): void
    {
        $html = $this->renderInvoice('bank-transfer');
        $this->assertStringContainsString('Chuyển khoản ngân hàng / VietQR', $html);
        $this->assertStringContainsString('color: red; font-weight: bold;">Chuyển khoản ngân hàng / VietQR', $html);
        $this->assertStringNotContainsString('Thanh toán tại văn phòng', $html);
        $this->assertStringContainsString('Vui lòng hoàn tất thanh toán', $html);
        $this->assertStringContainsString('Số tiền phải trả trước 19-12-2026', $html);
        $this->assertStringNotContainsString('Bạn không cần thanh toán thêm', $html);
    }

    public function test_only_explicit_office_payment_uses_office_label(): void
    {
        $this->assertStringContainsString('Thanh toán tại văn phòng', $this->renderInvoice('office-payment', 'n', 'p'));
        $this->assertStringContainsString('Chưa xác định phương thức thanh toán', $this->renderInvoice('unknown'));
        $this->assertStringContainsString('Thanh toán tại Momo', $this->renderInvoice('momo-payment'));
        $this->assertStringContainsString('Thanh toán tại Paypal', $this->renderInvoice('paypal-payment'));
        $this->assertStringContainsString('Tiền mặt', $this->renderInvoice('cash'));
    }

}
