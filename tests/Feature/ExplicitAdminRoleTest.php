<?php
namespace Tests\Feature;
use Tests\TestCase;
use Illuminate\Support\Facades\{DB,Schema};
use Illuminate\Database\Schema\Blueprint;
class ExplicitAdminRoleTest extends TestCase {
    protected function setUp(): void {
        parent::setUp();
        Schema::create('tbl_admin',function(Blueprint $t){ $t->increments('adminId'); $t->string('username'); $t->string('password'); $t->boolean('guideEnabled')->default(true); });
        DB::table('tbl_admin')->insert([['username'=>'admin','password'=>md5('test-secret')],['username'=>'HDVNEW21','password'=>md5('test-secret')]]);
    }
    public function test_missing_role_blocks_login_and_old_admin_session(): void {
        $this->post('/admin/login-account',['username'=>'HDVNEW21','password'=>'test-secret'])->assertRedirect(route('admin.login'))->assertSessionMissing('admin');
        $this->withSession(['admin'=>'HDVNEW21'])->get('/admin/dashboard')->assertRedirect(route('admin.login'))->assertSessionMissing('admin');
    }
    public function test_migration_separates_roles_and_revokes_guide_admin_access(): void {
        (require database_path('migrations/2026_10_30_000004_add_explicit_account_roles.php'))->up();
        $this->assertDatabaseHas('tbl_admin',['username'=>'HDVNEW21','role'=>'guide']);
        $this->assertDatabaseHas('tbl_admin',['username'=>'admin','role'=>'admin']);
        $this->post('/admin/login-account',['username'=>'HDVNEW21','password'=>'test-secret'])->assertRedirect(route('admin.login'));
        $this->withSession(['admin'=>'HDVNEW21'])->get('/admin/dashboard')->assertRedirect(route('admin.login'))->assertSessionMissing('admin');
        $this->post('/admin/login-account',['username'=>'admin','password'=>'test-secret'])->assertRedirect(route('admin.dashboard'))->assertSessionHas('admin','admin');
        $this->assertNotNull((new \App\Models\guide\DuLieuDangNhapHuongDanVien)->login('HDVNEW21','test-secret'));
    }
    public function test_unknown_role_is_not_admin(): void {
        (require database_path('migrations/2026_10_30_000004_add_explicit_account_roles.php'))->up();
        DB::table('tbl_admin')->where('username','HDVNEW21')->update(['role'=>'unknown']);
        $this->post('/admin/login-account',['username'=>'HDVNEW21','password'=>'test-secret'])->assertRedirect(route('admin.login'));
        $this->withSession(['admin'=>'HDVNEW21'])->get('/admin/dashboard')->assertRedirect(route('admin.login'));
    }
}
