<?php

namespace Tests\Feature;

use App\Services\DongBoSePay;
use App\Services\DocAnhChuyenKhoan;
use Carbon\Carbon;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Tests\TestCase;

class SePaySyncTest extends TestCase
{
    private string $account = 'f9e8d7c6-b5a4-4210-bedc-ba0987654321';

    protected function setUp(): void
    {
        parent::setUp();
        config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:']);
        DB::purge('sqlite');
        Carbon::setTestNow(Carbon::parse('2026-10-15 12:00:00', 'Asia/Ho_Chi_Minh'));
        config(['sepay.enabled' => true, 'sepay.token' => 'fake-token', 'sepay.bank_account_id' => $this->account,
            'sepay.start_at' => '2026-10-15 00:00:00', 'bank_transfer.bank' => 'MB', 'bank_transfer.account_number' => '0123456789']);
        Http::preventStrayRequests();
        Schema::create('tbl_contact', function (Blueprint $t) {
            $t->increments('contactId'); $t->string('isReply')->default('n');
        });
        Schema::create('tbl_booking', function (Blueprint $t) {
            $t->increments('bookingId'); $t->integer('userId')->default(1);
            $t->string('bookingStatus')->default('p'); $t->string('cancelStatus')->nullable();
            $t->integer('totalPrice')->default(1000000); $t->integer('amountPaid')->default(0);
            $t->integer('depositAmount')->default(200000); $t->string('paymentPlan')->default('deposit');
            $t->string('depositStatus')->default('pending'); $t->dateTime('bookingDate');
            $t->dateTime('depositDueAt'); $t->dateTime('depositPaidAt')->nullable(); $t->dateTime('transferReportedAt')->nullable();
        });
        Schema::create('tbl_checkout', function (Blueprint $t) {
            $t->increments('id'); $t->integer('bookingId'); $t->string('paymentMethod')->default('bank-transfer');
            $t->string('paymentStatus')->default('n'); $t->dateTime('paymentDate')->nullable();
        });
        Schema::create('tbl_payment_receipts', function (Blueprint $t) {
            $t->increments('id'); $t->integer('bookingId'); $t->uuid('requestToken')->unique(); $t->integer('amount');
            $t->string('method'); $t->string('staff'); $t->string('reference')->nullable(); $t->text('note');
            $t->boolean('isDemo')->default(false); $t->timestamp('created_at');
        });
        foreach (['2026_10_15_000001_create_sepay_transactions', '2026_10_07_000002_create_booking_notifications',
            '2026_10_09_000001_create_admin_notifications', '2026_10_09_000002_create_booking_audit',
            '2026_10_16_000001_create_sepay_allocations'] as $migration) {
            (require database_path('migrations/'.$migration.'.php'))->up();
        }
        DB::table('tbl_booking')->insert(['bookingId' => 123, 'bookingDate' => now()->subHour(), 'depositDueAt' => now()->addDay()]);
        DB::table('tbl_checkout')->insert(['bookingId' => 123]);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_payment_status_is_private_read_only_and_changes_after_receiving_money(): void
    {
        $url = '/bookings/123/payment-status';
        $this->getJson($url)->assertRedirect(route('login'));
        $this->withSession(['username'=>'other','userId'=>2])->getJson($url)->assertNotFound();
        $response = $this->withSession(['username'=>'owner','userId'=>1])->getJson($url)->assertOk();
        $this->assertStringContainsString('no-store', $response->headers->get('Cache-Control'));
        $this->assertSame(['version'], array_keys($response->json()));
        $before = $response->json('version');
        $this->assertSame($before, $this->getJson($url)->json('version'));
        $this->assertSame(0, DB::table('tbl_payment_receipts')->count());
        Http::assertNothingSent();
        DB::table('tbl_booking')->where('bookingId',123)->update(['amountPaid'=>100000]);
        $this->assertNotSame($before, $this->getJson($url)->json('version'));
    }

    public function test_payment_version_changes_when_bank_review_arrives(): void
    {
        $this->withSession(['username'=>'owner','userId'=>1]);
        $before = $this->getJson('/bookings/123/payment-status')->assertOk()->json('version');
        DB::table('tbl_sepay_transactions')->insert([
            'transactionId'=>(string) Str::uuid(), 'bankAccountId'=>$this->account,
            'accountNumber'=>'123456789', 'bookingId'=>123, 'amount'=>100000,
            'content'=>'TRAVELA B123', 'transactionAt'=>now(), 'status'=>'review', 'reason'=>'Review',
        ]);
        $this->assertNotSame($before, $this->getJson('/bookings/123/payment-status')->assertOk()->json('version'));
    }

    private function transaction(array $changes = []): array
    {
        return array_replace([
            'id' => (string) Str::uuid(), 'bank_account_id' => $this->account,
            'account_number' => '0123456789', 'bank_brand_name' => 'MBBank',
            'transfer_type' => 'in', 'amount_in' => 200000, 'amount_out' => 0,
            'transaction_content' => 'NGUYEN A TRAVELA B123 chuyen tien', 'reference_number' => 'FT-'.Str::random(12),
            'transaction_date' => '2026-10-15T11:59:00+07:00',
        ], $changes);
    }

    private function response(array $items, int $page = 1, bool $more = false): array
    {
        return ['status' => 'success', 'data' => $items, 'meta' => ['pagination' => ['current_page' => $page, 'has_more' => $more]]];
    }

    private function sync(array $items): array
    {
        Http::swap(new \Illuminate\Http\Client\Factory());
        Http::preventStrayRequests();
        Http::fake(['userapi.sepay.vn/*' => Http::response($this->response($items))]);
        return app(DongBoSePay::class)->sync();
    }

    public function test_deposit_then_balance_confirms_booking_and_notifies_admin_without_duplicates(): void
    {
        $deposit = $this->transaction();
        $balance = $this->transaction(['amount_in' => 800000]);
        $this->assertSame(1, $this->sync([$deposit])['approved']);
        $this->assertSame('y', DB::table('tbl_booking')->value('bookingStatus'));
        $this->assertSame('paid', DB::table('tbl_booking')->value('depositStatus'));
        $this->assertSame('n', DB::table('tbl_checkout')->value('paymentStatus'));
        $counts = $this->sync([$deposit, $balance]);
        $this->assertSame(1, $counts['duplicate']);
        $this->assertSame(1, $counts['approved']);
        $this->assertSame('y', DB::table('tbl_checkout')->value('paymentStatus'));
        $this->assertEquals(1000000, DB::table('tbl_booking')->value('amountPaid'));
        $this->assertSame(2, DB::table('tbl_payment_receipts')->count());
        $this->assertSame(2, DB::table('tbl_admin_notifications')->count());
        $this->assertSame(2, $this->sync([$deposit, $balance])['duplicate']);
        Http::assertSent(fn ($request) => $request->hasHeader('Authorization', 'Bearer fake-token')
            && $request['bank_account_id'] === $this->account && $request['timestamp_format'] === 'iso8601');
    }

    public function test_full_payment_plan_and_bank_reference_deduplication(): void
    {
        DB::table('tbl_booking')->update(['paymentPlan' => 'full']);
        $tx = $this->transaction(['amount_in' => 1000000]);
        $this->assertSame(1, $this->sync([$tx])['approved']);
        $tx['id'] = (string) Str::uuid();
        $this->assertSame(1, $this->sync([$tx])['duplicate']);
        $this->assertSame(1, DB::table('tbl_payment_receipts')->count());
    }

    /** @dataProvider reviewCases */
    public function test_unsafe_transactions_stay_in_review(array $booking, array $transaction): void
    {
        if ($booking) DB::table('tbl_booking')->update($booking);
        $counts = $this->sync([$this->transaction($transaction)]);
        $this->assertSame(1, $counts['review']);
        $this->assertSame(0, DB::table('tbl_payment_receipts')->count());
        $this->assertSame('review', DB::table('tbl_sepay_transactions')->value('status'));
    }

    public static function reviewCases(): array
    {
        return [
            'wrong code' => [[], ['transaction_content' => 'TRAVELA B999']],
            'ambiguous code' => [[], ['transaction_content' => 'TRAVELA B123 TRAVELA B124']],
            'partial match' => [[], ['transaction_content' => 'TRAVELA B123ABC']],
            'no code' => [[], ['transaction_content' => 'Thanh toan']],
            'cancelled' => [['bookingStatus' => 'c'], []],
            'finished' => [['bookingStatus' => 'f'], []],
            'pending cancellation' => [['cancelStatus' => 'pending'], []],
            'before order' => [[], ['transaction_date' => '2026-10-15T09:00:00+07:00']],
            'late deposit' => [['depositDueAt' => '2026-10-14 00:00:00'], []],
        ];
    }

    public function test_wrong_account_outgoing_and_old_transactions_never_pay(): void
    {
        $items = [
            $this->transaction(['account_number' => '987654321']),
            $this->transaction(['bank_account_id' => (string) Str::uuid()]),
            $this->transaction(['bank_brand_name' => 'ACB']),
            $this->transaction(['transfer_type' => 'out', 'amount_out' => 200000]),
            $this->transaction(['transaction_date' => '2026-10-14T12:00:00+07:00']),
            $this->transaction(['transaction_date' => '2026-10-16T12:00:00+07:00']),
        ];
        $this->assertSame(6, $this->sync($items)['ignored']);
        $this->assertSame(0, DB::table('tbl_payment_receipts')->count());
    }

    public function test_demo_receipts_and_office_payment_require_manual_review(): void
    {
        DB::table('tbl_payment_receipts')->insert(['bookingId' => 123, 'requestToken' => (string) Str::uuid(),
            'amount' => 100000, 'method' => 'bank-transfer', 'staff' => 'OCR DEMO', 'note' => 'demo', 'isDemo' => true, 'created_at' => now()]);
        DB::table('tbl_booking')->update(['amountPaid' => 100000]);
        $this->assertSame(1, $this->sync([$this->transaction(['amount_in' => 100000])])['review']);
        $this->assertSame(1, DB::table('tbl_payment_receipts')->count());
        DB::table('tbl_checkout')->update(['paymentMethod' => 'office-payment']);
        $this->assertSame(1, $this->sync([$this->transaction()])['review']);
        config(['transfer_ocr.enabled' => true]);
        $this->assertFalse(app(DocAnhChuyenKhoan::class)->enabled());
    }

    public function test_pagination_and_failed_page_leave_checkpoint_unchanged_and_retry_is_safe(): void
    {
        $tx = $this->transaction();
        Http::fake(['userapi.sepay.vn/*' => Http::sequence()->push($this->response([$tx], 1, true))->push([], 429)]);
        try {
            app(DongBoSePay::class)->sync();
            $this->fail('Expected HTTP failure');
        } catch (\RuntimeException $e) {
            $this->assertStringContainsString('429', $e->getMessage());
        }
        $this->assertSame(0, DB::table('tbl_sepay_sync')->count());
        $this->assertSame(1, DB::table('tbl_payment_receipts')->count());
        Http::swap(new \Illuminate\Http\Client\Factory());
        Http::preventStrayRequests();
        Http::fake(['userapi.sepay.vn/*' => Http::sequence()->push($this->response([$tx], 1, true))->push($this->response([], 2))]);
        $this->assertSame(1, app(DongBoSePay::class)->sync()['duplicate']);
        $this->assertSame(1, DB::table('tbl_sepay_sync')->count());
        $this->assertSame(1, DB::table('tbl_payment_receipts')->count());
    }

    public function test_disabled_command_never_calls_network(): void
    {
        config(['sepay.enabled' => false]);
        $this->artisan('sepay:sync')->assertExitCode(1);
        Http::assertNothingSent();
    }

    public function test_review_is_visible_without_recording_money_and_is_scoped_to_booking(): void
    {
        $this->sync([$this->transaction(['amount_in' => 100000, 'transaction_date' => '2026-10-15T09:00:00+07:00'])]);
        $reviews = \App\Services\GiaoDichChoDoiSoat::forBookings([123]);
        $this->assertEquals(100000, $reviews->get(123)->sum('amount'));
        $this->assertTrue(\App\Services\GiaoDichChoDoiSoat::forBookings([999])->isEmpty());
        $html = view('shared.giao-dich-cho-doi-soat', ['bankReviews' => $reviews->get(123)])->render();
        $this->assertStringContainsString('100.000 ₫', $html);
        $this->assertStringContainsString('chưa được ghi nhận', $html);
        $this->assertEquals(0, DB::table('tbl_booking')->value('amountPaid'));
        $this->assertSame(0, DB::table('tbl_payment_receipts')->count());
    }

    public function test_review_notice_disappears_after_matching_manual_receipt(): void
    {
        $tx = $this->transaction(['amount_in' => 100000]);
        app(\App\Services\QuyTrinhDatTour::class)->recordPayment(123, 100000, 'bank-transfer', 'admin',
            $tx['reference_number'], 'Manual reconciliation', (string) Str::uuid());
        $this->sync([$tx]);
        $this->assertTrue(\App\Services\GiaoDichChoDoiSoat::forBookings([123])->isEmpty());
        $this->assertSame('review', DB::table('tbl_sepay_transactions')->value('status'));
    }

    public function test_review_views_compile_and_legacy_schema_is_supported(): void
    {
        foreach (['clients/tour-da-dat', 'admin/partials/danh-sach-dat-tour', 'admin/partials/quy-trinh-dat-tour'] as $file) {
            $compiled = app('blade.compiler')->compileString(file_get_contents(resource_path('views/'.$file.'.blade.php')));
            $this->assertNotEmpty(token_get_all($compiled, TOKEN_PARSE));
        }
        Schema::drop('tbl_sepay_transactions');
        $this->assertTrue(\App\Services\GiaoDichChoDoiSoat::forBookings([123])->isEmpty());
    }

    public function test_malformed_response_does_not_advance_checkpoint(): void
    {
        Http::fake(['userapi.sepay.vn/*' => Http::response(['status' => 'success', 'data' => []])]);
        $this->artisan('sepay:sync')->assertExitCode(1);
        $this->assertSame(0, DB::table('tbl_sepay_sync')->count());
        $this->assertSame(0, DB::table('tbl_payment_receipts')->count());
    }

    public function test_reference_already_recorded_manually_is_not_paid_again(): void
    {
        DB::table('tbl_payment_receipts')->insert(['bookingId' => 123, 'requestToken' => (string) Str::uuid(),
            'amount' => 200000, 'method' => 'bank-transfer', 'staff' => 'admin', 'reference' => 'FT-MANUAL',
            'note' => 'manual', 'created_at' => now()]);
        $this->assertSame(1, $this->sync([$this->transaction(['reference_number' => 'FT-MANUAL'])])['review']);
        $this->assertSame(1, DB::table('tbl_payment_receipts')->count());
    }

    public function test_failure_after_receipt_rolls_back_import_and_payment_together(): void
    {
        $workflow = \Mockery::mock(\App\Services\QuyTrinhDatTour::class)->makePartial();
        $workflow->shouldReceive('transition')->once()->andThrow(new \RuntimeException('Simulated database failure'));
        $this->app->instance(\App\Services\QuyTrinhDatTour::class, $workflow);
        try {
            $this->sync([$this->transaction()]);
            $this->fail('Expected workflow failure');
        } catch (\RuntimeException $e) {
            $this->assertSame('Simulated database failure', $e->getMessage());
        }
        $this->assertSame(0, DB::table('tbl_payment_receipts')->count());
        $this->assertSame(0, DB::table('tbl_sepay_transactions')->count());
        $this->assertSame(0, DB::table('tbl_sepay_sync')->count());
        $this->assertEquals(0, DB::table('tbl_booking')->value('amountPaid'));
    }

    public function test_account_lookup_is_read_only_and_does_not_display_token(): void
    {
        Http::fake(['userapi.sepay.vn/*' => Http::response($this->response([
            ['id' => $this->account, 'bank_code' => 'MB', 'account_number' => '0123456789', 'active' => 1],
        ]))]);
        $this->artisan('sepay:accounts')->doesntExpectOutput('fake-token')->assertExitCode(0);
        Http::assertSent(fn ($request) => str_contains($request->url(), '/v2/bank-accounts'));
        $this->assertSame(0, DB::table('tbl_sepay_transactions')->count());
    }

    public function test_admin_page_requires_login_and_renders_escaped_transaction_content(): void
    {
        $this->get('/admin/bank-transactions')->assertRedirect(route('admin.login'));
        $this->sync([$this->transaction(['transaction_content' => '<script>alert(1)</script>'])]);
        $this->withAdminSession(['admin' => 'admin'])->get('/admin/bank-transactions')->assertOk()
            ->assertSee('Cần đối soát')->assertSee('&lt;script&gt;alert(1)&lt;/script&gt;', false)
            ->assertDontSee('<script>alert(1)</script>', false);
    }

    public function test_bank_filters_counts_and_drawer_are_read_only(): void
    {
        Schema::table('tbl_booking', function (Blueprint $table) {
            $table->string('fullName')->default('Khách kiểm thử');
        });
        foreach (['review', 'approved', 'excess', 'settled'] as $status) {
            DB::table('tbl_sepay_transactions')->insert([
                'transactionId'=>(string) Str::uuid(), 'bankAccountId'=>$this->account,
                'accountNumber'=>'0123456789', 'amount'=>100000, 'bookingId'=>123,
                'reference'=>'FILTER-'.$status, 'content'=>'Filter sample',
                'transactionAt'=>now(), 'status'=>$status, 'reason'=>'Test record',
            ]);
        }
        $response = $this->withAdminSession(['admin'=>'admin'])
            ->get('/admin/bank-transactions?q=FILTER&status=review&from=2026-10-15&to=2026-10-15');
        $response->assertOk()->assertSee('bank-confirm', false)->assertSee('bank-action-form', false)
            ->assertSee('FILTER-review')->assertDontSee('FILTER-approved')
            ->assertDontSee('0123456789');
        $this->assertSame(1, $response->viewData('transactions')->total());
        $this->assertEquals(4, $response->viewData('counts')->sum());
        $this->get('/admin/bank-transactions?from=2026-10-16&to=2026-10-15')
            ->assertSessionHasErrors('to');
        $this->assertSame(0, DB::table('tbl_payment_receipts')->count());
        $this->assertSame(0, DB::table('tbl_sepay_allocations')->count());
        Http::assertNothingSent();
    }

    public function test_partial_full_plan_accumulates_and_confirms_only_at_full_amount(): void
    {
        DB::table('tbl_booking')->update(['paymentPlan' => 'full']);
        $first = $this->transaction(['amount_in' => 600000]);
        $second = $this->transaction(['amount_in' => 400000]);
        $this->assertSame(1, $this->sync([$first])['approved']);
        $this->assertEquals(600000, DB::table('tbl_booking')->value('amountPaid'));
        $this->assertSame('b', DB::table('tbl_booking')->value('bookingStatus'));
        try {
            app(\App\Services\QuyTrinhDatTour::class)->transition(123, 'y');
            $this->fail('Full payment plan must not be confirmed at deposit threshold');
        } catch (\Illuminate\Validation\ValidationException $e) {
            $this->assertArrayHasKey('booking', $e->errors());
        }
        $this->sync([$first, $second]);
        $this->assertEquals(1000000, DB::table('tbl_booking')->value('amountPaid'));
        $this->assertSame('y', DB::table('tbl_booking')->value('bookingStatus'));
        $this->assertSame(2, DB::table('tbl_sepay_allocations')->count());
        $this->assertSame(2, $this->sync([$first, $second])['duplicate']);
    }

    public function test_partial_deposit_is_kept_after_deadline_and_confirms_at_deposit_total(): void
    {
        $first = $this->transaction(['amount_in' => 100000]);
        $this->sync([$first]);
        $this->assertSame('pending', DB::table('tbl_booking')->value('depositStatus'));
        DB::table('tbl_booking')->update(['depositDueAt' => now()->subMinute()]);
        $this->assertFalse(app(\App\Services\QuyTrinhDatTour::class)->expire(123));
        DB::table('tbl_booking')->update(['depositDueAt' => now()->addDay()]);
        $this->sync([$this->transaction(['amount_in' => 100000])]);
        $this->assertEquals(200000, DB::table('tbl_booking')->value('amountPaid'));
        $this->assertSame('y', DB::table('tbl_booking')->value('bookingStatus'));
        $this->assertSame('n', DB::table('tbl_checkout')->value('paymentStatus'));
    }

    public function test_excess_is_separate_and_can_be_resolved_without_reducing_receipts(): void
    {
        $tx = $this->transaction(['amount_in' => 1200000]);
        $this->assertSame(1, $this->sync([$tx])['excess']);
        $this->assertEquals(1000000, DB::table('tbl_payment_receipts')->sum('amount'));
        $this->assertEquals(200000, DB::table('tbl_sepay_allocations')->value('excessAmount'));
        $this->assertEquals(200000, \App\Services\GiaoDichChoDoiSoat::excessForBooking(123)->sum('excessAmount'));
        $service = app(\App\Services\GhiNhanGiaoDichSePay::class);
        $id = DB::table('tbl_sepay_transactions')->value('id');
        $service->resolveExcess($id, 'admin', 'Refund confirmed by external bank reference FT123');
        $service->resolveExcess($id, 'admin', 'Duplicate submission must not change money');
        $this->assertSame('settled', DB::table('tbl_sepay_transactions')->value('status'));
        $this->assertTrue(\App\Services\GiaoDichChoDoiSoat::excessForBooking(123)->isEmpty());
        $this->assertEquals(1000000, DB::table('tbl_booking')->value('amountPaid'));
        $this->assertSame(1, $this->sync([$tx])['duplicate']);
        $this->assertSame(1, $this->sync([$this->transaction(['amount_in' => 1000000])])['excess']);
        $this->assertEquals(1000000, DB::table('tbl_payment_receipts')->sum('amount'));
    }

    public function test_admin_assigns_wrong_content_once_with_audit_and_cannot_move_it(): void
    {
        $tx = $this->transaction(['transaction_content' => 'Wrong payment description', 'amount_in' => 100000]);
        $this->sync([$tx]);
        $id = DB::table('tbl_sepay_transactions')->value('id');
        $payload = ['bookingId' => 123, 'note' => 'Verified sender and booking with customer', 'confirmed' => '1'];
        $url = route('admin.sepay.assign', $id);
        $this->post($url, $payload)->assertRedirect(route('admin.login'));
        $this->withAdminSession(['admin' => 'admin'])->post($url, $payload)->assertRedirect(route('admin.sepay'));
        $this->post($url, $payload)->assertRedirect(route('admin.sepay'));
        $this->assertEquals(100000, DB::table('tbl_booking')->value('amountPaid'));
        $this->assertSame(1, DB::table('tbl_payment_receipts')->count());
        $this->assertSame('Admin: admin', DB::table('tbl_sepay_allocations')->value('actor'));
        $this->post($url, array_replace($payload, ['bookingId' => 999]))->assertSessionHasErrors('transaction');
        $this->assertSame(1, $this->sync([$tx])['duplicate']);
    }

    public function test_existing_manual_receipt_is_linked_without_collecting_again(): void
    {
        $tx = $this->transaction(['amount_in' => 100000]);
        app(\App\Services\QuyTrinhDatTour::class)->recordPayment(123, 100000, 'bank-transfer', 'admin',
            $tx['reference_number'], 'Existing manual payment', (string) Str::uuid());
        $this->assertSame(1, $this->sync([$tx])['review']);
        app(\App\Services\GhiNhanGiaoDichSePay::class)->apply(DB::table('tbl_sepay_transactions')->value('id'), 123,
            'Admin: admin', 'Verified matching existing receipt', true);
        $this->assertSame(1, DB::table('tbl_payment_receipts')->count());
        $this->assertEquals(100000, DB::table('tbl_booking')->value('amountPaid'));
        $this->assertNotNull(DB::table('tbl_sepay_allocations')->value('receiptId'));
    }

    public function test_direct_manual_collection_cannot_duplicate_imported_transaction(): void
    {
        $tx = $this->transaction(['amount_in' => 100000]);
        $this->sync([$tx]);
        $this->expectException(\Illuminate\Validation\ValidationException::class);
        app(\App\Services\QuyTrinhDatTour::class)->recordPayment(123, 100000, 'bank-transfer', 'admin',
            $tx['reference_number'], 'Accidental duplicate collection', (string) Str::uuid());
    }

    public function test_missing_allocation_schema_blocks_sync_before_http_request(): void
    {
        Schema::drop('tbl_sepay_allocations');
        $this->artisan('sepay:sync')->assertExitCode(1);
        Http::assertNothingSent();
    }

    public function test_manual_assignment_does_not_reopen_cancelled_booking(): void
    {
        $this->sync([$this->transaction(['transaction_content' => 'Unmatched transfer'])]);
        DB::table('tbl_booking')->update(['bookingStatus' => 'c']);
        $id = DB::table('tbl_sepay_transactions')->value('id');
        $this->withAdminSession(['admin' => 'admin'])->post(route('admin.sepay.assign', $id), [
            'bookingId' => 123, 'note' => 'Verified transfer but order cancelled', 'confirmed' => '1',
        ])->assertSessionHasErrors('transaction');
        $this->assertSame('c', DB::table('tbl_booking')->value('bookingStatus'));
        $this->assertSame(0, DB::table('tbl_payment_receipts')->count());
        $this->assertSame(0, DB::table('tbl_sepay_allocations')->count());
    }

    public function test_manual_actions_require_confirmation_and_excess_resolution_requires_admin(): void
    {
        $this->sync([$this->transaction(['amount_in' => 1200000])]);
        $id = DB::table('tbl_sepay_transactions')->value('id');
        $url = route('admin.sepay.resolve-excess', $id);
        $this->post($url, ['note' => 'Returned outside system', 'confirmed' => '1'])->assertRedirect(route('admin.login'));
        $this->withAdminSession(['admin' => 'admin'])->post($url, ['note' => 'Returned outside system'])->assertSessionHasErrors('confirmed');
        $this->assertNull(DB::table('tbl_sepay_allocations')->value('excessResolvedAt'));
        $this->post($url, ['note' => 'Returned outside system bank reference FT999', 'confirmed' => '1'])->assertRedirect(route('admin.sepay'));
        $this->assertNotNull(DB::table('tbl_sepay_allocations')->value('excessResolvedAt'));
    }

    public function test_legacy_approved_transaction_cannot_be_collected_again(): void
    {
        $this->sync([$this->transaction()]);
        DB::table('tbl_sepay_allocations')->delete(); // simulate an approved transaction predating the new ledger
        $id = DB::table('tbl_sepay_transactions')->value('id');
        $this->withAdminSession(['admin' => 'admin'])->post(route('admin.sepay.assign', $id), [
            'bookingId' => 123, 'note' => 'Attempt to relink legacy approved record', 'confirmed' => '1',
        ])->assertSessionHasErrors('transaction');
        $this->assertSame(1, DB::table('tbl_payment_receipts')->count());
        $this->assertEquals(200000, DB::table('tbl_booking')->value('amountPaid'));
    }
}
