<?php

namespace Tests\Feature;

use Illuminate\Support\ViewErrorBag;
use Tests\TestCase;

class AdminLoginLayoutTest extends TestCase
{
    public function test_login_layout_keeps_form_contract_without_demo_content(): void
    {
        $this->view('admin.dang-nhap', ['errors' => new ViewErrorBag()])
            ->assertSee('Chào mừng trở lại')
            ->assertSee(route('admin.login-account'), false)
            ->assertSee('method="POST"', false)
            ->assertSee('name="_token"', false)
            ->assertSee('autocomplete="username"', false)
            ->assertSee('class="fa fa-user"', false)
            ->assertDontSee('fa-user-o')
            ->assertSee('autocomplete="current-password"', false)
            ->assertSee('Hiện mật khẩu')
            ->assertDontSee('BẢO MẬT CẤP DOANH NGHIỆP')
            ->assertDontSee('Minh họa các trạng thái')
            ->assertDontSee('custom-js.js');
    }

    public function test_login_failure_is_visible_without_echoing_password(): void
    {
        session()->flash('login_error', 'Tên đăng nhập hoặc mật khẩu không chính xác.');
        session()->flashInput(['username' => '<admin>', 'password' => 'never-show-this']);
        request()->setLaravelSession(session()->driver());
        $this->view('admin.dang-nhap', ['errors' => new ViewErrorBag()])
            ->assertSee('Tên đăng nhập hoặc mật khẩu không chính xác.')
            ->assertSee('role="alert"', false)
            ->assertSee('&lt;admin&gt;', false)
            ->assertDontSee('never-show-this');
    }
}
