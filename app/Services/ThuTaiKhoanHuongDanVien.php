<?php
namespace App\Services;

use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Log;

class ThuTaiKhoanHuongDanVien
{
    public function send(string $email, string $username, string $password): bool
    {
        // Never put a credential email into log/array/failover transports or a queue.
        $mailer = config('mail.default');
        if (config("mail.mailers.$mailer.transport") !== 'smtp') {
            Log::warning('guide_mail_not_sent', ['reason' => 'smtp_not_configured']);
            return false;
        }
        try {
            $sent = Mail::mailer($mailer)->send('admin.emails.tai-khoan-huong-dan-vien', [
                'username' => $username, 'initialPassword' => $password,
                'loginUrl' => rtrim(config('app.url'), '/') . '/guide/login',
            ], function ($message) use ($email) {
                $message->to($email)->subject('Travela — Tài khoản hướng dẫn viên');
            });
            if ($sent === null) {
                Log::warning('guide_mail_not_sent', ['reason' => 'no_transport_receipt']);
                return false;
            }
            // SMTP acceptance is not proof of inbox delivery; later bounces go to the sender.
            Log::info('guide_mail_smtp_accepted', ['message_id' => $sent->getMessageId()]);
            return true;
        } catch (\Throwable $exception) {
            // Never log the exception object, message or trace: these can contain credentials.
            Log::warning('guide_mail_not_sent', [
                'reason' => 'send_exception',
                'exception_type' => get_class($exception),
                'code' => (int) $exception->getCode(),
            ]);
            return false;
        }
    }
}
