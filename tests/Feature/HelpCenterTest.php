<?php

namespace Tests\Feature;

use Tests\TestCase;

class HelpCenterTest extends TestCase
{
    public function test_help_center_preserves_topics_links_and_payment_warnings(): void
    {
        $response = $this->get('/huong-dan')->assertOk();
        foreach (['dat-tour', 'thanh-toan', 'huy-doi', 'du-lieu', 'cau-hoi', 'tour-rieng'] as $anchor) {
            $response->assertSee('id="'.$anchor.'"', false);
        }
        $response->assertSee('Trung tâm hỗ trợ Travela')
            ->assertSee('id="help-query"', false)
            ->assertSee('id="help-empty" hidden', false)
            ->assertSee(route('private-tours.index'), false)
            ->assertSee(route('account.security.request'), false)
            ->assertSee('Website không tự chuyển tiền hoàn lại.')
            ->assertSee('Không chuyển thêm tiền chỉ vì ảnh chưa được duyệt.')
            ->assertDontSee('1900 8866');
    }
}
