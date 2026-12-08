<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class GuideAccessTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:']);
        DB::purge('sqlite');
        \Illuminate\Support\Facades\Schema::create('tbl_admin', function (\Illuminate\Database\Schema\Blueprint $t) {
            $t->increments('adminid'); $t->string('username')->unique(); $t->string('password');
            $t->string('role')->default('guide'); $t->boolean('guideEnabled')->default(true);
            $t->string('email')->nullable(); $t->string('full_name')->nullable(); $t->string('avatar')->nullable();
            $t->text('description')->nullable(); $t->timestamps();
        });
        \Illuminate\Support\Facades\Schema::create('tbl_guide_assignments', function (\Illuminate\Database\Schema\Blueprint $t) {
            $t->increments('assignment_id'); $t->integer('guide_id'); $t->integer('tour_id');
            $t->integer('groupNumber')->default(1); $t->string('tour_status')->default('assigned');
        });
        DB::table('tbl_admin')->insert([
            ['username' => 'admin', 'password' => md5('admin123'), 'role' => 'admin'],
            ['username' => 'guide', 'password' => md5('guide123'), 'role' => 'guide'],
        ]);
        \Illuminate\Support\Facades\Schema::create('tbl_contact', function (\Illuminate\Database\Schema\Blueprint $t) {
            $t->increments('contactId'); $t->string('isReply')->default('n');
        });
    }
    public function test_capabilities_and_inactive_status_preserve_account_and_block_access(): void
    {
        (require database_path('migrations/2026_10_26_000001_add_guide_capabilities.php'))->up();
        $this->withAdminSession(['admin'=>'admin'])->put('/admin/guide-assignment/2', [
            'specialties'=>'Mountain tours', 'languages'=>'English fluent; Korean basic',
            'qualifications'=>'Guide certificate', 'phone'=>'0901234567', 'birthDate'=>'1995-03-12',
        ])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('tbl_admin', ['adminid'=>2,'specialties'=>'Mountain tours','languages'=>'English fluent; Korean basic']);
        $this->get('/admin/guides')->assertOk()->assertSee('Mountain tours')->assertViewHas('totalGuides',1);
        $this->post('/admin/guides/2/status', ['status'=>'inactive'])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('tbl_admin', ['adminid'=>2,'guideInactive'=>1,'guideEnabled'=>0]);
        $this->withSession(['guide'=>'guide','guide_id'=>2])->get('/guide/dashboard')->assertRedirect('/guide/login');
        $this->assertCount(0, app(\App\Models\admin\DuLieuPhanCongHuongDanVien::class)->getGuides());
        $this->get('/admin/guides?status=inactive')->assertOk()->assertSee('Mountain tours');
        $this->post('/admin/guides/2/status', ['status'=>'active'])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('tbl_admin', ['adminid'=>2,'guideInactive'=>0,'guideEnabled'=>1]);
        $this->put('/admin/guide-assignment/2', ['birthDate'=>'2999-01-01'])->assertSessionHasErrors('birthDate');
    }

    public function test_guide_login_page_is_accessible(): void
    {
        $response = $this->get('/guide/login');

        $response->assertStatus(200);
    }

    public function test_admin_directory_exposes_edit_drawer_and_assignment_link(): void
    {
        $this->withAdminSession(['admin' => 'admin'])->get('/admin/guides')
            ->assertOk()
            ->assertSee('guide-directory-table', false)
            ->assertSee('data-open-guide="guide-editor-2"', false)
            ->assertSee('id="guide-editor-2"', false)
            ->assertSee('name="_guide_editor_id"', false)
            ->assertSee('guide-directory-stitch.js', false);
    }

    public function test_guide_dashboard_requires_login(): void
    {
        $response = $this->get('/guide/dashboard');

        $response->assertRedirect('/guide/login');
    }

    public function test_demo_guide_account_can_login(): void
    {
        $response = $this->from('/guide/login')->post('/guide/login-account', [
            'username' => 'guide',
            'password' => 'guide123',
        ]);

        $response->assertRedirect('/guide/dashboard');
        $this->assertEquals('guide', session('guide'));
    }

    public function test_admin_can_create_guide_account(): void
    {
        session(['admin' => 'admin']);
        $username = 'guide_test_' . uniqid();

        $response = $this->from('/admin/guide-assignment')->post('/admin/add-guide', [
            'full_name' => 'Guide Test',
            'password' => 'guide123',
            'email' => $username . '@test.com',
        ]);

        $response->assertRedirect('/admin/guides');
        $this->assertDatabaseHas('tbl_admin', ['username' => 'test001']);
    }

    public function test_travel_guides_page_excludes_admin_account(): void
    {
        $response = $this->get('/travel-guides');

        $response->assertStatus(200);
        $response->assertDontSeeText('ADMIN');
    }

    public function test_generated_username_uses_last_name_and_skips_existing_suffixes(): void
    {
        DB::table('tbl_admin')->insert(['username'=>'tuong009', 'password'=>'hash', 'role'=>'admin']);
        $this->withSession(['admin'=>'admin']);
        foreach (['Nguyễn Văn Tường', '  Lê   Tường  '] as $name) {
            $this->post('/admin/add-guide', [
                'full_name'=>$name, 'username'=>'manual-name',
                'email'=>'guide@example.test', 'password'=>'guide123',
            ])->assertRedirect('/admin/guides');
        }
        $this->assertDatabaseHas('tbl_admin', ['username'=>'tuong010']);
        $this->assertDatabaseHas('tbl_admin', ['username'=>'tuong011']);
        $this->assertDatabaseMissing('tbl_admin', ['username'=>'manual-name']);
        $this->post('/guide/login-account', ['username'=>'tuong011', 'password'=>'guide123'])
            ->assertRedirect('/guide/dashboard');
    }

    public function test_generated_username_supports_vietnamese_d_and_more_than_999(): void
    {
        DB::table('tbl_admin')->insert(['username'=>'duc999', 'password'=>'hash', 'role'=>'guide']);
        $this->withSession(['admin'=>'admin'])->post('/admin/add-guide', [
            'full_name'=>'Trần Đức', 'email'=>'guide@example.test', 'password'=>'guide123',
        ])->assertRedirect('/admin/guides');
        $this->assertDatabaseHas('tbl_admin', ['username'=>'duc1000']);
        $this->postJson('/admin/add-guide', ['full_name'=>' ', 'email'=>'guide@example.test', 'password'=>'guide123'])
            ->assertUnprocessable()->assertJsonValidationErrors('full_name');
    }

    public function test_username_suggestion_requires_admin_and_does_not_create_account(): void
    {
        $this->get('/admin/guides/suggest-username?full_name=Duy')->assertRedirect('/admin/login');
        DB::table('tbl_admin')->insert(['username'=>'duy001','password'=>'hash','role'=>'guide']);
        $this->withSession(['admin'=>'admin'])->getJson('/admin/guides/suggest-username?'.http_build_query(['full_name'=>'Nguyễn Văn Duy']))
            ->assertOk()->assertJson(['username'=>'duy002']);
        $this->assertDatabaseMissing('tbl_admin', ['username'=>'duy002']);
    }

    public function test_admin_can_save_full_guide_profile_fields(): void
    {
        session(['admin' => 'admin']);
        $username = 'guide_profile_' . uniqid();

        $this->from('/admin/guide-assignment')->post('/admin/add-guide', [
            'username' => $username,
            'password' => 'guide123',
            'full_name' => 'Đậu Cao Thanh',
            'email' => $username . '@test.com',
            'description' => 'Hướng dẫn viên du lịch chuyên nghiệp.',
        ]);

        $this->assertDatabaseHas('tbl_admin', [
            'username' => 'thanh001',
            'full_name' => 'Đậu Cao Thanh',
            'email' => $username . '@test.com',
            'description' => 'Hướng dẫn viên du lịch chuyên nghiệp.',
        ]);
    }

    public function test_admin_can_delete_guide_account(): void
    {
        session(['admin' => 'admin']);
        $guideData = [
            'username' => 'guide_delete_' . uniqid(),
            'password' => md5('guide123'),
            'email' => 'deleteguide@test.com',
            'full_name' => 'Guide Delete',
            'description' => 'Guide test xóa',
        ];

        if (DB::getSchemaBuilder()->hasColumn('tbl_admin', 'role')) {
            $guideData['role'] = 'guide';
        }

        if (DB::getSchemaBuilder()->hasColumn('tbl_admin', 'created_at')) {
            $guideData['created_at'] = now();
        }

        if (DB::getSchemaBuilder()->hasColumn('tbl_admin', 'updated_at')) {
            $guideData['updated_at'] = now();
        }

        $guideId = DB::table('tbl_admin')->insertGetId($guideData);

        $response = $this->from('/admin/guide-assignment')->delete('/admin/guide-assignment/' . $guideId);

        $response->assertRedirect('/admin/guide-assignment');
        $this->assertDatabaseMissing('tbl_admin', ['adminId' => $guideId]);
    }

    public function test_admin_can_update_guide_account(): void
    {
        session(['admin' => 'admin']);
        $guideData = [
            'username' => 'guide_update_' . uniqid(),
            'password' => md5('guide123'),
            'email' => 'updateguide@test.com',
            'full_name' => 'Guide Old',
            'description' => 'Old description',
        ];

        if (DB::getSchemaBuilder()->hasColumn('tbl_admin', 'created_at')) {
            $guideData['created_at'] = now();
        }

        if (DB::getSchemaBuilder()->hasColumn('tbl_admin', 'updated_at')) {
            $guideData['updated_at'] = now();
        }

        $guideId = DB::table('tbl_admin')->insertGetId($guideData);

        $response = $this->from('/admin/guide-assignment')->put('/admin/guide-assignment/' . $guideId, [
            'username' => 'guide_update_new',
            'full_name' => 'Guide Updated',
            'email' => 'updatedguide@test.com',
            'description' => 'New guide description',
        ]);

        $response->assertRedirect('/admin/guide-assignment');
        $this->assertDatabaseHas('tbl_admin', ['adminId' => $guideId, 'full_name' => 'Guide Updated']);
    }

    public function test_locked_guide_cannot_login_or_keep_existing_session(): void
    {
        $id = DB::table('tbl_admin')->where('username', 'guide')->value('adminId');
        $this->withSession(['admin' => 'admin', 'guide' => 'guide', 'guide_id' => $id])->post('/admin/guides/'.$id.'/status', ['enabled' => 0])->assertRedirect();
        $this->get('/guide/dashboard')->assertRedirect('/guide/login')->assertSessionMissing('guide');
        $this->post('/guide/login-account', ['username' => 'guide', 'password' => 'guide123'])->assertRedirect('/guide/login');
        $this->assertCount(0, app(\App\Models\admin\DuLieuPhanCongHuongDanVien::class)->getGuides());
        $this->post('/admin/guides/'.$id.'/status', ['enabled' => 1])->assertRedirect();
        $this->post('/guide/login-account', ['username' => 'guide', 'password' => 'guide123'])->assertRedirect('/guide/dashboard');
    }

    public function test_guide_with_history_cannot_be_deleted_and_admin_is_protected(): void
    {
        $id = DB::table('tbl_admin')->where('username', 'guide')->value('adminId');
        DB::table('tbl_guide_assignments')->insert(['guide_id' => $id, 'tour_id' => 10]);
        $this->withSession(['admin' => 'admin'])->deleteJson('/admin/guide-assignment/'.$id)->assertUnprocessable();
        $this->assertDatabaseHas('tbl_admin', ['adminId' => $id]);
        $this->assertDatabaseCount('tbl_guide_assignments', 1);
        $adminId = DB::table('tbl_admin')->where('username', 'admin')->value('adminId');
        $this->deleteJson('/admin/guide-assignment/'.$adminId)->assertNotFound();
        $this->postJson('/admin/guides/'.$adminId.'/status', ['enabled' => 0])->assertNotFound();
    }

    public function test_management_search_filters_and_paginates_without_admin_accounts(): void
    {
        for ($i = 0; $i < 20; $i++) DB::table('tbl_admin')->insert(['username' => 'sample_'.$i, 'password' => 'hash', 'role' => 'guide', 'full_name' => 'Guide '.$i]);
        $this->withSession(['admin' => 'admin'])->get('/admin/guides?q=sample_')->assertOk()->assertViewHas('guides', fn ($rows) => $rows->count() === 15 && $rows->total() === 20);
        $this->get('/admin/guides?q=sample_19')->assertOk()->assertSee('sample_19')->assertDontSee('sample_18');
        $this->get('/admin/guides?status=locked')->assertOk()->assertViewHas('guides', fn ($rows) => $rows->total() === 0);
    }

    public function test_locked_guide_cannot_receive_assignment_even_with_direct_request(): void
    {
        $id = DB::table('tbl_admin')->where('username', 'guide')->value('adminId');
        DB::table('tbl_admin')->where('adminId', $id)->update(['guideEnabled' => false]);
        $this->expectException(\Illuminate\Validation\ValidationException::class);
        app(\App\Models\admin\DuLieuPhanCongHuongDanVien::class)->assignTour(['guide_id' => $id, 'tour_id' => 1, 'groupNumber' => 1]);
    }

    public function test_legacy_database_without_role_supports_management_and_login(): void
    {
        DB::statement('ALTER TABLE tbl_admin DROP COLUMN role');
        $this->withSession(['admin'=>'admin'])->get('/admin/guides')->assertRedirect(route('admin.login'))->assertSessionMissing('admin');
        (require database_path('migrations/2026_10_30_000004_add_explicit_account_roles.php'))->up();
        $this->withSession(['admin' => 'admin'])->get('/admin/guides')->assertOk()->assertViewHas('guides', fn ($rows) => $rows->total() === 1);
        $id = DB::table('tbl_admin')->where('username', 'guide')->value('adminId');
        $this->post('/guide/login-account', ['username' => 'guide', 'password' => 'guide123'])->assertRedirect('/guide/dashboard')->assertSessionHas('guide_id', $id);
        $this->post('/admin/guides/'.$id.'/status', ['enabled' => 0])->assertRedirect();
        $this->post('/guide/login-account', ['username' => 'guide', 'password' => 'guide123'])->assertRedirect('/guide/login');
    }

    public function test_management_requires_admin_session(): void
    {
        $this->get('/admin/guides')->assertRedirect('/admin/login');
        $this->post('/admin/guides/2/status', ['enabled' => 0])->assertRedirect('/admin/login');
        $this->assertDatabaseHas('tbl_admin', ['username' => 'guide', 'guideEnabled' => true]);
    }

    public function test_new_account_email_success_and_failure_do_not_duplicate_or_expose_password(): void
    {
        $this->mock(\App\Services\ThuTaiKhoanHuongDanVien::class, function ($mock) {
            $mock->shouldReceive('send')->once()->with('guide@example.test','guide001','test-pass')->andReturn(true);
            $mock->shouldReceive('send')->once()->with('other@example.test','other001','test-pass')->andReturn(false);
        });
        $this->withSession(['admin'=>'admin'])->post('/admin/add-guide', ['full_name'=>'Email Guide','email'=>'guide@example.test','password'=>'test-pass'])
            ->assertRedirect('/admin/guides')->assertSessionHas('guide_account_mail_sent', true);
        $this->post('/admin/add-guide', ['full_name'=>'Guide Other','email'=>'other@example.test','password'=>'test-pass'])
            ->assertRedirect('/admin/guides')->assertSessionHas('guide_account_mail_sent', false)->assertSessionMissing('_old_input.password');
        $this->assertTrue(\Illuminate\Support\Facades\Hash::check('test-pass',DB::table('tbl_admin')->where('username','other001')->value('password')));
        $this->assertSame(1, DB::table('tbl_admin')->where('username','other001')->count());
    }

    public function test_credential_mail_never_uses_log_transport(): void
    {
        config(['mail.default'=>'log']);
        \Illuminate\Support\Facades\Mail::shouldReceive('mailer')->never();
        $this->assertFalse(app(\App\Services\ThuTaiKhoanHuongDanVien::class)->send('guide@example.test','sample','test-pass'));
    }

    public function test_short_password_and_invalid_avatar_are_rejected(): void
    {
        $this->withSession(['admin'=>'admin'])->postJson('/admin/add-guide', ['username'=>'short_password','password'=>'12345'])
            ->assertUnprocessable()->assertJsonValidationErrors('password');
        $id = DB::table('tbl_admin')->where('username','guide')->value('adminId');
        $this->putJson('/admin/guide-assignment/'.$id, ['avatar'=>\Illuminate\Http\UploadedFile::fake()->create('invalid.php', 1, 'text/plain')])
            ->assertUnprocessable()->assertJsonValidationErrors('avatar');
    }

    public function test_passenger_attendance_alone_protects_account_and_unused_filter(): void
    {
        (require database_path('migrations/2026_10_13_000001_create_guide_passenger_attendance.php'))->up();
        $id = DB::table('tbl_admin')->where('username','guide')->value('adminId');
        DB::table('tbl_guide_passenger_attendance')->insert(['guide_id'=>$id,'bookingId'=>10,'passengerNumber'=>1,'status'=>'present']);
        $this->withSession(['admin'=>'admin'])->deleteJson('/admin/guide-assignment/'.$id)->assertUnprocessable();
        $this->get('/admin/guides?history=unused')->assertOk()->assertViewHas('guides', fn ($rows) => $rows->total() === 0);
        $this->get('/admin/guides')->assertOk()->assertViewHas('guides', fn ($rows) => $rows->first()->hasGuestHistory);
    }
}
