<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Tests\TestCase;

class AdminShellLayoutTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Schema::create('tbl_contact', function (Blueprint $table) {
            $table->increments('contactId');
            $table->string('isReply');
            $table->string('fullName');
            $table->string('message');
        });
    }

    public function test_shell_keeps_navigation_and_empty_states_without_demo_data(): void
    {
        $this->view('admin.blocks.thanh-ben', ['title' => 'Tổng quan'])
            ->assertSee('admin-shell-sidebar', false)
            ->assertSee('shell-toggle', false)
            ->assertSee('shell-close', false)
            ->assertSee('data-admin-avatar', false)
            ->assertSee('Giao dịch')
            ->assertSee('Không có liên hệ chưa đọc.')
            ->assertSee('Chưa có thông báo.')
            ->assertSee(route('admin.tours'), false)
            ->assertSee(route('admin.departures'), false)
            ->assertSee(route('admin.guide-assignment'), false)
            ->assertSee(route('admin.guides'), false)
            ->assertSee(route('admin.booking'), false)
            ->assertSee(route('admin.sepay'), false)
            ->assertSee(route('admin.private-tours.index'), false)
            ->assertSee(route('admin.logout'), false)
            ->assertDontSee('class="shell-badge"', false)
            ->assertDontSee('transfer-reviews')
            ->assertDontSee('id="menu_toggle"', false)
            ->assertDontSee('superadmin@travela.vn');
    }

    public function test_notification_preview_is_escaped_and_reads_are_scoped_to_current_admin(): void
    {
        (require database_path('migrations/2026_10_09_000001_create_admin_notifications.php'))->up();
        session(['admin' => 'staff']);
        $notificationId = DB::table('tbl_admin_notifications')->insertGetId([
            'bookingId' => 118,
            'title' => '<script>unsafe</script>',
            'message' => 'Khách cập nhật thông tin',
            'created_at' => '2026-11-15 09:00:00',
        ]);
        DB::table('tbl_admin_notification_reads')->insert([
            'notificationId' => $notificationId,
            'adminUsername' => 'someone-else',
            'readAt' => now(),
        ]);
        $this->view('admin.blocks.thanh-ben')
            ->assertSee('1 chưa đọc')
            ->assertSee('is-unread', false)
            ->assertSee('method="post"', false)
            ->assertSee('name="_token"', false)
            ->assertSee(route('admin.notifications.open', $notificationId), false)
            ->assertSee('&lt;script&gt;unsafe&lt;/script&gt;', false)
            ->assertDontSee('<script>unsafe</script>', false);
        $this->assertDatabaseMissing('tbl_admin_notification_reads', [
            'notificationId' => $notificationId,
            'adminUsername' => 'staff',
        ]);
        DB::table('tbl_admin_notification_reads')->insert([
            'notificationId' => $notificationId,
            'adminUsername' => 'staff',
            'readAt' => now(),
        ]);
        $this->view('admin.blocks.thanh-ben')
            ->assertSee('0 chưa đọc')
            ->assertSee('Đã đọc')
            ->assertDontSee('class="shell-badge"', false);
    }
}
