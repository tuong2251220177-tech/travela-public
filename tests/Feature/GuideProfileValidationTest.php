<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class GuideProfileValidationTest extends GuideAccessTest
{
    public function test_profile_updates_on_legacy_schema_without_phone_or_timestamps(): void
    {
        Schema::table('tbl_admin', function ($table) {
            $table->dropColumn(['created_at', 'updated_at']);
            $table->string('address')->nullable();
        });
        $this->withSession(['guide'=>'guide', 'guide_id'=>2]);
        $this->post('/guide/profile', ['full_name'=>'Updated name', 'email'=>'guide@example.com', 'address'=>'Test'])
            ->assertRedirect('/guide/profile')->assertSessionHasNoErrors();
        $this->assertDatabaseHas('tbl_admin', ['username'=>'guide','full_name'=>'Updated name']);
        $this->get('/guide/profile')->assertOk()->assertSee('Updated name')->assertDontSee('name="phone"', false);
        $this->post('/guide/profile', ['full_name'=>'Other name','email'=>'guide@example.com','phone'=>'0901234567'])
            ->assertSessionHasErrors('phone');
        $this->assertDatabaseHas('tbl_admin', ['username'=>'guide','full_name'=>'Updated name']);
    }

    public function test_password_requires_current_password_and_confirmation_and_changes_only_self(): void
    {
        $this->withSession(['guide' => 'guide', 'guide_id' => 2]);
        $payload = ['current_password'=>'wrong', 'password'=>'new-password-123', 'password_confirmation'=>'new-password-123'];
        $this->post('/guide/password', $payload)->assertSessionHasErrors('current_password');
        $payload['current_password'] = 'guide123';
        $payload['password_confirmation'] = 'different';
        $this->post('/guide/password', $payload)->assertSessionHasErrors('password');
        $this->assertSame(md5('guide123'), DB::table('tbl_admin')->where('username','guide')->value('password'));
        $payload['password_confirmation'] = $payload['password'];
        $this->post('/guide/password', $payload)->assertRedirect('/guide/profile')->assertSessionHas('guide_success');
        $this->assertTrue(\Illuminate\Support\Facades\Hash::check($payload['password'], DB::table('tbl_admin')->where('username','guide')->value('password')));
        $this->assertSame(md5('admin123'), DB::table('tbl_admin')->where('username','admin')->value('password'));
        $this->assertArrayNotHasKey('password', session()->getOldInput());
    }

    public function test_invalid_login_arrays_return_validation_and_render_safely(): void
    {
        $this->from('/guide/login')->post('/guide/login-account', [
            'username' => ['bad'], 'password' => ['bad'],
        ])->assertSessionHasErrors(['username', 'password']);
        $this->get('/guide/login')->assertOk();
        $this->assertNull(session('guide'));
    }

    public function test_profile_rejects_invalid_data_without_writing_and_renders_old_values(): void
    {
        $this->withSession(['guide' => 'guide', 'guide_id' => 2])
            ->from('/guide/profile')->post('/guide/profile', [
                'full_name' => 'Saved input', 'email' => 'invalid',
                'phone' => ['bad'], 'address' => str_repeat('x', 256),
            ])->assertSessionHasErrors(['email', 'phone', 'address']);
        $this->assertNull(DB::table('tbl_admin')->where('username', 'guide')->value('full_name'));
        $this->get('/guide/profile')->assertOk()->assertSee('Saved input');
    }

    public function test_profile_updates_only_current_guide_and_ignores_privileged_fields(): void
    {
        Schema::table('tbl_admin', function ($table) {
            $table->string('phone')->nullable();
            $table->string('address')->nullable();
        });
        $this->withSession(['guide' => 'guide', 'guide_id' => 2])
            ->post('/guide/profile', [
                'full_name' => 'Guide Name', 'email' => 'guide@example.com',
                'phone' => '0901234567', 'address' => 'Test address',
                'username' => 'admin', 'role' => 'admin', 'guideEnabled' => false,
            ])->assertRedirect('/guide/profile')->assertSessionHasNoErrors();
        $this->assertDatabaseHas('tbl_admin', [
            'username' => 'guide', 'role' => 'guide', 'guideEnabled' => true,
            'full_name' => 'Guide Name', 'email' => 'guide@example.com',
        ]);
        $this->assertNull(DB::table('tbl_admin')->where('username', 'admin')->value('full_name'));
    }
}
