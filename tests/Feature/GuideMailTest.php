<?php

namespace Tests\Feature;

use App\Services\ThuTaiKhoanHuongDanVien;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class GuideMailTest extends TestCase
{
    public function test_smtp_acceptance_is_recorded_without_credentials(): void
    {
        config(['mail.default' => 'smtp']);
        $receipt = new class {
            public function getMessageId() { return 'test-message-id'; }
        };
        Mail::shouldReceive('mailer')->with('smtp')->once()->andReturnSelf();
        Mail::shouldReceive('send')->once()->andReturn($receipt);
        Log::shouldReceive('info')->once()->with('guide_mail_smtp_accepted', ['message_id' => 'test-message-id']);
        $this->assertTrue(app(ThuTaiKhoanHuongDanVien::class)->send('guide@example.test', 'guide', 'secret-test'));
    }

    public function test_cancelled_message_is_not_reported_as_sent(): void
    {
        config(['mail.default' => 'smtp']);
        Mail::shouldReceive('mailer')->once()->andReturnSelf();
        Mail::shouldReceive('send')->once()->andReturnNull();
        Log::shouldReceive('warning')->once()->with('guide_mail_not_sent', ['reason' => 'no_transport_receipt']);
        $this->assertFalse(app(ThuTaiKhoanHuongDanVien::class)->send('guide@example.test', 'guide', 'secret-test'));
    }

    public function test_exception_details_containing_password_are_not_logged(): void
    {
        config(['mail.default' => 'smtp']);
        Mail::shouldReceive('mailer')->once()->andReturnSelf();
        Mail::shouldReceive('send')->once()->andThrow(new \RuntimeException('secret-test', 535));
        Log::shouldReceive('warning')->once()->with('guide_mail_not_sent', [
            'reason' => 'send_exception', 'exception_type' => \RuntimeException::class, 'code' => 535,
        ]);
        $this->assertFalse(app(ThuTaiKhoanHuongDanVien::class)->send('guide@example.test', 'guide', 'secret-test'));
    }

    public function test_log_transport_cannot_receive_credentials(): void
    {
        config(['mail.default' => 'log']);
        Mail::shouldReceive('mailer')->never();
        Log::shouldReceive('warning')->once()->with('guide_mail_not_sent', ['reason' => 'smtp_not_configured']);
        $this->assertFalse(app(ThuTaiKhoanHuongDanVien::class)->send('guide@example.test', 'guide', 'secret-test'));
    }
}
