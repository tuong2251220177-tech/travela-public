<?php

namespace Tests\Feature;

use Tests\TestCase;

class AdminDashboardLayoutTest extends TestCase
{
    public function test_overview_uses_real_totals_and_keeps_financial_scope_explicit(): void
    {
        $revenue = array_fill(0, 12, 0);
        $revenue[2] = 125000;
        $this->view('admin.partials.dashboard-overview', [
            'summary' => ['tourWorking' => 2, 'totalAmount' => 125000, 'countBooking' => 4, 'userCount' => 6],
            'revenue' => $revenue,
            'tasks' => ['counts' => ['payment' => 2, 'pickup' => 1, 'cancel' => 0, 'refund' => 1]],
        ])->assertSee('125.000')
            ->assertSee('Tiền đã thu theo tháng')
            ->assertSee('Mọi thời gian · chưa trừ hoàn tiền')
            ->assertSee('Không gồm tiền thử nghiệm và tiền dư SePay.')
            ->assertSee('Tháng 3: 125.000 đồng')
            ->assertSee('dashboard-chart-values', false)
            ->assertSee('has-receipts', false)
            ->assertSee('Tháng không có khoản thu không hiển thị cột.')
            ->assertSee(route('admin.dashboard', ['task' => 'refund']), false)
            ->assertDontSee('Chưa ghi nhận khoản thu thực tế trong năm.');
    }

    public function test_empty_receipts_render_without_inventing_revenue(): void
    {
        $this->view('admin.partials.dashboard-overview', [
            'summary' => ['tourWorking' => 0, 'totalAmount' => 0, 'countBooking' => 0, 'userCount' => 0],
            'revenue' => array_fill(0, 12, 0),
            'tasks' => ['counts' => ['payment' => 0, 'pickup' => 0, 'cancel' => 0, 'refund' => 0]],
        ])->assertSee('Chưa ghi nhận khoản thu thực tế trong năm.')
            ->assertSee('height:0%', false)
            ->assertSee('no-receipts', false)
            ->assertDontSee('has-receipts', false)
            ->assertDontSee('NaN')
            ->assertDontSee('1.485.000.000');
    }
}
