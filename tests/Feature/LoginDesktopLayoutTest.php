<?php

namespace Tests\Feature;

use Tests\TestCase;

class LoginDesktopLayoutTest extends TestCase
{
    public function test_login_preserves_authentication_and_registration_fields(): void
    {
        config(['account.email_verification' => false]);
        $response = $this->get('/login')->assertOk();
        $response->assertSee('Đăng nhập tài khoản')
            ->assertSee('login-stitch.css')
            ->assertSee(route('login-google'), false)
            ->assertSee(route('contact'), false)
            ->assertSee('name="username_login"', false)
            ->assertSee('name="password_login"', false)
            ->assertSee('name="fullName"', false)
            ->assertSee('name="email_register"', false)
            ->assertSee('name="password_register"', false)
            ->assertSee('name="re_pass"', false)
            ->assertSee('autocomplete="current-password"', false)
            ->assertSee('id="register-panel"', false)
            ->assertDontSee('name="remember"', false)
            ->assertDontSee('custom-js.js');
        $this->assertSame(2, substr_count($response->getContent(), 'name="_token"'));
    }

    public function test_login_shows_account_recovery_when_enabled(): void
    {
        config(['account.email_verification' => true]);
        $this->get('/login')->assertOk()
            ->assertSee(route('account.security.request'), false)
            ->assertSee('Quên mật khẩu / Xác minh email?');
    }
}
