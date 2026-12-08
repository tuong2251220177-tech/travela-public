<?php
namespace Tests\Feature;

use Tests\TestCase;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\{DB, Schema, Mail, Log, Cache};

class ReviewsAndContactTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Schema::create('tbl_users', function (Blueprint $t) {
            $t->increments('userId'); $t->string('userName'); $t->string('fullName'); $t->string('avatar')->default('avatar.png');
        });
        Schema::create('tbl_tours', function (Blueprint $t) {
            $t->increments('tourId'); $t->string('time')->default('3 days'); $t->integer('privateRequestId')->nullable();
        });
        Schema::create('tbl_booking', function (Blueprint $t) {
            $t->increments('bookingId'); $t->integer('tourId'); $t->integer('userId'); $t->string('bookingStatus');
        });
        Schema::create('tbl_reviews', function (Blueprint $t) {
            $t->increments('reviewId'); $t->integer('tourId'); $t->integer('userId'); $t->integer('rating'); $t->text('comment'); $t->timestamp('timestamp');
        });
        Schema::create('tbl_images', function (Blueprint $t) { $t->integer('tourId'); $t->string('imageURL'); });
        Schema::create('tbl_timeline', function (Blueprint $t) { $t->integer('tourId'); });
        Schema::create('tbl_contact', function (Blueprint $t) {
            $t->increments('contactId'); $t->string('fullName'); $t->string('phoneNumber'); $t->string('email'); $t->text('message'); $t->string('isReply')->default('n');
        });
        DB::table('tbl_users')->insert(['userId'=>10,'userName'=>'customer','fullName'=>'Customer']);
        (require database_path('migrations/2026_11_13_000001_add_contact_reply_record.php'))->up();
        DB::table('tbl_tours')->insert(['tourId'=>1]);
    }

    private function review(): array { return ['tourId'=>1,'rating'=>5,'message'=>'Good tour']; }
    private function contact(): array { return ['name'=>'Customer','phone_number'=>'0901234567','email'=>'customer@example.com','message'=>'Please contact me']; }
    private function seedContact(): int {
        return DB::table('tbl_contact')->insertGetId(['fullName'=>'Customer','phoneNumber'=>'0901234567','email'=>'saved@example.com','message'=>'Help']);
    }

    public function test_only_completed_booking_owner_can_review_and_cannot_repeat(): void
    {
        $this->postJson('/reviews', $this->review())->assertRedirect(route('login'));
        $this->withSession(['username'=>'customer','userId'=>10]);
        DB::table('tbl_booking')->insert(['tourId'=>1,'userId'=>11,'bookingStatus'=>'f']);
        $this->postJson('/reviews', $this->review())->assertForbidden();
        DB::table('tbl_booking')->update(['userId'=>10,'bookingStatus'=>'y']);
        $this->postJson('/checkBooking', ['tourId'=>1])->assertJson(['success'=>false]);
        $this->postJson('/reviews', $this->review())->assertForbidden();
        DB::table('tbl_booking')->update(['bookingStatus'=>'f']);
        $this->postJson('/checkBooking', ['tourId'=>1])->assertJson(['success'=>true]);
        $this->postJson('/reviews', array_merge($this->review(), ['message'=>'<script>alert(1)</script>']))
            ->assertOk()->assertJson(['success'=>true]);
        $this->postJson('/reviews', $this->review())->assertUnprocessable();
        $this->postJson('/checkBooking', ['tourId'=>1])->assertJson(['success'=>false]);
        $this->assertSame(1, DB::table('tbl_reviews')->count());
    }

    public function test_invalid_reviews_and_private_tours_are_rejected(): void
    {
        $this->withSession(['username'=>'customer','userId'=>10]);
        foreach ([0,6,1.5,'bad'] as $rating) {
            $this->postJson('/reviews', array_merge($this->review(), ['rating'=>$rating]))->assertUnprocessable();
        }
        $this->postJson('/reviews', array_merge($this->review(), ['message'=>str_repeat('a',2001)]))->assertUnprocessable();
        DB::table('tbl_booking')->insert(['tourId'=>1,'userId'=>10,'bookingStatus'=>'f']);
        DB::table('tbl_tours')->update(['privateRequestId'=>1]);
        $this->postJson('/reviews', $this->review())->assertNotFound();
        $this->assertSame(0, DB::table('tbl_reviews')->count());
    }

    public function test_admin_contact_list_filters_and_drawers_do_not_send_mail(): void
    {
        Mail::fake();
        $pending = $this->seedContact();
        DB::table('tbl_contact')->where('contactId', $pending)->update(['message'=>'<script>alert(1)</script>']);
        DB::table('tbl_contact')->insert(['fullName'=>'Answered', 'phoneNumber'=>'0901234567', 'email'=>'answered@example.com', 'message'=>'Question', 'isReply'=>'y']);
        $response = $this->withAdminSession(['admin'=>'admin'])->get('/admin/contact?status=n');
        $response->assertOk()->assertSee('contact-reply-'.$pending, false)->assertDontSee('answered@example.com')
            ->assertSee('&lt;script&gt;alert(1)&lt;/script&gt;', false)->assertDontSee('<script>alert(1)</script>', false);
        $this->assertSame(1, $response->viewData('contacts')->total());
        $this->assertEquals(2, $response->viewData('counts')->sum());
        $this->get('/admin/contact?status=y')->assertOk()->assertSee('chưa được lưu trong hồ sơ này')
            ->assertDontSee('class="contact-reply-form"', false);
        DB::table('tbl_contact')->where('contactId', $pending)->update(['created_at'=>'2026-11-13 10:00:00']);
        $this->get('/admin/contact?q=saved&from=2026-11-13&to=2026-11-13')->assertOk()->assertSee('13/11/2026 10:00');
        $this->get('/admin/contact?from=2026-11-14&to=2026-11-13')->assertSessionHasErrors('to');
        Mail::assertNothingSent();
        $this->assertSame('n', DB::table('tbl_contact')->where('contactId', $pending)->value('isReply'));
    }

    public function test_contact_validation_and_rate_limit(): void
    {
        $this->postJson('/create-contact', ['name'=>['bad']])->assertUnprocessable();
        $this->assertSame(0, DB::table('tbl_contact')->count());
        for ($i=0; $i<4; $i++) $this->post('/create-contact', $this->contact())->assertRedirect();
        $this->post('/create-contact', $this->contact())->assertStatus(429);
        $this->assertSame(4, DB::table('tbl_contact')->count());
        $this->assertSame(0, DB::table('tbl_contact')->whereNull('created_at')->count());
    }

    public function test_reply_uses_saved_email_and_rejects_repeat(): void
    {
        $id = $this->seedContact();
        $this->postJson('/admin/reply-contact', ['contactId'=>$id,'message'=>'Hello'])->assertRedirect(route('admin.login'));
        Mail::shouldReceive('send')->once()->withArgs(function ($view, $data, $callback) {
            $message = new \Illuminate\Mail\Message(new \Symfony\Component\Mime\Email());
            $callback($message);
            $this->assertSame('saved@example.com', $message->getSymfonyMessage()->getTo()[0]->getAddress());
            $html = view($view, $data)->render();
            $this->assertStringNotContainsString('<script>', $html);
            return true;
        })->andReturn(new \stdClass());
        $this->withAdminSession(['admin'=>'admin'])->postJson('/admin/reply-contact', [
            'contactId'=>$id,'email'=>'wrong@example.com','message'=>'<p>Hello</p>&lt;script&gt;bad&lt;/script&gt;',
        ])->assertOk()->assertJson(['success'=>true]);
        $this->assertSame('y', DB::table('tbl_contact')->value('isReply'));
        $saved = DB::table('tbl_contact')->where('contactId', $id)->first();
        $this->assertSame("Hello\n<script>bad</script>", $saved->replyMessage);
        $this->assertSame('admin', $saved->repliedBy);
        $this->assertSame('saved@example.com', $saved->replyEmail);
        $this->assertNotNull($saved->repliedAt);
        $this->assertNull($saved->created_at);
        $this->get('/admin/contact')->assertOk()->assertSee('&lt;script&gt;bad&lt;/script&gt;', false)->assertDontSee('<script>bad</script>', false);
        $this->postJson('/admin/reply-contact', ['contactId'=>$id,'message'=>'Repeat'])->assertStatus(409);
    }

    public function test_mail_failure_does_not_mark_contact_replied_or_expose_details(): void
    {
        $id = $this->seedContact();
        Mail::shouldReceive('send')->once()->andThrow(new \RuntimeException('secret-smtp-token'));
        Log::shouldReceive('warning')->once()->with('Contact reply failed', ['contactId'=>$id,'exception'=>\RuntimeException::class]);
        $this->withAdminSession(['admin'=>'admin'])->postJson('/admin/reply-contact', ['contactId'=>$id,'message'=>'Hello'])
            ->assertStatus(500)->assertDontSee('secret-smtp-token');
        $this->assertSame('n', DB::table('tbl_contact')->value('isReply'));
        $this->assertNull(DB::table('tbl_contact')->value('replyMessage'));
        $this->assertNull(DB::table('tbl_contact')->value('repliedAt'));
        $lock = Cache::lock('contact-reply-'.$id,120);
        $this->assertTrue($lock->get()); $lock->release();
    }

    public function test_invalid_or_locked_reply_never_sends_mail(): void
    {
        Mail::shouldReceive('send')->never();
        $id = $this->seedContact();
        $this->withAdminSession(['admin'=>'admin'])->postJson('/admin/reply-contact', ['contactId'=>$id,'message'=>'<p><br></p>'])->assertUnprocessable();
        $this->postJson('/admin/reply-contact', ['contactId'=>999,'message'=>'Hello'])->assertNotFound();
        $lock = Cache::lock('contact-reply-'.$id,120); $lock->get();
        try { $this->postJson('/admin/reply-contact', ['contactId'=>$id,'message'=>'Hello'])->assertStatus(409); }
        finally { $lock->release(); }
    }
}
