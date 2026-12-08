<?php
namespace Tests\Feature;

use Tests\TestCase;
use App\Services\{GhiNhanHoanTien, DoanhThuThanhToan};
use Illuminate\Support\Facades\{DB, Schema, Http};
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class RefundLedgerTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Http::preventStrayRequests(); Http::fake();
        $this->travelTo(\Carbon\Carbon::parse('2026-10-17 12:00:00'));
        Schema::create('tbl_booking', function (Blueprint $t) {
            $t->increments('bookingId'); $t->integer('userId')->default(10); $t->string('bookingStatus')->default('c');
            $t->string('refundStatus')->default('pending'); $t->text('cancelNote')->nullable();
            $t->integer('amountPaid')->default(1000); $t->dateTime('bookingDate')->default('2026-01-01 10:00:00');
        });
        Schema::create('tbl_checkout', function (Blueprint $t) {
            $t->integer('bookingId'); $t->integer('amount')->default(1000); $t->string('paymentStatus')->default('y'); $t->dateTime('paymentDate')->nullable();
        });
        Schema::create('tbl_payment_receipts', function (Blueprint $t) {
            $t->increments('id'); $t->integer('bookingId'); $t->integer('amount'); $t->boolean('isDemo')->default(false);
            $t->string('staff')->default('staff'); $t->timestamp('created_at');
        });
        (require database_path('migrations/2026_10_17_000001_create_booking_refunds.php'))->up();
        DB::table('tbl_booking')->insert(['bookingId'=>1]);
        DB::table('tbl_checkout')->insert(['bookingId'=>1]);
        DB::table('tbl_payment_receipts')->insert(['bookingId'=>1,'amount'=>1000,'created_at'=>'2026-01-10 12:00:00']);
    }
    private function data(array $changes=[]): array
    {
        return array_merge(['amount'=>700,'reference'=>'MB-REFUND-1','refundedAt'=>'2026-10-16','note'=>'Final settlement verified',
            'requestToken'=>(string)Str::uuid(),'confirmed'=>1],$changes);
    }
    private function reject(array $data, int $id=1): void
    {
        try { app(GhiNhanHoanTien::class)->record($id,$data,'Admin: tester'); $this->fail('Expected rejection'); }
        catch (ValidationException $e) { $this->assertNotEmpty($e->errors()); }
    }
    public function test_actual_refund_is_recorded_once_without_altering_receipts(): void
    {
        $data=$this->data();
        foreach ([1,2] as $_) app(GhiNhanHoanTien::class)->record(1,$data,'Admin: tester');
        $this->assertSame(1,DB::table('tbl_booking_refunds')->count());
        $this->assertEquals(1000,DB::table('tbl_booking')->value('amountPaid'));
        $this->assertEquals(1000,DB::table('tbl_payment_receipts')->sum('amount'));
        $this->assertSame('resolved',DB::table('tbl_booking')->value('refundStatus'));
        $report=app(DoanhThuThanhToan::class);
        $this->assertSame(700,$report->refundSummary()['refundedAmount']);
        $this->assertEquals(300,$report->realReceipts()->sum('amount')-$report->refundSummary()['refundedAmount']);
        $this->assertSame(700,$report->monthlyRefunds(2026)[9]);
        $this->assertEquals(1000,$report->monthly(2026)[0]);
        $this->reject($this->data());
        Http::assertNothingSent();
    }
    public function test_invalid_refunds_are_rejected_before_writes(): void
    {
        foreach ([['amount'=>1001],['amount'=>-1],['amount'=>1.5],['reference'=>''],['refundedAt'=>'2026-10-18'],['refundedAt'=>'2025-12-31'],['confirmed'=>0]] as $changes) $this->reject($this->data($changes));
        DB::table('tbl_booking')->update(['bookingStatus'=>'y']); $this->reject($this->data());
        DB::table('tbl_booking')->update(['bookingStatus'=>'c']);
        DB::table('tbl_payment_receipts')->update(['isDemo'=>true]); $this->reject($this->data());
        $this->assertSame(0,DB::table('tbl_booking_refunds')->count());
        $this->assertSame('pending',DB::table('tbl_booking')->value('refundStatus'));
    }
    public function test_zero_refund_is_explicit_and_does_not_reduce_balance(): void
    {
        app(GhiNhanHoanTien::class)->record(1,$this->data(['amount'=>0,'reference'=>null,'note'=>'Retained under cancellation agreement']),'Admin: tester');
        $this->assertSame(0,app(DoanhThuThanhToan::class)->refundSummary()['refundedAmount']);
        $this->assertSame('resolved',DB::table('tbl_booking')->value('refundStatus'));
    }
    public function test_legacy_unknown_refund_is_not_inferred_and_can_be_backfilled(): void
    {
        DB::table('tbl_booking')->update(['refundStatus'=>'resolved']);
        DB::table('tbl_payment_receipts')->delete();
        $this->assertSame(1,app(DoanhThuThanhToan::class)->refundSummary()['legacyRefundUnknown']);
        app(GhiNhanHoanTien::class)->record(1,$this->data(),'Admin: tester');
        $this->assertEquals(1,DB::table('tbl_booking_refunds')->value('legacyBackfill'));
        $this->assertSame(0,app(DoanhThuThanhToan::class)->refundSummary()['legacyRefundUnknown']);
    }
    public function test_bank_reference_cannot_be_used_for_another_order(): void
    {
        app(GhiNhanHoanTien::class)->record(1,$this->data(),'Admin: tester');
        DB::table('tbl_booking')->insert(['bookingId'=>2]); DB::table('tbl_checkout')->insert(['bookingId'=>2]);
        $this->reject($this->data(['reference'=>'mb-refund-1']),2);
        $this->assertSame(1,DB::table('tbl_booking_refunds')->count());
    }
    public function test_missing_migration_stops_writes_and_reports_incomplete_data(): void
    {
        Schema::drop('tbl_booking_refunds');
        $this->reject($this->data());
        $this->assertFalse(app(DoanhThuThanhToan::class)->refundSummary()['refundLedgerReady']);
    }
    public function test_failure_after_ledger_insert_rolls_back_everything(): void
    {
        DB::statement("CREATE TRIGGER fail_refund_update BEFORE UPDATE ON tbl_booking BEGIN SELECT RAISE(ABORT, 'test failure'); END");
        try { app(GhiNhanHoanTien::class)->record(1,$this->data(),'Admin: tester'); $this->fail('Expected rollback'); }
        catch (\Illuminate\Database\QueryException $e) {
            $this->assertSame(0, DB::table('tbl_booking_refunds')->count());
            $this->assertSame('pending', DB::table('tbl_booking')->value('refundStatus'));
        }
    }

    public function test_http_requires_admin_and_explicit_confirmation(): void
    {
        $data=array_merge($this->data(),['bookingId'=>1]);
        $this->postJson('/admin/resolve-refund',$data)->assertRedirect(route('admin.login'));
        $this->withAdminSession(['admin'=>'tester'])->postJson('/admin/resolve-refund',array_merge($data,['confirmed'=>0]))->assertUnprocessable();
        $this->post('/admin/resolve-refund',$data)->assertRedirect(route('admin.booking-detail',['id'=>1]))->assertSessionHasNoErrors();
    }
}
