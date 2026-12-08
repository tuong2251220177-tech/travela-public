<?php

namespace Tests\Feature;

use Tests\TestCase;

class RecoveryLayoutTest extends TestCase
{
    public function test_request_page_preserves_both_recovery_actions(): void
    {
        $this->get('/account-help')->assertOk()
            ->assertSee('Khôi phục tài khoản')
            ->assertSee('name="purpose" value="reset"', false)
            ->assertSee('name="purpose" value="verify"', false)
            ->assertSee('name="email"', false)
            ->assertSee('name="_token"', false)
            ->assertSee(route('account.security.send'), false)
            ->assertSee(route('login'), false)
            ->assertDontSee('hotro@travela.vn');
    }

    public function test_token_pages_render_correct_confirmation_forms(): void
    {
        $this->get('/account-security/reset/test-token')->assertOk()
            ->assertSee('Đặt lại mật khẩu')
            ->assertSee('name="password_confirmation"', false)
            ->assertSee('autocomplete="new-password"', false)
            ->assertDontSee('name="email"', false);
        $this->get('/account-security/verify/test-token')->assertOk()
            ->assertSee('Xác minh email')
            ->assertSee('name="_token"', false)
            ->assertDontSee('name="password"', false);
    }
}
