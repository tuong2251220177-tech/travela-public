<?php
namespace Tests\Feature;

use Tests\TestCase;
use Illuminate\Support\Facades\{DB, Schema, Hash};
use Illuminate\Database\Schema\Blueprint;

class PasswordSecurityTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:']);
        DB::purge('sqlite');
        Schema::create('tbl_users', function (Blueprint $t) { $t->increments('userId'); $t->string('userName'); $t->string('passWord'); $t->string('email')->nullable(); });
        Schema::create('tbl_admin', function (Blueprint $t) { $t->increments('adminId'); $t->string('username'); $t->string('password'); $t->string('role'); $t->boolean('guideEnabled')->default(true); });
    }

    public function test_customer_legacy_hash_upgrades_only_after_correct_password(): void
    {
        DB::table('tbl_users')->insert(['userName'=>'customer', 'passWord'=>md5('secret123')]);
        $model = new \App\Models\clients\DuLieuDangNhap;
        $this->assertNull($model->login(['username'=>'customer','password'=>'wrong']));
        $this->assertSame(md5('secret123'), DB::table('tbl_users')->value('passWord'));
        $this->assertNotNull($model->login(['username'=>'customer','password'=>'secret123']));
        $hash = DB::table('tbl_users')->value('passWord');
        $this->assertTrue(Hash::check('secret123', $hash));
        $this->assertNotNull($model->login(['username'=>'customer','password'=>'secret123']));
        $this->assertSame($hash, DB::table('tbl_users')->value('passWord'));
        $this->assertNull($model->login(['username'=>'customer','password'=>md5('secret123')]));
    }

    public function test_admin_login_upgrades_legacy_lowercase_primary_key(): void
    {
        Schema::drop('tbl_admin');
        Schema::create('tbl_admin', function (Blueprint $t) {
            $t->increments('adminid'); $t->string('username'); $t->string('password');
            $t->string('role'); $t->boolean('guideEnabled')->default(true);
        });
        DB::table('tbl_admin')->insert(['username' => 'admin', 'password' => md5('private-secret'), 'role' => 'admin']);
        $this->post('/admin/login-account', ['username' => 'admin', 'password' => 'private-secret'])
            ->assertRedirect(route('admin.dashboard'))->assertSessionHas('admin', 'admin');
        $this->assertTrue(Hash::check('private-secret', DB::table('tbl_admin')->value('password')));
        $this->post('/admin/login-account', ['username' => 'admin', 'password' => 'private-secret'])
            ->assertRedirect(route('admin.dashboard'));
        $this->assertNull((new \App\Models\admin\DuLieuDangNhap)->login('admin', 'admin123'));
    }

    public function test_admin_default_password_cannot_bypass_or_create_account(): void
    {
        $model = new \App\Models\admin\DuLieuDangNhap;
        $this->assertNull($model->login('admin', 'admin123'));
        $this->assertSame(0, DB::table('tbl_admin')->count());
        DB::table('tbl_admin')->insert(['username'=>'admin','password'=>md5('different-secret'),'role'=>'admin']);
        foreach (['admin123','123456','admin'] as $password) $this->assertNull($model->login('admin', $password));
        $this->assertNotNull($model->login('admin', 'different-secret'));
        $this->assertTrue(Hash::check('different-secret', DB::table('tbl_admin')->value('password')));
        DB::table('tbl_admin')->update(['guideEnabled'=>false]);
        $this->assertNull($model->login('admin','different-secret'));
    }

    public function test_guide_upgrades_without_gaining_admin_access(): void
    {
        DB::table('tbl_admin')->insert(['username'=>'guide','password'=>md5('guide-secret'),'role'=>'guide']);
        $this->assertNull((new \App\Models\admin\DuLieuDangNhap)->login('guide','guide-secret'));
        $model = new \App\Models\guide\DuLieuDangNhapHuongDanVien;
        $this->assertNotNull($model->login('guide','guide-secret'));
        $this->assertTrue(Hash::check('guide-secret', DB::table('tbl_admin')->value('password')));
        DB::table('tbl_admin')->update(['guideEnabled'=>false]);
        $this->assertNull($model->login('guide','guide-secret'));
    }
}
