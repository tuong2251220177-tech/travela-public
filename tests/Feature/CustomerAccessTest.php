<?php
namespace Tests\Feature;

use Tests\TestCase;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\{DB, Schema, Hash};
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\User;

class CustomerAccessTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        // Assert flash messages before the notification renderer consumes them.
        $this->withoutMiddleware(\Flasher\Laravel\Middleware\SessionMiddleware::class);
        Schema::create('tbl_users', function (Blueprint $t) {
            $t->increments('userId'); $t->string('userName')->unique();
            $t->string('passWord'); $t->string('email')->unique();
            $t->string('status')->default('a');
            $t->string('fullName')->nullable(); $t->string('avatar')->nullable();
            $t->string('isActive')->default('y'); $t->date('createdDate')->nullable(); $t->date('updatedDate')->nullable();
        });
        DB::table('tbl_users')->insert(['userId'=>10, 'userName'=>'customer', 'email'=>'customer@example.com', 'passWord'=>Hash::make('secret123')]);
        (require database_path('migrations/2026_11_04_000001_add_google_id_to_users.php'))->up();
    }

    public function test_blocked_and_deleted_accounts_cannot_login_or_keep_a_session(): void
    {
        foreach (['b', 'd'] as $status) {
            DB::table('tbl_users')->update(['status'=>$status]);
            $this->postJson('/login', ['username'=>'customer','password'=>'secret123'])
                ->assertJson(['success'=>false])->assertSessionMissing('userId');
            $this->withSession(['username'=>'customer','userId'=>10])->postJson('/change-password-profile', [])
                ->assertForbidden()->assertSessionMissing('username')->assertSessionMissing('userId');
            $this->assertTrue(Hash::check('secret123', DB::table('tbl_users')->value('passWord')));
        }
    }

    private function google(string $id = 'google-10', string $email = 'google@example.com'): void
    {
        $user = (new User)->map(['id'=>$id,'email'=>$email,'name'=>'Google Customer']);
        Socialite::shouldReceive('driver')->with('google')->once()->andReturnSelf();
        Socialite::shouldReceive('user')->once()->andReturn($user);
    }

    public function test_removed_customer_session_is_revoked_and_guests_cannot_edit_profile(): void
    {
        DB::table('tbl_users')->delete();
        $this->withSession(['username'=>'customer','userId'=>10])->get('/user-profile')
            ->assertRedirect(route('login'))->assertSessionMissing('userId');
        $this->post('/change-avatar-profile', [])->assertRedirect(route('login'));
        $this->post('/change-password-profile', [])->assertRedirect(route('login'));
    }

    public function test_active_customer_can_login_normally(): void
    {
        $this->postJson('/login', ['username'=>'customer','password'=>'secret123'])
            ->assertJson(['success'=>true])->assertSessionHas('userId', 10);
    }

    public function test_admin_user_directory_filters_and_drawers_are_read_only(): void
    {
        Schema::create('tbl_contact', function (Blueprint $table) {
            $table->increments('contactId'); $table->string('isReply')->default('n');
        });
        Schema::table('tbl_users', function (Blueprint $table) {
            $table->string('phoneNumber')->nullable();
        });
        DB::table('tbl_users')->where('userId',10)->update(['fullName'=>'<script>alert(1)</script>', 'phoneNumber'=>'0901234567']);
        DB::table('tbl_users')->insert(['userName'=>'blocked', 'email'=>'blocked@example.com', 'passWord'=>'secret-hash', 'status'=>'b']);
        $this->get('/admin/users')->assertRedirect(route('admin.login'));
        $response = $this->withAdminSession(['admin'=>'admin'])->get('/admin/users?status=active');
        $response->assertOk()->assertSee('customer@example.com')->assertDontSee('blocked@example.com')
            ->assertSee('&lt;script&gt;alert(1)&lt;/script&gt;', false)->assertDontSee('<script>alert(1)</script>', false)
            ->assertSee('users-confirm', false)->assertDontSee('secret-hash');
        $this->assertSame(1, $response->viewData('users')->total());
        $this->assertEquals(2, $response->viewData('counts')->sum());
        $this->get('/admin/users?q=0901234567')->assertOk()->assertSee('customer@example.com')->assertDontSee('blocked@example.com');
        $this->get('/admin/users?status=blocked')->assertOk()->assertSee('Mở khóa tài khoản');
        $this->assertSame('a', DB::table('tbl_users')->where('userId',10)->value('status'));
    }

    public function test_google_creates_account_and_replaces_stale_customer_session(): void
    {
        $this->google();
        $this->withSession(['username'=>'customer','userId'=>10,'avatar'=>'old.png'])
            ->get('/auth/google/callback')->assertRedirect('/');
        $new = DB::table('tbl_users')->where('google_id','google-10')->first();
        $this->assertSame($new->userId, session('userId'));
        $this->assertSame($new->userName, session('username'));
        $this->assertSame('user_avatar.svg', session('avatar'));
        $this->google();
        $this->get('/auth/google/callback')->assertRedirect('/');
        $this->assertSame(2, DB::table('tbl_users')->count());
    }

    public function test_google_does_not_link_password_account_by_email(): void
    {
        $this->google('another-id', 'customer@example.com');
        $this->get('/auth/google/callback')->assertRedirect(route('login'))->assertSessionHas('error')->assertSessionMissing('userId');
        $this->assertNull(DB::table('tbl_users')->value('google_id'));
        $this->assertSame(1, DB::table('tbl_users')->count());
    }

    public function test_google_rejects_blocked_existing_account(): void
    {
        DB::table('tbl_users')->update(['google_id'=>'google-10','status'=>'b']);
        $this->google();
        $this->get('/auth/google/callback')->assertRedirect(route('login'))->assertSessionMissing('userId');
    }

    public function test_oauth_failure_does_not_expose_provider_details(): void
    {
        Socialite::shouldReceive('driver')->with('google')->once()->andReturnSelf();
        Socialite::shouldReceive('user')->once()->andThrow(new \Laravel\Socialite\Two\InvalidStateException('sensitive-provider-data'));
        $this->get('/auth/google/callback')->assertRedirect(route('login'))->assertSessionHas('error')->assertSessionMissing('userId');
        $this->assertStringNotContainsString('sensitive-provider-data', session('error'));
    }
}
