<?php

namespace Tests\Feature;

use Illuminate\Pagination\LengthAwarePaginator;
use Tests\TestCase;

class AdminNotificationLayoutTest extends TestCase
{
    public function test_notification_cards_escape_content_and_keep_post_actions(): void
    {
        $items = collect([
            (object) ['id' => 1, 'bookingId' => 1024, 'readAt' => null, 'title' => '<script>bad</script>', 'message' => 'Khách cập nhật thông tin', 'created_at' => '2026-11-15 09:30:00'],
            (object) ['id' => 2, 'bookingId' => 1018, 'readAt' => '2026-11-15', 'title' => 'Thông tin hành khách', 'message' => 'Nội dung đã đọc', 'created_at' => '2026-11-14 16:20:00'],
        ]);
        $notifications = new LengthAwarePaginator($items, 30, 15, 1, ['path' => '/admin/notifications']);
        $this->view('admin.partials.notification-list', compact('notifications'))
            ->assertSee('is-unread', false)->assertSee('is-read', false)
            ->assertSee('Chưa đọc')->assertSee('Đã đọc')
            ->assertSee('method="post"', false)
            ->assertSee(route('admin.notifications.open', 1), false)
            ->assertSee('Mở đơn #1024')
            ->assertSee('15/11/2026 · 09:30')
            ->assertSee('Trang 1 / 2')->assertSee('aria-disabled="true"', false)
            ->assertDontSee('<script>bad</script>', false)
            ->assertDontSee('Chưa có thông báo');
    }

    public function test_empty_list_does_not_show_sample_notifications_or_pagination(): void
    {
        $notifications = new LengthAwarePaginator([], 0, 15);
        $this->view('admin.partials.notification-list', compact('notifications'))
            ->assertSee('Chưa có thông báo')->assertSee('Về Tổng quan')
            ->assertDontSee('Mở đơn')->assertDontSee('Phân trang thông báo');
    }
}
