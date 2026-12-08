<?php
namespace Tests\Feature;
use Tests\TestCase;
use Illuminate\Support\Facades\{DB,Schema,Hash};
use Illuminate\Database\Schema\Blueprint;
class RegistrationTest extends TestCase {
    protected function setUp(): void {
        parent::setUp();
        config(['mail.default'=>'array']);
        config(['database.default'=>'sqlite','database.connections.sqlite.database'=>':memory:']); DB::purge('sqlite');
        Schema::create('tbl_users',function(Blueprint $t) {
            $t->increments('userId'); foreach(['userName','fullName','email','passWord','isActive','createdDate','updatedDate'] as $key) $t->string($key);
        });
        (require database_path('migrations/2026_10_11_000001_account_security.php'))->up();
    }
    public function test_registration_validates_fields_and_allows_same_name(): void {
        $this->postJson('/register',[])->assertUnprocessable()->assertJsonValidationErrors(['fullName','email_register','password_register','re_pass']);
        $data=['fullName'=>'Nguyễn Văn An','email_register'=>'person@outlook.com','password_register'=>'abc&12','re_pass'=>'abc&12'];
        $this->postJson('/register',array_merge($data,['password_register'=>'12345','re_pass'=>'12345']))->assertUnprocessable()->assertJsonValidationErrors('password_register');
        $this->postJson('/register',array_merge($data,['email_register'=>'abc@','re_pass'=>'wrong']))->assertUnprocessable()->assertJsonValidationErrors(['email_register','re_pass']);
        $this->postJson('/register',$data)->assertOk();
        $this->postJson('/register',array_merge($data,['email_register'=>'PERSON@OUTLOOK.COM']))->assertUnprocessable()->assertJsonValidationErrors('email_register');
        $this->postJson('/register',array_merge($data,['email_register'=>'second@gmail.com']))->assertOk();
        $this->assertSame(2,DB::table('tbl_users')->count());
        $this->assertSame(0,DB::table('tbl_account_tokens')->count());
        $this->assertEquals(0,DB::table('tbl_users')->value('requiresEmailVerification'));
        DB::table('tbl_users')->where('email','person@outlook.com')->update(['requiresEmailVerification'=>true]);
        $this->postJson('/login',['username'=>'person@outlook.com','password'=>$data['password_register']])->assertOk()->assertJson(['success'=>true]);
        $this->assertTrue(session()->has('username'));
        $model=new \App\Models\clients\DuLieuDangNhap();
        $this->assertNotNull($model->login(['username'=>'PERSON@OUTLOOK.COM','password'=>$data['password_register']]));
        $this->assertTrue(Hash::check($data['password_register'],DB::table('tbl_users')->value('passWord')));
    }
    public function test_registration_success_duplicate_email_and_password_mismatch_messages(): void {
        config(['account.email_verification'=>false]);
        $payload=['fullName'=>'Khách Kiểm Thử','email_register'=>'registration@example.com','password_register'=>'test12345','re_pass'=>'different123'];
        $this->postJson('/register',$payload)->assertUnprocessable()
            ->assertJsonPath('errors.re_pass.0','Mật khẩu nhập lại không khớp.');
        $this->assertSame(0,DB::table('tbl_users')->count());

        $payload['re_pass']=$payload['password_register'];
        $this->postJson('/register',$payload)->assertOk()
            ->assertJson(['success'=>true,'message'=>'Đăng ký thành công! Bạn có thể đăng nhập ngay bằng email và mật khẩu.']);
        $this->assertSame(1,DB::table('tbl_users')->count());
        $this->assertTrue(Hash::check($payload['password_register'],DB::table('tbl_users')->value('passWord')));

        $payload['email_register']='REGISTRATION@example.com';
        $this->postJson('/register',$payload)->assertUnprocessable()
            ->assertJsonPath('errors.email_register.0','Email này đã được đăng ký. Vui lòng đăng nhập.');
        $this->assertSame(1,DB::table('tbl_users')->count());
    }

    public function test_enabled_recovery_creates_reset_link_without_changing_password(): void {
        config(['account.email_verification'=>true]);
        DB::table('tbl_users')->insert(['userName'=>'recovery','fullName'=>'Recovery Test','email'=>'recovery@example.com','passWord'=>Hash::make('original123'),'isActive'=>'y','createdDate'=>'2026-11-09','updatedDate'=>'2026-11-09','requiresEmailVerification'=>false]);
        $this->from('/account-help')->post('/account-help',['email'=>'RECOVERY@example.com','purpose'=>'reset'])
            ->assertRedirect('/account-help')->assertSessionHasNoErrors()->assertSessionHas('status');
        $this->assertSame(1,DB::table('tbl_account_tokens')->where('purpose','reset')->count());
        $this->assertTrue(Hash::check('original123',DB::table('tbl_users')->value('passWord')));
        $this->from('/account-help')->post('/account-help',['email'=>'unknown@example.com','purpose'=>'reset'])
            ->assertRedirect('/account-help')->assertSessionHasNoErrors()->assertSessionHas('status');
        $this->assertSame(1,DB::table('tbl_account_tokens')->count());
    }

    public function test_verification_and_reset_tokens_expire_and_are_single_use(): void {
        config(['account.email_verification'=>true]);
        $id=DB::table('tbl_users')->insertGetId(['userName'=>'legacy','fullName'=>'Same Name','email'=>'a@example.com','passWord'=>Hash::make('old-password123'),'isActive'=>'y','createdDate'=>'2026-10-11','updatedDate'=>'2026-10-11','requiresEmailVerification'=>true]);
        DB::table('tbl_account_tokens')->insert(['userId'=>$id,'purpose'=>'verify','tokenHash'=>hash('sha256','verify-token'),'expiresAt'=>now()->addHour()]);
        $this->postJson('/login',['username'=>'a@example.com','password'=>'old-password123'])->assertOk()->assertJson(['success'=>false]);
        $this->assertFalse(session()->has('username'));
        $service=app(\App\Services\BaoMatTaiKhoan::class);
        $service->consume('verify','verify-token',null);
        $this->assertNotNull(DB::table('tbl_users')->value('emailVerifiedAt'));
        $this->assertEquals(0,DB::table('tbl_users')->value('requiresEmailVerification'));
        $this->assertSame(0,DB::table('tbl_account_tokens')->count());
        DB::table('tbl_account_tokens')->insert(['userId'=>$id,'purpose'=>'reset','tokenHash'=>hash('sha256','reset-token'),'expiresAt'=>now()->addHour()]);
        $this->post('/account-security/reset/reset-token',['password'=>'new-password123','password_confirmation'=>'new-password123'])->assertRedirect();
        $this->assertTrue(Hash::check('new-password123',DB::table('tbl_users')->value('passWord')));
        $this->postJson('/account-security/reset/reset-token',['password'=>'new-password123','password_confirmation'=>'new-password123'])->assertUnprocessable();
        DB::table('tbl_account_tokens')->insert(['userId'=>$id,'purpose'=>'verify','tokenHash'=>hash('sha256','expired'),'expiresAt'=>now()->subMinute()]);
        $this->postJson('/account-security/verify/expired')->assertUnprocessable();
    }
}
