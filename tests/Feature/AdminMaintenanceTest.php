<?php
namespace Tests\Feature;

use Tests\TestCase;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\{DB, Schema, Hash, Mail, Log};
use Illuminate\Http\UploadedFile;

class AdminMaintenanceTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Schema::create('tbl_admin', function (Blueprint $t) {
            $t->increments('adminId'); $t->string('username')->unique(); $t->string('password');
            $t->string('fullName'); $t->string('email'); $t->string('address')->nullable();
            $t->string('avatar')->nullable(); $t->string('role')->default('admin'); $t->boolean('guideEnabled')->default(true);
        });
        foreach (['admin','second'] as $name) DB::table('tbl_admin')->insert([
            'username'=>$name,'password'=>Hash::make('current-password'), 'fullName'=>$name, 'email'=>$name.'@example.com',
        ]);
        Schema::create('tbl_contact', function (Blueprint $t) { $t->increments('contactId'); $t->string('isReply'); });
        $this->withSession(['admin'=>'second']);
    }

    public function test_create_tour_layout_preserves_existing_submission_hooks(): void
    {
        $this->get('/admin/page-add-tours')->assertOk()
            ->assertSee('tour-create-stitch.css', false)
            ->assertSee('A. Thông tin cơ bản')
            ->assertSee('id="form-step1"', false)
            ->assertSee('id="myDropzone"', false)
            ->assertSee('id="timeline-form"', false)
            ->assertSee('data-price-preview="price_adult"', false)
            ->assertSee('Hoàn tất tạo tour')
            ->assertDontSee('Lưu nháp')
            ->assertDontSee('Search for...');
    }

    private function profile(array $changes=[]): array
    {
        return array_merge(['fullName'=>'New Name','email'=>'second@example.com','address'=>'Address'], $changes);
    }

    public function test_profile_is_scoped_and_never_exposes_password_hash(): void
    {
        $hash = DB::table('tbl_admin')->where('username','second')->value('password');
        $this->get('/admin/admin')->assertOk()->assertDontSee($hash)->assertSee('second@example.com')
            ->assertDontSee('admin@example.com')->assertSee('admin-profile-editor', false)
            ->assertSee('name="current_password"', false)->assertSee('name="password_confirmation"', false)
            ->assertDontSee('formProfileAdmin')->assertSee('admin-avatar-preview', false)
            ->assertSee('id="admin-avatar-save" class="btn btn-primary" disabled', false);
        $this->postJson('/admin/update-admin', $this->profile())->assertOk()->assertJson(['success'=>true])
            ->assertJsonMissingPath('data.password')->assertDontSee($hash);
        $this->assertSame('admin', DB::table('tbl_admin')->where('username','admin')->value('fullName'));
        $this->assertSame('New Name', DB::table('tbl_admin')->where('username','second')->value('fullName'));
        $this->assertSame($hash, DB::table('tbl_admin')->where('username','second')->value('password'));
    }

    public function test_sensitive_changes_require_current_password_and_confirmation(): void
    {
        $this->postJson('/admin/update-admin', $this->profile(['email'=>'changed@example.com']))->assertUnprocessable();
        $this->postJson('/admin/update-admin', $this->profile(['password'=>'new-password','current_password'=>'current-password']))->assertUnprocessable();
        $this->postJson('/admin/update-admin', $this->profile(['password'=>'new-password','password_confirmation'=>'new-password','current_password'=>'wrong']))->assertUnprocessable();
        $this->postJson('/admin/update-admin', $this->profile(['password'=>'new-password','password_confirmation'=>'new-password','current_password'=>'current-password']))->assertOk();
        $this->assertTrue(Hash::check('new-password', DB::table('tbl_admin')->where('username','second')->value('password')));
    }

    public function test_missing_disabled_and_guide_accounts_lose_admin_session(): void
    {
        foreach (['missing','disabled','guide'] as $case) {
            if ($case === 'disabled') DB::table('tbl_admin')->where('username','second')->update(['guideEnabled'=>false]);
            if ($case === 'guide') DB::table('tbl_admin')->where('username','second')->update(['guideEnabled'=>true,'role'=>'guide']);
            $this->withSession(['admin'=>$case === 'missing' ? 'removed' : 'second'])->get('/admin/admin')
                ->assertRedirect(route('admin.login'))->assertSessionMissing('admin');
        }
    }

    public function test_unlock_restore_and_real_full_name(): void
    {
        Schema::create('tbl_users', function (Blueprint $t) {
            $t->increments('userId'); $t->string('userName'); $t->string('fullName'); $t->string('status')->default('');
        });
        DB::table('tbl_users')->insert(['userId'=>10,'userName'=>'internal-name','fullName'=>'Actual Name']);
        foreach (['b','','d',''] as $status) {
            $this->postJson('/admin/status-user', ['userId'=>10,'status'=>$status])->assertOk()->assertJson(['success'=>true]);
            $this->assertSame($status, DB::table('tbl_users')->value('status'));
        }
        $this->postJson('/admin/status-user', ['userId'=>10,'status'=>'unexpected'])->assertUnprocessable();
        $this->assertSame('Actual Name', (new \App\Models\admin\DuLieuNguoiDung)->getAllUsers()->first()->fullName);
    }

    public function test_avatar_validation_and_upload_are_isolated_to_current_admin(): void
    {
        $root = sys_get_temp_dir().DIRECTORY_SEPARATOR.'travela-avatar-'.bin2hex(random_bytes(8));
        $directory = $root.'/admin/assets/images/user-profile';
        mkdir($directory, 0777, true);
        $this->app->instance('path.public', $root);
        file_put_contents($directory.'/avt_admin.svg','original');
        try {
            $this->postJson('/admin/update-avatar', [])->assertUnprocessable();
            $this->postJson('/admin/update-avatar', ['avatarAdmin'=>UploadedFile::fake()->create('bad.php',1,'text/plain')])->assertUnprocessable();
            $image = UploadedFile::fake()->createWithContent('avatar.png', base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+aL1sAAAAASUVORK5CYII='));
            $this->post('/admin/update-avatar', ['avatarAdmin'=>$image])->assertOk()->assertJson(['success'=>true]);
            $filename = DB::table('tbl_admin')->where('username','second')->value('avatar');
            $this->assertFileExists($directory.'/'.$filename);
            $this->assertNull(DB::table('tbl_admin')->where('username','admin')->value('avatar'));
            $this->assertSame('original', file_get_contents($directory.'/avt_admin.svg'));
        } finally {
            if (isset($image) && is_resource($image->tempFile)) fclose($image->tempFile);
            foreach (glob($directory.'/*') as $file) unlink($file);
            rmdir($directory); rmdir(dirname($directory)); rmdir($root.'/admin/assets'); rmdir($root.'/admin'); rmdir($root);
        }
    }

    private function invoice(): void
    {
        Schema::create('tbl_booking', function (Blueprint $t) { $t->increments('bookingId'); $t->integer('tourId'); $t->string('email'); $t->string('fullName'); });
        Schema::create('tbl_tours', function (Blueprint $t) { $t->increments('tourId'); });
        Schema::create('tbl_checkout', function (Blueprint $t) { $t->integer('bookingId'); $t->string('transactionId')->nullable(); });
        DB::table('tbl_booking')->insert(['bookingId'=>1,'tourId'=>1,'email'=>'customer@example.com','fullName'=>'Customer']);
        DB::table('tbl_tours')->insert(['tourId'=>1]); DB::table('tbl_checkout')->insert(['bookingId'=>1]);
    }

    public function test_invoice_uses_saved_recipient_and_validates_booking(): void
    {
        $this->invoice();
        Mail::shouldReceive('send')->once()->withArgs(function ($view,$data,$callback) {
            $mail = new \Illuminate\Mail\Message(new \Symfony\Component\Mime\Email()); $callback($mail);
            $this->assertSame('customer@example.com', $mail->getSymfonyMessage()->getTo()[0]->getAddress()); return true;
        })->andReturn(new \stdClass());
        $this->postJson('/admin/admin/send-pdf',['bookingId'=>999])->assertUnprocessable();
        $this->postJson('/admin/admin/send-pdf',['bookingId'=>1,'email'=>'wrong@example.com'])->assertOk()->assertJson(['success'=>true]);
    }

    public function test_invoice_mail_failure_is_safe(): void
    {
        $this->invoice();
        Mail::shouldReceive('send')->once()->andThrow(new \RuntimeException('secret-token'));
        Log::shouldReceive('warning')->once()->with('Invoice email failed',['bookingId'=>1,'exception'=>\RuntimeException::class]);
        $this->postJson('/admin/admin/send-pdf',['bookingId'=>1])->assertStatus(500)->assertDontSee('secret-token');
    }
}
