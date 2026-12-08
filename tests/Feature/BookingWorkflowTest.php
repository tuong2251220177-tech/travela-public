<?php

namespace Tests\Feature;

use App\Services\QuyTrinhDatTour;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class BookingWorkflowTest extends TestCase
{
    public function test_booking_quick_filters_count_real_orders_before_status_filtering(): void
    {
        $booking = $this->workflow->create(10, $this->data(), $this->passengers());
        DB::table('tbl_booking')->where('bookingId', $booking->bookingId)->update(['cancelStatus'=>'pending', 'refundStatus'=>'pending']);
        $controller = app(\App\Http\Controllers\admin\DieuKhienQuanLyDatTour::class);
        $view = $controller->index(\Illuminate\Http\Request::create('/admin/booking', 'GET', ['attention'=>'review']));
        $this->assertSame(1, $view->getData()['quickCounts']['all']);
        $this->assertSame(1, $view->getData()['quickCounts']['review']);
        $this->assertSame(1, $view->getData()['bookings']->total());
        $confirmed = $controller->index(\Illuminate\Http\Request::create('/admin/booking', 'GET', ['status'=>'y']));
        $this->assertSame(1, $confirmed->getData()['quickCounts']['all']);
        $this->assertSame(0, $confirmed->getData()['quickCounts']['confirmed']);
        $this->assertSame(0, $confirmed->getData()['bookings']->total());
    }

    public function test_admin_booking_list_filters_and_renders_real_booking_data(): void
    {
        Schema::create('tbl_contact', function (Blueprint $table) {
            $table->increments('contactId');
            $table->string('isReply')->default('n');
        });
        $booking = $this->workflow->create(10, $this->data(), $this->passengers());
        $controller = app(\App\Http\Controllers\admin\DieuKhienQuanLyDatTour::class);
        $request = \Illuminate\Http\Request::create('/admin/booking', 'GET', ['q'=>'#'.$booking->bookingId, 'payment'=>'unpaid', 'to'=>now()->toDateString()]);
        $view = $controller->index($request);
        $this->assertSame(1, $view->getData()['bookings']->total());
        $html = $view->with('errors', new \Illuminate\Support\ViewErrorBag())->render();
        $this->assertStringContainsString('booking-list-table', $html);
        $this->assertStringContainsString('Xem chi tiết', $html);
        $this->assertStringNotContainsString('confirm-booking', $html);
        $empty = $controller->index(\Illuminate\Http\Request::create('/admin/booking', 'GET', ['payment'=>'paid']));
        $this->assertSame(0, $empty->getData()['bookings']->total());
    }

    public function test_cancelled_booking_list_does_not_request_remaining_payment(): void
    {
        $booking = $this->workflow->create(10, $this->data(), $this->passengers());
        DB::table('tbl_booking')->where('bookingId', $booking->bookingId)->update(['bookingStatus'=>'c']);
        $controller = app(\App\Http\Controllers\admin\DieuKhienQuanLyDatTour::class);
        $view = $controller->index(\Illuminate\Http\Request::create('/admin/booking', 'GET', ['status'=>'c']));
        $this->assertSame(1, $view->getData()['bookings']->total());
        Schema::create('tbl_contact', function (Blueprint $table) {
            $table->increments('contactId');
            $table->string('isReply')->default('n');
        });
        $html = $view->with('errors', new \Illuminate\Support\ViewErrorBag())->render();
        $this->assertStringContainsString('Xem đối soát', $html);
        $this->assertStringNotContainsString('Còn phải thu:', $html);
    }

    public function test_booking_detail_layout_preserves_workflow_and_stored_total(): void
    {
        Schema::create('tbl_contact', function (Blueprint $table) {
            $table->increments('contactId');
            $table->string('isReply')->default('n');
        });
        $booking = $this->workflow->create(10, $this->data(), $this->passengers());
        $invoice = app(\App\Models\admin\DuLieuDatTour::class)->getInvoiceBooking($booking->bookingId);
        $invoice->destination = 'Điểm đến kiểm tra';
        $html = view('admin.chi-tiet-dat-tour', [
            'invoice_booking'=>$invoice, 'title'=>'Chi tiết đơn đặt',
            'passengers'=>app(\App\Models\admin\DuLieuDatTour::class)->getBookingPassengers($booking->bookingId),
            'receipts'=>collect(), 'proofs'=>collect(), 'errors'=>new \Illuminate\Support\ViewErrorBag(),
        ])->render();
        $this->assertStringContainsString('booking-detail-grid', $html);
        $this->assertStringContainsString('id="booking-workflow"', $html);
        $this->assertStringContainsString('payment-receipt-form', $html);
        $this->assertStringContainsString('id="booking-passenger-1"', $html);
        $this->assertStringContainsString(number_format($booking->totalPrice, 0, ',', '.'), $html);
        $this->assertStringNotContainsString('Tax (0%)', $html);
    }

    public function test_each_passenger_has_their_own_nationality_and_document(): void
    {
        (require database_path('migrations/2026_10_26_000002_add_passenger_languages.php'))->up();
        (require database_path('migrations/2026_10_26_000003_add_passenger_documents.php'))->up();
        $people = [
            array_merge($this->passengers()[0], ['nationality'=>'Việt Nam','documentType'=>'cccd','documentNumber'=>'001234567890']),
            array_merge($this->passengers()[0], ['fullName'=>'Second passenger','nationality'=>'Hàn Quốc','documentType'=>'passport','documentNumber'=>'M12345678']),
        ];
        $booking = $this->workflow->create(10,$this->data(['numAdults'=>2,'numChildren'=>0]),$people);
        $this->assertDatabaseHas('tbl_booking_passengers',['bookingId'=>$booking->bookingId,'passengerNumber'=>1,'nationality'=>'Việt Nam','documentNumber'=>'001234567890']);
        $this->assertDatabaseHas('tbl_booking_passengers',['bookingId'=>$booking->bookingId,'passengerNumber'=>2,'nationality'=>'Hàn Quốc','documentNumber'=>'M12345678']);
    }

    private QuyTrinhDatTour $workflow;
    protected function setUp(): void
    {
        parent::setUp();
        config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:']);
        DB::purge('sqlite');
        config(['transfer_ocr.enabled' => false]);
        config(['sepay.enabled' => false]);
        Schema::create('tbl_users', function (Blueprint $t) {
            $t->increments('userId');
            $t->string('userName');
            $t->string('fullName')->nullable();
        });
        DB::table('tbl_users')->insert([
            ['userId' => 10, 'userName' => 'customer', 'fullName' => 'Customer'],
            ['userId' => 11, 'userName' => 'other', 'fullName' => 'Other customer'],
        ]);
        Schema::create('tbl_tours', function (Blueprint $t) {
            $t->increments('tourId'); $t->string('title')->default('Tour thử');
            $t->boolean('availability')->default(true); $t->integer('quantity');
            $t->double('priceAdult'); $t->double('priceChild');
            $t->dateTime('startDate'); $t->dateTime('endDate');
        });
        Schema::create('tbl_booking', function (Blueprint $t) {
            $t->increments('bookingId'); $t->integer('tourId'); $t->integer('userId');
            foreach (['fullName', 'email', 'phoneNumber', 'address', 'bookingStatus', 'depositStatus'] as $name) $t->string($name);
            $t->integer('numAdults'); $t->integer('numChildren');
            $t->double('totalPrice'); $t->double('depositAmount');
            $t->dateTime('bookingDate'); $t->dateTime('depositDueAt'); $t->dateTime('depositPaidAt')->nullable();
        });
        (require database_path('migrations/2026_09_16_000001_add_booking_workflow_fields.php'))->up();
        Schema::create('tbl_checkout', function (Blueprint $t) {
            $t->increments('checkoutId'); $t->integer('bookingId');
            $t->string('paymentMethod'); $t->string('paymentStatus'); $t->double('amount');
            $t->string('transactionId')->nullable(); $t->dateTime('paymentDate')->nullable();
        });
        Schema::create('tbl_booking_passengers', function (Blueprint $t) {
            $t->increments('id'); $t->integer('bookingId'); $t->integer('passengerNumber');
            foreach (['passengerType', 'fullName', 'email', 'phoneNumber', 'address'] as $name) $t->string($name);
            $t->timestamps();
        });
        DB::table('tbl_tours')->insert(['tourId' => 1, 'quantity' => 3, 'priceAdult' => 1690000, 'priceChild' => 1200000, 'startDate' => now()->addDays(20), 'endDate' => now()->addDays(22)]);
        (require database_path('migrations/2026_09_17_000002_add_booking_payment_receipts.php'))->up();
        (require database_path('migrations/2026_09_17_000003_create_transfer_proofs.php'))->up();
        (require database_path('migrations/2026_10_05_000001_create_transfer_ocr_reviews.php'))->up();
        (require database_path('migrations/2026_10_05_000002_add_ocr_review_details.php'))->up();
        (require database_path('migrations/2026_10_06_000001_create_private_pickups.php'))->up();
        (require database_path('migrations/2026_10_06_000002_add_private_pickup_contact.php'))->up();
        (require database_path('migrations/2026_10_10_000001_free_local_pickup.php'))->up();
        (require database_path('migrations/2026_10_10_000002_add_pickup_map_url.php'))->up();
        (require database_path('migrations/2026_10_10_000003_proof_corrections.php'))->up();
        (require database_path('migrations/2026_10_07_000002_create_booking_notifications.php'))->up();
        (require database_path('migrations/2026_10_09_000001_create_admin_notifications.php'))->up();
        (require database_path('migrations/2026_10_09_000002_create_booking_audit.php'))->up();
        (require database_path('migrations/2026_09_17_000004_create_discount_codes.php'))->up();
        (require database_path('migrations/2026_09_17_000005_add_coupon_visibility_and_user_limit.php'))->up();
        (require database_path('migrations/2026_09_23_000001_add_tour_groups.php'))->up();
        (require database_path('migrations/2026_09_29_000002_add_booking_transport_options.php'))->up();
        (require database_path('migrations/2026_11_15_000001_add_transport_image.php'))->up();
        (require database_path('migrations/2026_09_29_000003_add_booking_payment_plan.php'))->up();
        DB::table('tbl_tours')->update(['minGuests' => 1, 'maxGuests' => 3]);
        (require database_path('migrations/2026_10_17_000001_create_booking_refunds.php'))->up();
        $this->workflow = app(QuyTrinhDatTour::class);
    }

    private function proofImage()
    {
        return \Illuminate\Http\UploadedFile::fake()->createWithContent('proof.png', base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+aL1sAAAAASUVORK5CYII='));
    }

    public function test_full_group_opens_next_group_without_closing_tour(): void
    {
        DB::table('tbl_tours')->update(['quantity' => 0]);
        $first = $this->workflow->create(10, $this->data(['numAdults' => 3]), array_fill(0, 3, $this->passengers()[0]));
        $secondData = $this->data();
        $second = $this->workflow->create(11, $secondData, $this->passengers());
        $this->assertSame(1, (int) $first->groupNumber);
        $this->assertSame(2, (int) $second->groupNumber);
        $this->assertSame($second->bookingId, $this->workflow->create(11, $secondData, $this->passengers())->bookingId);
        $this->assertEquals(1, DB::table('tbl_tours')->value('availability'));
        $this->assertSame(2, DB::table('tbl_booking')->count());
    }

    public function test_many_parties_open_multiple_groups_without_stock_limit(): void
    {
        DB::table('tbl_tours')->update(['quantity' => 0, 'minGuests' => 5, 'maxGuests' => 30]);
        $assigned = [];
        foreach ([28, 5, 25, 7] as $count) {
            $booking = $this->workflow->create(10, $this->data(['numAdults' => $count]), array_fill(0, $count, $this->passengers()[0]));
            $assigned[] = (int) $booking->groupNumber;
        }
        $this->assertSame([1, 2, 2, 3], $assigned);
        $this->assertSame(65, DB::table('tbl_booking_passengers')->count());
        $groups = app(\App\Services\NhomTour::class);
        $this->assertSame(28, $groups->summary(1, 1)->registered);
        $this->assertSame(30, $groups->summary(1, 2)->registered);
        $this->assertSame(7, $groups->summary(1, 3)->registered);
        $this->assertEquals(1, DB::table('tbl_tours')->value('availability'));
        $this->assertEquals(0, DB::table('tbl_tours')->value('quantity'));
        $stats = app(\App\Models\admin\DuLieuBangDieuKhien::class)->getMostTourBooked()->first();
        $this->assertEquals(3, $stats->group_count);
        $this->assertEquals(65, $stats->booked_quantity);
    }

    public function test_under_minimum_group_accepts_booking_but_is_not_ready(): void
    {
        DB::table('tbl_tours')->update(['quantity' => 0, 'minGuests' => 5, 'maxGuests' => 30]);
        $booking = $this->workflow->create(10, $this->data(), $this->passengers());
        $this->workflow->receiveMoney($booking->bookingId);
        $this->workflow->transition($booking->bookingId, 'y');
        $summary = app(\App\Services\NhomTour::class)->summary(1, 1);
        $this->assertSame(1, $summary->confirmed);
        $this->assertFalse($summary->ready);
    }

    public function test_zero_legacy_quantity_does_not_show_sold_out_on_tour_card(): void
    {
        $tour = (object) ['tourId' => 1, 'images' => [], 'quantity' => 0, 'title' => 'Tour Da Lat', 'time' => '3 ngay', 'destination' => 'Da Lat', 'priceAdult' => 1000000];
        $html = view('clients.partials.the-tour-trang-chu', compact('tour'))->render();
        $this->assertStringNotContainsString('Đã hết chỗ', $html);
        $this->assertStringContainsString('Nhận đăng ký theo đoàn', $html);
        $this->assertStringContainsString(route('tour-detail', ['id' => 1]), $html);
    }

    public function test_party_stays_together_and_cancellation_releases_group_capacity(): void
    {
        $party = array_fill(0, 2, $this->passengers()[0]);
        $first = $this->workflow->create(10, $this->data(['numAdults' => 2]), $party);
        $second = $this->workflow->create(11, $this->data(['numAdults' => 2]), $party);
        $this->assertSame(2, (int) $second->groupNumber);
        $this->workflow->requestCancellation($first->bookingId, 10, 'Không thể tham gia');
        $this->workflow->reviewCancellation($first->bookingId, true, 'Đồng ý');
        // A cancelled group can accept a new party without moving existing bookings.
        $third = $this->workflow->create(12, $this->data(), $this->passengers());
        $this->assertSame(2, (int) $third->groupNumber);
        $this->assertSame(2, (int) DB::table('tbl_booking')->where('bookingId', $second->bookingId)->value('groupNumber'));
    }

    public function test_oversized_party_is_rejected_without_writes(): void
    {
        try {
            $this->workflow->create(10, $this->data(['numAdults' => 4]), array_fill(0, 4, $this->passengers()[0]));
            $this->fail('Party must fit one group');
        } catch (ValidationException $e) {
            $this->assertSame(0, DB::table('tbl_booking')->count());
        }
    }

    public function test_minimum_counts_confirmed_guests_only(): void
    {
        DB::table('tbl_tours')->update(['minGuests' => 2]);
        $booking = $this->workflow->create(10, $this->data(['numAdults' => 2]), array_fill(0, 2, $this->passengers()[0]));
        $groups = app(\App\Services\NhomTour::class);
        $this->assertFalse($groups->summary(1, 1)->ready);
        $this->workflow->receiveMoney($booking->bookingId);
        $this->workflow->transition($booking->bookingId, 'y');
        $this->assertTrue($groups->summary(1, 1)->ready);
        $this->assertFalse($groups->summary(1, 2)->ready);
    }

    public function test_guide_guest_list_is_scoped_to_one_group(): void
    {
        $first = $this->workflow->create(10, $this->data(['numAdults' => 3]), array_fill(0, 3, $this->passengers()[0]));
        $second = $this->workflow->create(11, $this->data(), $this->passengers());
        DB::table('tbl_booking')->update(['bookingStatus' => 'y']);
        $model = new \App\Models\guide\DuLieuPhanCongHuongDanVien();
        $this->assertSame([$first->bookingId], $model->getGuestsForTour(1, 1, 1)->pluck('bookingId')->all());
        $this->assertSame([$second->bookingId], $model->getGuestsForTour(1, 2, 2)->pluck('bookingId')->all());
    }

    public function test_deposit_clears_pending_report_and_new_report_preserves_confirmation(): void
    {
        $booking = $this->workflow->create(10, $this->data(), $this->passengers());
        $this->workflow->reportTransfer($booking->bookingId, 10);
        $token = (string) Str::uuid();
        $this->workflow->recordPayment($booking->bookingId, (int) $booking->depositAmount, 'bank-transfer', 'staff', '', 'Cọc', $token);
        $this->assertNull(DB::table('tbl_booking')->value('transferReportedAt'));
        $this->workflow->transition($booking->bookingId, 'y');
        $this->workflow->reportTransfer($booking->bookingId, 10);
        $this->assertNotNull(DB::table('tbl_booking')->value('transferReportedAt'));
        $this->assertSame('y', DB::table('tbl_booking')->value('bookingStatus'));
        // A duplicate receipt must not clear a later report.
        $this->workflow->recordPayment($booking->bookingId, (int) $booking->depositAmount, 'bank-transfer', 'staff', '', 'Cọc', $token);
        $this->assertNotNull(DB::table('tbl_booking')->value('transferReportedAt'));
    }

    public function test_transfer_proof_is_private_and_does_not_mark_payment_paid(): void
    {
        \Illuminate\Support\Facades\Storage::fake('local');
        $booking = $this->workflow->create(10, $this->data(), $this->passengers());
        $this->withSession(['username' => 'customer', 'userId' => 10])->post('/report-transfer', [
            'bookingId' => $booking->bookingId, 'proof' => $this->proofImage(),
        ])->assertRedirect()->assertSessionHasNoErrors();
        $proof = DB::table('tbl_transfer_proofs')->first();
        $this->assertNotNull($proof);
        \Illuminate\Support\Facades\Storage::disk('local')->assertExists($proof->path);
        $this->assertSame('n', DB::table('tbl_checkout')->value('paymentStatus'));
        $this->get('/transfer-proof/' . $proof->id)->assertOk();
        $this->withSession(['username' => 'other', 'userId' => 11])->get('/transfer-proof/' . $proof->id)->assertForbidden();
        $this->withAdminSession(['admin' => 'staff'])->get('/transfer-proof/' . $proof->id)->assertOk();
    }

    public function test_corrected_transfer_proof_preserves_paid_booking_and_history(): void
    {
        \Illuminate\Support\Facades\Storage::fake('local');
        $booking = $this->workflow->create(10, $this->data(), $this->passengers());
        $this->withSession(['username'=>'customer','userId'=>10])->post('/report-transfer', ['bookingId'=>$booking->bookingId,'proof'=>$this->proofImage()])->assertSessionHasNoErrors();
        $this->workflow->receiveMoney($booking->bookingId);
        $before = (array) DB::table('tbl_booking')->first();
        $checkout = (array) DB::table('tbl_checkout')->first();
        $this->post('/report-transfer', ['bookingId'=>$booking->bookingId,'correction'=>1,'proof'=>$this->proofImage()])->assertRedirect()->assertSessionHasNoErrors();
        $this->assertEquals($before, (array) DB::table('tbl_booking')->first());
        $this->assertEquals($checkout, (array) DB::table('tbl_checkout')->first());
        $this->assertSame(2, DB::table('tbl_transfer_proofs')->count());
        $this->withSession(['username'=>'other','userId'=>11])->postJson('/report-transfer', ['bookingId'=>$booking->bookingId,'correction'=>1,'proof'=>$this->proofImage()])->assertNotFound();
        $this->assertSame(2, DB::table('tbl_transfer_proofs')->count());
        $proof = DB::table('tbl_transfer_proofs')->where('isCorrection',true)->first();
        $this->assertSame('pending', $proof->correctionStatus);
        DB::table('tbl_transfer_ocr_reviews')->insert(['proofId'=>$proof->id,'bookingId'=>$booking->bookingId,'status'=>'pending','reason'=>'Needs review','created_at'=>now()]);
        $url = '/admin/proof-corrections/'.$proof->id;
        $this->post($url, ['decision'=>'resubmit','note'=>'Please send a clearer image'])->assertRedirect('/admin/login');
        $this->withAdminSession(['admin'=>'staff'])->post($url, ['decision'=>'resubmit','note'=>'Please send a clearer image'])->assertRedirect()->assertSessionHasNoErrors();
        $this->assertSame('resubmit', DB::table('tbl_transfer_proofs')->where('id',$proof->id)->value('correctionStatus'));
        $this->assertSame('rejected', DB::table('tbl_transfer_ocr_reviews')->where('proofId',$proof->id)->value('status'));
        $this->postJson($url, ['decision'=>'checked','note'=>'Already checked image'])->assertUnprocessable();
        $this->assertEquals($before, (array) DB::table('tbl_booking')->first());
        $this->assertEquals($checkout, (array) DB::table('tbl_checkout')->first());
    }

    public function test_invalid_transfer_proof_is_rejected_without_writes(): void
    {
        $booking = $this->workflow->create(10, $this->data(), $this->passengers());
        $this->withSession(['username' => 'customer', 'userId' => 10])->postJson('/report-transfer', [
            'bookingId' => $booking->bookingId,
            'proof' => \Illuminate\Http\UploadedFile::fake()->createWithContent('proof.png', '<script>invalid</script>'),
        ])->assertUnprocessable()->assertJsonValidationErrors('proof');
        $this->assertSame(0, DB::table('tbl_transfer_proofs')->count());
    }

    private function data(array $extra = []): array
    {
        return array_replace(['tourId' => 1, 'numAdults' => 1, 'numChildren' => 0, 'bookingToken' => (string) Str::uuid(), 'payment' => 'bank-transfer'], $extra);
    }

    public function test_admin_generates_unique_codes_with_requested_rules(): void
    {
        Schema::create('tbl_contact', function (Blueprint $t) { $t->increments('contactId'); $t->string('isReply'); });
        $this->withAdminSession(['admin' => 'staff'])->post('/admin/coupons', [
            'quantity' => 3, 'prefix' => 'SUMMER', 'type' => 'percent', 'value' => 15,
            'isPublic' => 0, 'perUserLimit' => 1,
            'minTotal' => 1000000, 'maxDiscount' => 200000, 'usageLimit' => 2,
            'expiresAt' => now()->addDays(10)->toDateString(),
        ])->assertRedirect()->assertSessionHasNoErrors();
        $codes = DB::table('tbl_coupons')->where('createdBy', 'staff')->get();
        $this->assertCount(3, $codes);
        $this->assertCount(3, $codes->pluck('code')->unique());
        $this->assertStringStartsWith('SUMMER-', $codes[0]->code);
        $this->assertEquals(200000, app(\App\Services\DichVuMaGiamGia::class)->discount($codes[0]->code, 2000000, false, 10));
        $this->assertEquals(0, $codes[0]->isPublic);
        $this->assertEquals(1, $codes[0]->perUserLimit);
        $this->get('/admin/coupons')->assertOk()->assertSee($codes[0]->code);
        DB::table('tbl_coupons')->where('id', $codes[0]->id)->update(['active'=>0]);
        DB::table('tbl_coupons')->where('id', $codes[1]->id)->update(['expiresAt'=>now()->subDay()]);
        $response = $this->get('/admin/coupons?q=SUMMER&type=percent&status=active');
        $response->assertOk()->assertSee($codes[2]->code)->assertDontSee($codes[0]->code)
            ->assertDontSee($codes[1]->code)->assertSee('coupon-create', false)->assertSee('coupon-confirm', false);
        $this->assertSame(1, $response->viewData('coupons')->total());
        $this->assertEquals(3, $response->viewData('counts')->sum());
        $this->assertEquals(0, DB::table('tbl_coupons')->where('createdBy','staff')->sum('usedCount'));
        DB::table('tbl_coupons')->where('id', $codes[1]->id)->update(['usedCount'=>2]);
        $this->get('/admin/coupons?q='.$codes[1]->code)->assertOk()
            ->assertSee('Thiết lập: Đang bật')->assertSee('Đã hết hạn · Đã hết lượt');
        $this->get('/admin/coupons?q='.$codes[0]->code)->assertOk()
            ->assertSee('Thiết lập: Đang tắt')->assertSee('Không áp dụng — mã đang tắt');
        $this->get('/admin/coupons?q='.$codes[2]->code)->assertOk()
            ->assertSee('Còn hạn và còn lượt')->assertDontSee('Đã hết hạn · Đã hết lượt');
        $this->get('/admin/coupons?status=invalid')->assertSessionHasErrors('status');
    }

    public function test_coupon_limit_and_duplicate_booking_do_not_double_consume(): void
    {
        DB::table('tbl_coupons')->where('code', 'DISCOUNT10')->update(['usageLimit' => 1]);
        $data = $this->data(['couponCode' => 'discount10']);
        $this->workflow->create(10, $data, $this->passengers());
        $this->workflow->create(10, $data, $this->passengers());
        $this->assertEquals(1, DB::table('tbl_coupons')->where('code', 'DISCOUNT10')->value('usedCount'));
        $this->assertEquals(169000, DB::table('tbl_booking')->value('discountAmount'));
        $this->expectException(ValidationException::class);
        $this->workflow->create(11, $this->data(['couponCode' => 'DISCOUNT10']), $this->passengers());
    }

    public function test_private_coupon_user_limit_is_enforced_on_preview_and_booking(): void
    {
        DB::table('tbl_coupons')->where('code', 'DISCOUNT10')->update(['isPublic' => false, 'perUserLimit' => 1]);
        $data = $this->data(['couponCode' => 'discount10']);
        $first = $this->workflow->create(10, $data, $this->passengers());
        $this->workflow->create(10, $data, $this->passengers());
        $this->assertSame(1, DB::table('tbl_booking')->count());
        $this->withSession(['username' => 'customer', 'userId' => 10])->postJson('/booking/coupon-preview', [
            'tourId' => 1, 'adults' => 1, 'children' => 0, 'code' => 'DISCOUNT10',
        ])->assertUnprocessable()->assertJsonValidationErrors('couponCode');
        try {
            $this->workflow->create(10, $this->data(['couponCode' => 'DISCOUNT10']), $this->passengers());
            $this->fail('User limit must block a second booking');
        } catch (ValidationException $e) { $this->assertSame(1, DB::table('tbl_booking')->count()); }
        $this->workflow->create(11, $this->data(['couponCode' => 'DISCOUNT10']), $this->passengers());
        $this->assertSame(2, DB::table('tbl_booking')->count());
        $this->workflow->requestCancellation($first->bookingId, 10, 'Không thể tham gia');
        $this->workflow->reviewCancellation($first->bookingId, true, 'Đồng ý hủy đơn');
        $this->expectException(ValidationException::class);
        app(\App\Services\DichVuMaGiamGia::class)->discount('DISCOUNT10', 1690000, false, 10);
    }

    public function test_admin_can_change_visibility_but_user_limit_is_always_one(): void
    {
        $id = DB::table('tbl_coupons')->where('code', 'DISCOUNT10')->value('id');
        $this->withAdminSession(['admin' => 'staff'])->post('/admin/coupons/' . $id . '/settings', [
            'isPublic' => 0, 'perUserLimit' => 1,
        ])->assertRedirect()->assertSessionHasNoErrors();
        $coupon = DB::table('tbl_coupons')->where('id', $id)->first();
        $this->assertEquals(0, $coupon->isPublic);
        $this->assertEquals(1, $coupon->perUserLimit);
        $this->postJson('/admin/coupons/' . $id . '/settings', ['isPublic' => 1, 'perUserLimit' => 2])
            ->assertUnprocessable()->assertJsonValidationErrors('perUserLimit');
        $this->postJson('/admin/coupons/' . $id . '/settings', ['isPublic' => 1, 'perUserLimit' => 0])
            ->assertUnprocessable()->assertJsonValidationErrors('perUserLimit');
    }

    public function test_coupon_preview_rejects_reapply_in_same_session_after_activation(): void
    {
        $this->withSession(['username' => 'customer', 'userId' => 10])->postJson('/booking/coupon-preview', [
            'tourId' => 1, 'adults' => 1, 'children' => 0, 'code' => 'DISCOUNT10',
        ])->assertOk()->assertJsonPath('code', 'DISCOUNT10');

        $this->withSession(['username' => 'customer', 'userId' => 10])->postJson('/booking/coupon-preview', [
            'tourId' => 1, 'adults' => 1, 'children' => 0, 'code' => 'DISCOUNT10',
        ])->assertUnprocessable()->assertJsonValidationErrors('couponCode');
    }

    public function test_coupon_preview_uses_server_price_and_does_not_consume_usage(): void
    {
        DB::table('tbl_coupons')->where('code', 'DISCOUNT10')->update(['type' => 'fixed', 'value' => 200000]);
        $this->withSession(['username' => 'customer', 'userId' => 10])->postJson('/booking/coupon-preview', [
            'tourId' => 1, 'adults' => 1, 'children' => 0, 'code' => 'discount10', 'subtotal' => 1,
        ])->assertOk()->assertJsonPath('discount', 200000)->assertJsonPath('total', 1490000);
        $this->assertEquals(0, DB::table('tbl_coupons')->where('code', 'DISCOUNT10')->value('usedCount'));
    }

    public function test_free_pickup_checks_distance_and_never_adds_money(): void
    {
        Schema::table('tbl_tours', function (Blueprint $t) { $t->string('pickupPoint')->nullable(); });
        DB::table('tbl_tours')->update(['pickupPoint'=>'Central bus station']);
        $booking = $this->workflow->create(10, $this->data(['pickupMode'=>'private','pickupAddress'=>'Nearby hotel','pickupGuests'=>1,'pickupMapUrl'=>'https://maps.app.goo.gl/example']), $this->passengers());
        $pickup = DB::table('tbl_private_pickups')->first();
        $this->assertSame('https://maps.app.goo.gl/example', $pickup->mapUrl);
        $this->assertEquals(1, $pickup->freeLocal);
        $this->assertEquals(5, $pickup->radiusKm);
        $url = '/admin/booking/'.$booking->bookingId.'/private-pickup';
        $data = ['decision'=>'confirm','version'=>0,'distanceKm'=>5.01,'distanceVerified'=>1,'pickupAt'=>now()->addDays(19)->format('Y-m-d\TH:i'),'adminNote'=>'Driver at hotel lobby','fee'=>999999];
        $this->post($url, $data)->assertRedirect('/admin/login');
        $this->withAdminSession(['admin' => 'admin'])->postJson($url, $data)->assertUnprocessable();
        $this->assertSame(0, DB::table('tbl_payment_receipts')->count());
        $this->assertEquals(0, DB::table('tbl_private_pickups')->value('fee'));
    }

    public function test_pickup_map_link_rejects_unsafe_and_unrelated_urls(): void
    {
        $rule = new \App\Rules\PickupMapUrl();
        foreach (['https://maps.app.goo.gl/example', 'https://www.google.com/maps/place/Hue', 'https://goo.gl/maps/example'] as $url) $this->assertTrue($rule->passes('mapUrl', $url));
        foreach (['javascript:alert(1)', 'https://google.com.evil.test/maps/a', 'https://example.com', 'https://www.google.com/search?q=test', 'https://user:pass@maps.app.goo.gl/a'] as $url) $this->assertFalse($rule->passes('mapUrl', $url));
    }

    public function test_private_pickup_quote_requires_owner_acceptance_and_adds_fee_once(): void
    {
        $booking = $this->workflow->create(10, $this->data(['pickupMode' => 'private', 'pickupAddress' => 'Test hotel Hanoi', 'pickupGuests' => 1, 'pickupNote' => 'One suitcase']), $this->passengers());
        // Simulate a legacy paid pickup agreement.
        DB::table('tbl_private_pickups')->where('bookingId', $booking->bookingId)->update(['freeLocal'=>false]);
        $this->assertEquals($booking->totalPrice, DB::table('tbl_booking')->value('totalPrice'));
        $this->workflow->receiveMoney($booking->bookingId);
        $quote = ['decision' => 'quote', 'fee' => 200000, 'pickupAt' => now()->addDays(19)->format('Y-m-d\TH:i'), 'adminNote' => 'Car and driver contact at hotel', 'version' => 0];
        $this->post('/admin/booking/'.$booking->bookingId.'/private-pickup', $quote)->assertRedirect('/admin/login');
        $this->withAdminSession(['admin' => 'admin'])->post('/admin/booking/'.$booking->bookingId.'/private-pickup', $quote)->assertRedirect()->assertSessionHasNoErrors();
        $this->assertEquals($booking->totalPrice, DB::table('tbl_booking')->value('totalPrice'));
        $url = '/booking/'.$booking->bookingId.'/private-pickup';
        $this->withSession(['username' => 'other', 'userId' => 11])->postJson($url, ['decision' => 'accept', 'version' => 1])->assertNotFound();
        $this->withSession(['username' => 'owner', 'userId' => 10])->postJson($url, ['decision' => 'accept', 'version' => 2])->assertUnprocessable();
        $this->post($url, ['decision' => 'accept', 'version' => 1])->assertRedirect()->assertSessionHasNoErrors();
        $this->post($url, ['decision' => 'accept', 'version' => 1])->assertRedirect()->assertSessionHasNoErrors();
        $this->assertEquals($booking->totalPrice + 200000, DB::table('tbl_booking')->value('totalPrice'));
        $this->assertEquals($booking->totalPrice + 200000, DB::table('tbl_checkout')->value('amount'));
        $this->assertEquals($booking->depositAmount, DB::table('tbl_booking')->value('depositAmount'));
        $this->assertSame('n', DB::table('tbl_checkout')->value('paymentStatus'));
        $this->assertSame('accepted', DB::table('tbl_private_pickups')->value('status'));
    }

    public function test_private_pickup_decline_and_invalid_guests_do_not_add_money(): void
    {
        try {
            $this->workflow->create(10, $this->data(['pickupMode' => 'private', 'pickupAddress' => 'Hotel Hanoi', 'pickupGuests' => 2]), $this->passengers());
            $this->fail('Pickup guests cannot exceed party size');
        } catch (ValidationException $e) { $this->assertSame(0, DB::table('tbl_booking')->count()); }
        $booking = $this->workflow->create(10, $this->data(['pickupMode' => 'private', 'pickupAddress' => 'Hotel Hanoi', 'pickupGuests' => 1]), $this->passengers());
        // Simulate a legacy paid pickup agreement.
        DB::table('tbl_private_pickups')->where('bookingId', $booking->bookingId)->update(['freeLocal'=>false]);
        $quote = ['decision' => 'quote', 'fee' => 200000, 'pickupAt' => now()->addDays(19)->format('Y-m-d\TH:i'), 'adminNote' => 'Pickup at hotel lobby', 'version' => 0];
        $this->withAdminSession(['admin' => 'admin'])->post('/admin/booking/'.$booking->bookingId.'/private-pickup', $quote)->assertRedirect()->assertSessionHasNoErrors();
        $this->withSession(['username' => 'owner', 'userId' => 10])->post('/booking/'.$booking->bookingId.'/private-pickup', ['decision' => 'decline', 'version' => 1])->assertRedirect()->assertSessionHasNoErrors();
        $this->assertSame('declined', DB::table('tbl_private_pickups')->value('status'));
        $this->assertEquals($booking->totalPrice, DB::table('tbl_booking')->value('totalPrice'));
    }

    public function test_past_pickup_time_has_vietnamese_validation_message(): void
    {
        $data = array_merge($this->passengers()[0], $this->data(), ['agree' => 'on', 'pickupMode' => 'private', 'pickupAddress' => 'Hotel Hanoi', 'pickupGuests' => 1, 'pickupRequestedAt' => now()->subDay()->toDateTimeString()]);
        $this->withSession(['username' => 'customer', 'userId' => 10])->postJson('/create-booking', $data)
            ->assertUnprocessable()->assertJsonPath('errors.pickupRequestedAt.0', 'Giờ đón mong muốn phải sau thời điểm hiện tại. Vui lòng chọn lại hoặc để trống để được tư vấn.');
        $this->assertSame(0, DB::table('tbl_booking')->count());
    }

    public function test_notifications_are_private_and_payment_retry_does_not_duplicate(): void
    {
        $booking = $this->workflow->create(10, $this->data(), $this->passengers());
        $token = (string) \Illuminate\Support\Str::uuid();
        $this->workflow->recordPayment($booking->bookingId, 10000, 'bank-transfer', 'tester', '', 'Test receipt', $token, true);
        $this->workflow->recordPayment($booking->bookingId, 10000, 'bank-transfer', 'tester', '', 'Test receipt', $token, true);
        $this->assertSame(1, DB::table('tbl_booking_notifications')->count());
        $notification = DB::table('tbl_booking_notifications')->first();
        $this->assertStringContainsString('thử nghiệm', $notification->title);
        $this->withSession(['username' => 'other', 'userId' => 11])->get('/thong-bao')->assertOk()->assertDontSee('Test receipt')->assertDontSee($notification->title);
        $this->post('/thong-bao/'.$notification->id.'/open')->assertNotFound();
        $this->assertNull(DB::table('tbl_booking_notifications')->value('readAt'));
        $this->withSession(['username' => 'owner', 'userId' => 10])->get('/thong-bao')->assertOk()->assertSee($notification->title);
        $this->post('/thong-bao/'.$notification->id.'/open')->assertRedirect(route('tour-booked', ['bookingId' => $booking->bookingId]));
        $this->assertNotNull(DB::table('tbl_booking_notifications')->value('readAt'));
    }

    public function test_notification_filters_and_read_actions_are_scoped_to_owner(): void
    {
        $booking = $this->workflow->create(10, $this->data(), $this->passengers());
        $this->workflow->recordPayment($booking->bookingId, 10000, 'bank-transfer', 'tester', '', 'Notification test', (string) \Illuminate\Support\Str::uuid(), true);
        $notification = DB::table('tbl_booking_notifications')->first();
        $this->withSession(['username' => 'other', 'userId' => 11]);
        $this->post('/thong-bao/'.$notification->id.'/read')->assertNotFound();
        $this->post('/thong-bao/read-all')->assertRedirect(route('notifications.index'));
        $this->assertNull(DB::table('tbl_booking_notifications')->where('id', $notification->id)->value('readAt'));
        $this->withSession(['username' => 'owner', 'userId' => 10]);
        $this->get('/thong-bao?filter=unread')->assertOk()->assertSee($notification->title);
        $this->post('/thong-bao/'.$notification->id.'/read', ['filter' => 'unread'])->assertRedirect(route('notifications.index', ['filter' => 'unread']));
        $this->get('/thong-bao?filter=unread')->assertOk()->assertDontSee($notification->title)->assertSee('Bạn đã đọc hết thông báo');
        $this->get('/thong-bao')->assertOk()->assertSee($notification->title);
        DB::table('tbl_booking_notifications')->where('id', $notification->id)->update(['readAt' => null]);
        $this->post('/thong-bao/read-all')->assertRedirect(route('notifications.index'));
        $this->assertNotNull(DB::table('tbl_booking_notifications')->where('id', $notification->id)->value('readAt'));
    }

    public function test_pickup_revision_invalidates_quote_and_cancellation_blocks_admin_quote(): void
    {
        $booking = $this->workflow->create(10, $this->data(['pickupMode' => 'private', 'pickupAddress' => 'Hotel Hanoi', 'pickupGuests' => 1, 'pickupRequestedAt' => now()->addDays(19)->toDateTimeString()]), $this->passengers());
        // Simulate a legacy paid pickup agreement.
        DB::table('tbl_private_pickups')->where('bookingId', $booking->bookingId)->update(['freeLocal'=>false]);
        $this->assertNotNull(DB::table('tbl_private_pickups')->value('contactPhone'));
        $this->assertNotNull(DB::table('tbl_private_pickups')->value('requestedAt'));
        $quote = ['decision' => 'quote', 'fee' => 200000, 'pickupAt' => now()->addDays(19)->format('Y-m-d\TH:i'), 'adminNote' => 'Pickup at hotel lobby', 'version' => 0];
        $this->withAdminSession(['admin' => 'admin'])->post('/admin/booking/'.$booking->bookingId.'/private-pickup', $quote)->assertRedirect()->assertSessionHasNoErrors();
        $url = '/booking/'.$booking->bookingId.'/private-pickup';
        $update = ['decision' => 'update', 'version' => 1, 'address' => 'New hotel Hanoi', 'guests' => 1, 'contactPhone' => '0901234567'];
        $this->withSession(['username' => 'other', 'userId' => 11])->postJson($url.'/update', $update)->assertNotFound();
        $this->withSession(['username' => 'owner', 'userId' => 10])->postJson($url.'/update', array_merge($update, ['guests' => 2]))->assertUnprocessable();
        $this->post($url.'/update', $update)->assertRedirect()->assertSessionHasNoErrors();
        $this->assertSame('pending', DB::table('tbl_private_pickups')->value('status'));
        $this->assertNull(DB::table('tbl_private_pickups')->value('fee'));
        $this->postJson($url, ['decision' => 'accept', 'version' => 1])->assertUnprocessable();
        $this->postJson($url.'/update', $update)->assertUnprocessable();
        $this->post($url.'/update', ['decision' => 'cancel', 'version' => 2])->assertRedirect();
        $this->assertSame('cancelled', DB::table('tbl_private_pickups')->value('status'));
        $this->withAdminSession(['admin' => 'admin'])->postJson('/admin/booking/'.$booking->bookingId.'/private-pickup', array_merge($quote, ['version' => 3]))->assertUnprocessable();
        $this->assertEquals($booking->totalPrice, DB::table('tbl_booking')->value('totalPrice'));
    }

    public function test_ocr_demo_approves_matching_deposit_and_rejects_reused_transaction(): void
    {
        config(['transfer_ocr.enabled' => true]);
        $booking = $this->workflow->create(10, $this->data(), $this->passengers());
        $text = "MB BANK\nCHUYEN TIEN THANH CONG\n".$booking->depositAmount." VND\nTAI KHOAN NHAN: ".config('bank_transfer.account_number')."\nTRAVELA B".$booking->bookingId."\nMA GIAO DICH: DEMO123456";
        $review = app(\App\Services\DuyetAnhThuNghiem::class);
        DB::transaction(fn () => $review->review($booking, 1, hash('sha256', 'image1'), $text));
        $saved = DB::table('tbl_booking')->first();
        $this->assertSame('y', $saved->bookingStatus);
        $this->assertSame((int) $booking->depositAmount, (int) $saved->amountPaid);
        $this->assertSame('n', DB::table('tbl_checkout')->value('paymentStatus'));
        $second = $this->workflow->create(11, $this->data(), $this->passengers());
        DB::transaction(fn () => $review->review($second, 2, hash('sha256', 'image2'), str_replace('TRAVELA B'.$booking->bookingId, 'TRAVELA B'.$second->bookingId, $text)));
        $this->assertSame(1, DB::table('tbl_payment_receipts')->count());
        $this->assertSame('pending', DB::table('tbl_transfer_ocr_reviews')->where('proofId', 2)->value('status'));
    }

    public function test_ocr_demo_upload_full_payment_and_failure_fallback(): void
    {
        config(['transfer_ocr.enabled' => true]);
        \Illuminate\Support\Facades\Storage::fake('local');
        $booking = $this->workflow->create(10, $this->data(['paymentPlan' => 'full']), $this->passengers());
        $text = "MB BANK\nCHUYEN TIEN THANH CONG\n1690000 VND\nTAI KHOAN NHAN: ".config('bank_transfer.account_number')."\nTRAVELA B".$booking->bookingId."\nMA GIAO DICH: FULL123456";
        $this->partialMock(\App\Services\DocAnhChuyenKhoan::class, function ($mock) use ($text) { $mock->shouldReceive('read')->once()->andReturn($text); });
        $this->withSession(['username' => 'customer', 'userId' => 10])->post('/report-transfer', ['bookingId' => $booking->bookingId, 'proof' => $this->proofImage()])->assertRedirect()->assertSessionHasNoErrors();
        $this->assertSame('y', DB::table('tbl_checkout')->value('paymentStatus'));
        $this->assertSame('demo_approved', DB::table('tbl_transfer_ocr_reviews')->value('status'));
        $this->assertSame('OCR DEMO', DB::table('tbl_payment_receipts')->value('staff'));
        $this->partialMock(\App\Services\DocAnhChuyenKhoan::class, function ($mock) use ($text) { $mock->shouldReceive('read')->once()->andReturn($text); });
        $this->post('/report-transfer', ['bookingId'=>$booking->bookingId,'correction'=>1,'proof'=>$this->proofImage()])->assertRedirect()->assertSessionHasNoErrors();
        $this->assertSame('checked', DB::table('tbl_transfer_ocr_reviews')->latest('id')->value('status'));
        $this->assertSame(1, DB::table('tbl_payment_receipts')->count());
        $second = $this->workflow->create(10, $this->data(), $this->passengers());
        $this->partialMock(\App\Services\DocAnhChuyenKhoan::class, function ($mock) { $mock->shouldReceive('read')->once()->andThrow(new \RuntimeException('OCR unavailable')); });
        $this->post('/report-transfer', ['bookingId' => $second->bookingId, 'proof' => $this->proofImage()])->assertRedirect()->assertSessionHasNoErrors();
        $this->assertSame(1, DB::table('tbl_payment_receipts')->count());
        $this->assertSame('pending', DB::table('tbl_transfer_ocr_reviews')->where('bookingId', $second->bookingId)->value('status'));
    }

    public function test_ocr_parser_fails_closed_for_wrong_or_ambiguous_fields(): void
    {
        $reader = app(\App\Services\DocAnhChuyenKhoan::class);
        $text = "MB BANK\nCHUYEN TIEN THANH CONG\n338.000 VND\nTAI KHOAN NHAN: ".config('bank_transfer.account_number')."\nTRAVELA B58\nMA GIAO DICH: ABC123456";
        $this->assertTrue($reader->inspect($text, 58, 338000)['matched']);
        foreach ([str_replace('B58', 'B580', $text), str_replace('338.000', '338.001', $text), str_replace('TAI KHOAN NHAN', 'TAI KHOAN GUI', $text), str_replace('THANH CONG', 'THAT BAI', $text), $text."\n100 VND", ''] as $bad) {
            $this->assertFalse($reader->inspect($bad, 58, 338000)['matched']);
        }
        config(['transfer_ocr.enabled' => true]);
        $this->app->instance('env', 'production');
        $this->assertFalse($reader->enabled());
    }

    public function test_ocr_four_fields_without_transaction_id_and_duplicate_image(): void
    {
        config(['transfer_ocr.enabled' => true]);
        $reader = app(\App\Services\DocAnhChuyenKhoan::class);
        $review = app(\App\Services\DuyetAnhThuNghiem::class);
        foreach ([1, 2, 3] as $index) {
            $booking = $this->workflow->create(10, $this->data(), $this->passengers());
            $text = "Chuyển tiền thành công\n".$booking->depositAmount." VND\n".config('bank_transfer.account_number')."\nTRAVELA B".$booking->bookingId;
            $result = $reader->inspect($text, $booking->bookingId, (int) $booking->depositAmount);
            $this->assertTrue($result['matched'], $result['reason']);
            $this->assertNull($result['reference']);
            DB::transaction(fn () => $review->review($booking, $index, hash('sha256', 'image'.min($index, 2)), $text));
        }
        $this->assertSame(2, DB::table('tbl_payment_receipts')->count());
        $this->assertSame(2, DB::table('tbl_transfer_ocr_reviews')->where('status', 'demo_approved')->count());
        $this->assertSame('pending', DB::table('tbl_transfer_ocr_reviews')->where('proofId', 3)->value('status'));
        $this->assertFalse($reader->inspect("Chuyển tiền thành công\n10,000 VND\n999".config('bank_transfer.account_number')."\nTRAVELA B61", 61, 10000)['matched']);
    }

    public function test_ocr_recognizes_observed_vietnamese_status_without_guessing_numbers(): void
    {
        $reader = app(\App\Services\DocAnhChuyenKhoan::class);
        $text = "Chuyén tién thdnh cöng\n20,000 VND\n0356077270\nTRAVELA B64";
        config(['bank_transfer.account_number' => '0356077270']);
        $this->assertTrue($reader->inspect($text, 64, 20000)['matched']);
        $this->assertFalse($reader->inspect($text, 63, 20000)['matched']);
        $this->assertFalse($reader->inspect($text, 64, 10000)['matched']);
        $this->assertFalse($reader->inspect($text."\nGiao dich khong thanh cong", 64, 20000)['matched']);
    }

    public function test_ocr_amount_formats_and_conflicting_order_numbers(): void
    {
        $reader = app(\App\Services\DocAnhChuyenKhoan::class);
        $suffix = "\n".config('bank_transfer.account_number')."\nTRAVELA B64";
        foreach (['20.000 VND', '20,000 VND', '20 000 VND', '20000 đồng', '20.000 ₫', '20.000đ'] as $amount) {
            $this->assertTrue($reader->inspect("Chuyển tiền thành công\n".$amount.$suffix, 64, 20000)['matched'], $amount);
        }
        foreach (['20.00 VND', '20,000.00 VND', '-20000 VND', '120000 VND', '20.00.000 VND', '20O00 VND', "20000 VND\n10000 VND"] as $amount) {
            $this->assertFalse($reader->inspect("Chuyển tiền thành công\n".$amount.$suffix, 64, 20000)['matched'], $amount);
        }
        $this->assertFalse($reader->inspect("Chuyển tiền thành công\n20000 VND".$suffix."\nTRAVELA B65", 64, 20000)['matched']);
    }

    public function test_ocr_wrong_fields_do_not_record_money_or_confirm_guests(): void
    {
        config(['transfer_ocr.enabled' => true]);
        $booking = $this->workflow->create(10, $this->data(), $this->passengers());
        $valid = "Chuyen tien thanh cong\n".$booking->depositAmount." VND\n".config('bank_transfer.account_number')."\nTRAVELA B".$booking->bookingId;
        $images = [str_replace($booking->depositAmount.' VND', '1 VND', $valid), str_replace('TRAVELA B'.$booking->bookingId, 'TRAVELA B999', $valid), str_replace(config('bank_transfer.account_number'), '9999999999', $valid)];
        foreach ($images as $index => $text) {
            DB::transaction(fn () => app(\App\Services\DuyetAnhThuNghiem::class)->review($booking, $index + 1, hash('sha256', $text), $text));
        }
        $this->assertSame(0, DB::table('tbl_payment_receipts')->count());
        $this->assertEquals(0, DB::table('tbl_booking')->value('amountPaid'));
        $this->assertSame('p', DB::table('tbl_booking')->value('bookingStatus'));
        $this->assertSame(1, DB::table('tbl_booking')->count());
        $this->assertSame(3, DB::table('tbl_transfer_ocr_reviews')->where('status', 'pending')->count());
    }

    public function test_ocr_deposit_then_balance_is_recorded_once_and_history_is_collapsed(): void
    {
        config(['transfer_ocr.enabled' => true]);
        $booking = $this->workflow->create(10, $this->data(), $this->passengers());
        $review = app(\App\Services\DuyetAnhThuNghiem::class);
        foreach ([(int) $booking->depositAmount, (int) $booking->totalPrice - (int) $booking->depositAmount] as $index => $amount) {
            $current = DB::table('tbl_booking')->first();
            $text = "Chuyen tien thanh cong\n".$amount." VND\n".config('bank_transfer.account_number')."\nTRAVELA B".$booking->bookingId;
            DB::transaction(fn () => $review->review($current, $index + 1, hash('sha256', 'payment'.$index), $text));
            $current = DB::table('tbl_booking')->first();
            DB::transaction(fn () => $review->review($current, $index + 10, hash('sha256', 'payment'.$index), $text));
        }
        $this->assertSame(2, DB::table('tbl_payment_receipts')->count());
        $this->assertEquals($booking->totalPrice, DB::table('tbl_booking')->value('amountPaid'));
        $this->assertSame('y', DB::table('tbl_checkout')->value('paymentStatus'));
        $this->assertSame('y', DB::table('tbl_booking')->value('bookingStatus'));
        $this->assertSame(1, DB::table('tbl_booking')->count());
        $html = view('shared.ket-qua-ocr', ['ocrBookingId' => $booking->bookingId])->render();
        $this->assertStringContainsString('OCR đã kiểm tra lại', $html);
        $this->assertStringContainsString('<details>', $html);
        $this->assertStringNotContainsString('<details open', $html);
        $this->assertStringContainsString('Lịch sử đối chiếu (3 lần trước)', $html);
        $this->assertStringContainsString('Đã duyệt thử nghiệm', $html);
        $paidBooking = DB::table('tbl_booking')->first();
        foreach ([(int)$booking->depositAmount => 'checked', 12345 => 'pending', (int)$booking->totalPrice => 'pending'] as $amount => $status) {
            $text = "Chuyen tien thanh cong\n".$amount." VND\n".config('bank_transfer.account_number')."\nTRAVELA B".$booking->bookingId;
            DB::transaction(fn () => $review->review($paidBooking, 100 + $amount, hash('sha256', 'recheck'.$amount), $text));
            $this->assertSame($status, DB::table('tbl_transfer_ocr_reviews')->latest('id')->value('status'));
        }
        $this->assertSame(2, DB::table('tbl_payment_receipts')->count());
        $this->assertEquals((array)$paidBooking, (array)DB::table('tbl_booking')->first());
    }

    public function test_removed_admin_image_review_cannot_record_payment(): void
    {
        config(['transfer_ocr.enabled' => true]);
        \Illuminate\Support\Facades\Storage::fake('local');
        $booking = $this->workflow->create(10, $this->data(), $this->passengers());
        \Illuminate\Support\Facades\Storage::disk('local')->put('proof.png', 'demo proof bytes');
        $proof = DB::table('tbl_transfer_proofs')->insertGetId(['bookingId' => $booking->bookingId, 'path' => 'proof.png', 'created_at' => now()]);
        DB::transaction(fn () => app(\App\Services\DuyetAnhThuNghiem::class)->review($booking, $proof, hash('sha256', 'demo proof bytes'), 'unreadable'));
        $id = DB::table('tbl_transfer_ocr_reviews')->value('id');
        $url = '/admin/transfer-reviews/'.$id;
        $data = ['decision' => 'approve', 'amount' => $booking->depositAmount, 'note' => 'Đã kiểm tra ảnh demo', 'demo_ack' => '1'];
        $this->withAdminSession(['admin' => 'admin'])->post($url, $data)->assertNotFound();
        $this->get('/admin/transfer-reviews')->assertNotFound();
        $this->assertNull(DB::table('tbl_transfer_ocr_reviews')->value('reviewedBy'));
        $this->assertSame('pending', DB::table('tbl_transfer_ocr_reviews')->value('status'));
        $this->assertSame(0, DB::table('tbl_payment_receipts')->count());
    }

    public function test_removed_admin_image_rejection_preserves_existing_review(): void
    {
        config(['transfer_ocr.enabled' => true]);
        $booking = $this->workflow->create(10, $this->data(), $this->passengers());
        DB::transaction(fn () => app(\App\Services\DuyetAnhThuNghiem::class)->review($booking, 1, hash('sha256', 'bad'), 'unreadable'));
        $review = DB::table('tbl_transfer_ocr_reviews')->first();
        $details = json_decode($review->details, true);
        $this->assertCount(4, $details);
        $this->assertFalse($details['amount']['matched']);
        $this->withAdminSession(['admin' => 'admin'])->post('/admin/transfer-reviews/'.$review->id, ['decision' => 'reject', 'note' => 'Ảnh thiếu thông tin'])->assertNotFound();
        $this->assertSame('pending', DB::table('tbl_transfer_ocr_reviews')->value('status'));
        $this->assertSame(0, DB::table('tbl_payment_receipts')->count());
    }

    public function test_real_income_excludes_demo_and_preserves_legacy_payments(): void
    {
        $real = $this->workflow->create(10, $this->data(), $this->passengers());
        $demo = $this->workflow->create(11, $this->data(), $this->passengers());
        $legacy = $this->workflow->create(12, $this->data(), $this->passengers());
        $this->workflow->recordPayment($real->bookingId, 100, 'bank-transfer', 'admin', '', 'Real receipt', (string) Str::uuid());
        $this->workflow->recordPayment($demo->bookingId, 200, 'bank-transfer', 'OCR DEMO', '', 'Demo receipt', (string) Str::uuid(), true);
        DB::table('tbl_checkout')->where('bookingId', $legacy->bookingId)->update(['paymentStatus' => 'y', 'paymentDate' => now()]);
        $income = app(\App\Services\DoanhThuThanhToan::class);
        $this->assertEquals(100 + $legacy->totalPrice, $income->realReceipts()->sum('amount'));
        $this->assertEquals(100 + $legacy->totalPrice, array_sum($income->monthly((int) date('Y'))));
        try {
            $this->workflow->recordPayment($demo->bookingId, 100, 'bank-transfer', 'admin', '', 'Actual money', (string) Str::uuid());
            $this->fail('Must not mix real and simulated payments');
        } catch (ValidationException $e) { $this->assertSame(2, DB::table('tbl_payment_receipts')->count()); }
    }

    public function test_full_payment_selection_requires_actual_receipt_before_marking_paid(): void
    {
        $booking = $this->workflow->create(10, $this->data(['paymentPlan' => 'full']), $this->passengers());
        $this->assertSame('full', $booking->paymentPlan);
        $this->assertSame('n', DB::table('tbl_checkout')->value('paymentStatus'));
        $this->assertEquals(0, $booking->amountPaid);
        $this->workflow->receiveMoney($booking->bookingId);
        $this->assertSame('y', DB::table('tbl_checkout')->value('paymentStatus'));
        $this->assertEquals($booking->totalPrice, DB::table('tbl_booking')->value('amountPaid'));
        $this->assertSame('paid', DB::table('tbl_booking')->value('depositStatus'));
        $this->assertNotEquals('y', DB::table('tbl_booking')->value('bookingStatus'));
    }

    public function test_transport_fee_uses_server_price_and_is_saved_with_deposit(): void
    {
        $option = DB::table('tbl_tour_transport_options')->first();
        $booking = $this->workflow->create(10, $this->data(['numAdults' => 1, 'numChildren' => 1,
            'transportOptionId' => $option->id, 'transportFee' => 1, 'totalPrice' => 1]), array_fill(0, 2, $this->passengers()[0]));
        $this->assertEquals(400000, $booking->transportFee);
        $this->assertEquals(3290000, $booking->totalPrice);
        $this->assertEquals(658000, $booking->depositAmount);
        $this->assertEquals(3290000, DB::table('tbl_checkout')->value('amount'));
        DB::table('tbl_tour_transport_options')->where('id', $option->id)->update(['surcharge' => 999999]);
        $this->assertEquals(400000, DB::table('tbl_booking')->value('transportFee'));
    }

    public function test_customer_booking_form_submits_transport_choice_to_server(): void
    {
        $option = DB::table('tbl_tour_transport_options')->first();
        $this->withSession(['username' => 'customer', 'userId' => 10])->post('/create-booking', [
            'tourId' => 1, 'numAdults' => 1, 'numChildren' => 0,
            'transportOptionId' => $option->id, 'transportFee' => 0, 'totalPrice' => 1,
            'paymentPlan' => 'full',
            'bookingToken' => (string) Str::uuid(), 'payment' => 'office-payment', 'agree' => 1,
            'fullName' => 'Khách thử', 'email' => 'test@example.com', 'tel' => '0900000000', 'address' => 'Đà Nẵng',
        ])->assertRedirect()->assertSessionHasNoErrors();
        $booking = DB::table('tbl_booking')->first();
        $this->assertEquals($option->id, $booking->transportOptionId);
        $this->assertEquals(1890000, $booking->totalPrice);
        $this->assertSame('full', $booking->paymentPlan);
    }

    public function test_different_transport_choices_do_not_share_a_group(): void
    {
        $option = DB::table('tbl_tour_transport_options')->first();
        $standard = $this->workflow->create(10, $this->data(), $this->passengers());
        $upgrade = $this->workflow->create(11, $this->data(['transportOptionId' => $option->id]), $this->passengers());
        $another = $this->workflow->create(12, $this->data(['transportOptionId' => $option->id]), $this->passengers());
        $this->assertEquals(1, $standard->groupNumber);
        $this->assertEquals(2, $upgrade->groupNumber);
        $this->assertEquals(2, $another->groupNumber);
        $this->assertEquals(0, $standard->transportFee);
    }

    public function test_inactive_or_other_tour_transport_cannot_create_booking(): void
    {
        $option = DB::table('tbl_tour_transport_options')->first();
        foreach ([['active' => false], ['active' => true, 'tourId' => 999]] as $changes) {
            DB::table('tbl_tour_transport_options')->where('id', $option->id)->update($changes);
            try {
                $this->workflow->create(10, $this->data(['transportOptionId' => $option->id]), $this->passengers());
                $this->fail('Invalid transport accepted');
            } catch (ValidationException $e) { $this->assertArrayHasKey('transportOptionId', $e->errors()); }
        }
        $this->assertSame(0, DB::table('tbl_booking')->count());
    }

    public function test_coupon_does_not_discount_transport_and_preview_matches_booking(): void
    {
        $option = DB::table('tbl_tour_transport_options')->first();
        DB::table('tbl_coupons')->where('code', 'DISCOUNT10')->update(['type' => 'percent', 'value' => 10, 'maxDiscount' => null]);
        $preview = $this->withSession(['username' => 'customer', 'userId' => 10])->postJson('/booking/coupon-preview', [
            'tourId' => 1, 'adults' => 1, 'children' => 0, 'code' => 'DISCOUNT10', 'transportOptionId' => $option->id,
        ])->assertOk()->assertJsonPath('discount', 169000)->assertJsonPath('total', 1721000);
        $booking = $this->workflow->create(10, $this->data(['transportOptionId' => $option->id, 'couponCode' => 'DISCOUNT10']), $this->passengers());
        $this->assertEquals($preview->json('total'), $booking->totalPrice);
    }

    public function test_admin_can_configure_transport_and_fee_per_booking_is_only_added_once(): void
    {
        $this->withAdminSession(['admin' => 'staff'])->post('/admin/tours/1/transport', [
            'name' => 'Xe cao cấp', 'surcharge' => 500000, 'chargeUnit' => 'booking',
        ])->assertRedirect()->assertSessionHasNoErrors();
        $option = DB::table('tbl_tour_transport_options')->where('name', 'Xe cao cấp')->first();
        $booking = $this->workflow->create(10, $this->data(['numAdults' => 2, 'transportOptionId' => $option->id]), array_fill(0, 2, $this->passengers()[0]));
        $this->assertEquals(500000, $booking->transportFee);
        $this->assertEquals(3880000, $booking->totalPrice);
        $this->postJson('/admin/tours/1/transport/' . $option->id, ['surcharge' => -1, 'chargeUnit' => 'booking', 'active' => 1])
            ->assertUnprocessable()->assertJsonValidationErrors('surcharge');
        $this->post('/admin/tours/1/transport/' . $option->id, ['surcharge' => 600000, 'chargeUnit' => 'person', 'active' => 0])->assertRedirect();
        $this->assertEquals(0, DB::table('tbl_tour_transport_options')->where('id', $option->id)->value('active'));
    }

    public function test_old_unlimited_coupon_is_still_single_use_per_account(): void
    {
        DB::table('tbl_coupons')->where('code', 'DISCOUNT10')->update(['perUserLimit' => null]);
        $this->workflow->create(10, $this->data(['couponCode' => 'DISCOUNT10']), $this->passengers());
        foreach ([null, 5] as $oldLimit) {
            DB::table('tbl_coupons')->where('code', 'DISCOUNT10')->update(['perUserLimit' => $oldLimit]);
            try {
                $this->workflow->create(10, $this->data(['couponCode' => 'DISCOUNT10']), $this->passengers());
                $this->fail('A previously used coupon must be rejected regardless of old settings');
            } catch (ValidationException $e) {
                $this->assertArrayHasKey('couponCode', $e->errors());
            }
        }
        $this->workflow->create(11, $this->data(['couponCode' => 'DISCOUNT10']), $this->passengers());
        $this->assertSame(2, DB::table('tbl_booking')->count());
        $this->assertEquals(2, DB::table('tbl_coupons')->where('code', 'DISCOUNT10')->value('usedCount'));
    }

    public function test_cancel_then_reapply_preview_does_not_accumulate_or_consume_discount(): void
    {
        $data = ['tourId' => 1, 'adults' => 1, 'children' => 0, 'code' => 'DISCOUNT10'];
        $first = $this->withSession(['username' => 'customer', 'userId' => 10])
            ->postJson('/booking/coupon-preview', $data)->assertOk()->json();
        $this->postJson('/booking/coupon-clear', ['code' => 'DISCOUNT10'])->assertOk();
        $this->postJson('/booking/coupon-preview', $data)->assertOk()
            ->assertJsonPath('discount', $first['discount'])->assertJsonPath('total', $first['total']);
        $this->assertEquals(0, DB::table('tbl_coupons')->where('code', 'DISCOUNT10')->value('usedCount'));
        $this->assertSame(0, DB::table('tbl_booking')->count());
    }

    public function test_coupon_rejects_inactive_expired_and_below_minimum(): void
    {
        foreach ([['active' => false], ['active' => true, 'expiresAt' => now()->subDay()], ['expiresAt' => null, 'minTotal' => 2000000]] as $changes) {
            DB::table('tbl_coupons')->where('code', 'DISCOUNT10')->update($changes);
            try { $this->workflow->create(10, $this->data(['couponCode' => 'DISCOUNT10']), $this->passengers()); $this->fail('Invalid coupon accepted'); }
            catch (ValidationException $e) { $this->assertSame(0, DB::table('tbl_booking')->count()); }
        }
    }

    public function test_failed_booking_rolls_back_coupon_usage(): void
    {
        Schema::drop('tbl_checkout');
        try { $this->workflow->create(10, $this->data(['couponCode' => 'DISCOUNT10']), $this->passengers()); $this->fail('Should fail'); }
        catch (\Illuminate\Database\QueryException $e) {
            $this->assertEquals(0, DB::table('tbl_coupons')->where('code', 'DISCOUNT10')->value('usedCount'));
        }
    }

    public function test_deposit_and_balance_are_logged_once_and_allow_correct_transitions(): void
    {
        $booking = $this->workflow->create(10, $this->data(), $this->passengers());
        $token = (string) Str::uuid();
        foreach ([1, 2] as $attempt) $this->workflow->recordPayment($booking->bookingId, 338000, 'office-payment', 'staff-a', 'PT001', 'Nhận cọc', $token);
        $this->assertEquals(338000, DB::table('tbl_booking')->value('amountPaid'));
        $this->assertSame(1, DB::table('tbl_payment_receipts')->count());
        $this->assertSame('n', DB::table('tbl_checkout')->value('paymentStatus'));
        $this->workflow->transition($booking->bookingId, 'y');
        DB::table('tbl_tours')->update(['endDate' => now()->subDay()]);
        try { $this->workflow->transition($booking->bookingId, 'f'); $this->fail('Unpaid balance must block completion'); }
        catch (ValidationException $e) { $this->assertSame('y', DB::table('tbl_booking')->value('bookingStatus')); }
        $this->workflow->recordPayment($booking->bookingId, 1352000, 'bank-transfer', 'staff-b', 'BANK01', 'Thu phần còn lại', (string) Str::uuid());
        $this->assertSame('y', DB::table('tbl_checkout')->value('paymentStatus'));
        $this->assertSame(2, DB::table('tbl_payment_receipts')->count());
        $this->workflow->transition($booking->bookingId, 'f');
    }

    public function test_partial_payment_blocks_expiry_and_requires_refund_review_on_cancellation(): void
    {
        $booking = $this->workflow->create(10, $this->data(), $this->passengers());
        $this->workflow->recordPayment($booking->bookingId, 100000, 'office-payment', 'admin', '', 'Thu một phần cọc', (string) Str::uuid());
        DB::table('tbl_booking')->update(['depositDueAt' => now()->subDay()]);
        $this->assertFalse($this->workflow->expire($booking->bookingId));
        $this->workflow->requestCancellation($booking->bookingId, 10, 'Không thể tham gia');
        $this->workflow->reviewCancellation($booking->bookingId, true, 'Đồng ý hủy');
        $this->assertSame('pending', DB::table('tbl_booking')->value('refundStatus'));
    }

    public function test_overpayment_and_zero_payment_leave_no_receipt(): void
    {
        $booking = $this->workflow->create(10, $this->data(), $this->passengers());
        foreach ([0, 1690001] as $amount) {
            try { $this->workflow->recordPayment($booking->bookingId, $amount, 'office-payment', 'admin', '', 'Thu tiền', (string) Str::uuid()); $this->fail('Must reject invalid amount'); }
            catch (ValidationException $e) { $this->assertSame(0, DB::table('tbl_payment_receipts')->count()); }
        }
    }

    public function test_admin_receipt_endpoint_records_authenticated_staff_and_rejects_old_button(): void
    {
        $booking = $this->workflow->create(10, $this->data(), $this->passengers());
        $this->withAdminSession(['admin' => 'staff-test']);
        $this->postJson('/admin/received-money', ['bookingId' => $booking->bookingId])
            ->assertUnprocessable()->assertJsonValidationErrors('amount');
        $this->post('/admin/received-money', [
            'bookingId' => $booking->bookingId, 'amount' => 338000, 'method' => 'office-payment',
            'note' => 'Khách nộp cọc', 'verified' => 1, 'receiptToken' => (string) Str::uuid(),
            'staff' => 'forged-staff',
        ])->assertRedirect()->assertSessionHasNoErrors();
        $this->assertSame('staff-test', DB::table('tbl_payment_receipts')->value('staff'));
    }

    public function test_excel_upload_saves_all_passengers_and_reserves_seats_once(): void
    {
        Schema::create('tbl_admin', function (Blueprint $t) { $t->string('username'); $t->string('email'); });
        config(['mail.from.address' => null]); // No external email during this test.
        $rows = [['STT', 'Loại khách', 'Họ và tên', 'Email', 'Số điện thoại', 'Địa chỉ']];
        foreach (['Người lớn', 'Trẻ em', 'Trẻ em'] as $i => $type) {
            $rows[] = [$i + 1, $type, 'Hành khách ' . ($i + 1), 'test@example.com', "\0" . '0901234567', 'Đà Nẵng'];
        }
        $file = \Illuminate\Http\UploadedFile::fake()->createWithContent('passengers.xlsx', (string) \Shuchkin\SimpleXLSXGen::fromArray($rows));
        $data = $this->data(['numChildren' => 2, 'agree' => 'on', 'passenger_file' => $file]);
        $this->withSession(['username' => 'customer', 'userId' => 10])->post('/create-booking', $data)->assertRedirect()->assertSessionHasNoErrors();
        $this->assertSame(3, DB::table('tbl_booking_passengers')->count());
        $this->assertSame('0901234567', DB::table('tbl_booking_passengers')->value('phoneNumber'));
        $this->assertSame(3, DB::table('tbl_tours')->value('quantity'));
        $this->post('/create-booking', $data)->assertRedirect()->assertSessionHasNoErrors();
        $this->assertSame(1, DB::table('tbl_booking')->count());
        $this->assertSame(3, DB::table('tbl_booking_passengers')->count());
    }

    private function passengers(): array
    {
        return [['fullName' => 'Khách thử', 'email' => 'test@example.com', 'tel' => '0901234567', 'address' => 'Hà Nội']];
    }

    public function test_duplicate_submission_keeps_one_booking_and_one_seat_decrement(): void
    {
        $data = $this->data(['totalPrice' => 1, 'transactionIdPaypal' => 'fake']);
        $first = $this->workflow->create(10, $data, $this->passengers());
        $second = $this->workflow->create(10, $data, $this->passengers());
        $this->assertSame($first->bookingId, $second->bookingId);
        $this->assertEquals(1690000, $first->totalPrice);
        $this->assertSame(1, DB::table('tbl_checkout')->count());
        $this->assertSame('n', DB::table('tbl_checkout')->value('paymentStatus'));
        $this->assertSame(3, DB::table('tbl_tours')->value('quantity'));
    }

    public function test_coupon_is_calculated_on_the_server(): void
    {
        $booking = $this->workflow->create(10, $this->data(['couponCode' => 'DISCOUNT10']), $this->passengers());
        $this->assertEquals(1521000, $booking->totalPrice);
    }

    public function test_overbooking_and_departed_tours_are_rejected(): void
    {
        foreach ([['availability' => false], ['quantity' => 3, 'startDate' => now()->subDay()], ['startDate' => now()->addDay(), 'availability' => false]] as $changes) {
            DB::table('tbl_tours')->update($changes);
            try { $this->workflow->create(10, $this->data(), $this->passengers()); $this->fail('Should reject unavailable tour'); }
            catch (ValidationException $e) { $this->assertSame(0, DB::table('tbl_booking')->count()); }
        }
    }

    public function test_failed_checkout_rolls_back_booking_passengers_and_seats(): void
    {
        DB::statement("CREATE TRIGGER fail_checkout BEFORE INSERT ON tbl_checkout BEGIN SELECT RAISE(ABORT, 'test checkout failure'); END;");
        try { $this->workflow->create(10, $this->data(), $this->passengers()); $this->fail('Should fail checkout'); }
        catch (\Illuminate\Database\QueryException $e) {
            $this->assertSame(0, DB::table('tbl_booking')->count());
            $this->assertSame(0, DB::table('tbl_booking_passengers')->count());
            $this->assertSame(3, DB::table('tbl_tours')->value('quantity'));
        }
    }

    public function test_transfer_report_does_not_mark_paid_and_prevents_automatic_expiry(): void
    {
        $b = $this->workflow->create(10, $this->data(), $this->passengers());
        $this->workflow->reportTransfer($b->bookingId, 10);
        $this->workflow->reportTransfer($b->bookingId, 10);
        DB::table('tbl_booking')->update(['depositDueAt' => now()->subHour()]);
        $this->assertFalse($this->workflow->expire($b->bookingId));
        $this->assertSame('n', DB::table('tbl_checkout')->value('paymentStatus'));
        $this->assertSame('b', DB::table('tbl_booking')->value('bookingStatus'));
    }

    public function test_paid_booking_can_be_confirmed_but_not_finished_early(): void
    {
        $b = $this->workflow->create(10, $this->data(), $this->passengers());
        try { $this->workflow->transition($b->bookingId, 'y'); $this->fail('Unpaid booking confirmed'); }
        catch (ValidationException $e) { $this->assertSame('p', DB::table('tbl_booking')->value('bookingStatus')); }
        $this->workflow->receiveMoney($b->bookingId);
        $this->workflow->receiveMoney($b->bookingId);
        $this->workflow->transition($b->bookingId, 'y');
        $this->assertNotNull(DB::table('tbl_checkout')->value('paymentDate'));
        $this->expectException(ValidationException::class);
        $this->workflow->transition($b->bookingId, 'f');
    }

    public function test_cancellation_restores_seats_only_once_after_admin_approval(): void
    {
        $b = $this->workflow->create(10, $this->data(), $this->passengers());
        $this->workflow->receiveMoney($b->bookingId);
        $this->workflow->requestCancellation($b->bookingId, 10, 'Thay đổi lịch đi');
        $this->workflow->requestCancellation($b->bookingId, 10, 'Gửi lại yêu cầu');
        $this->assertSame(3, DB::table('tbl_tours')->value('quantity'));
        $this->workflow->reviewCancellation($b->bookingId, true, 'Liên hệ đối chiếu hoàn tiền');
        $this->assertSame(3, DB::table('tbl_tours')->value('quantity'));
        $this->assertSame('pending', DB::table('tbl_booking')->value('refundStatus'));
        try { $this->workflow->reviewCancellation($b->bookingId, true, 'Gửi lại'); $this->fail('Duplicate review accepted'); }
        catch (ValidationException $e) { $this->assertSame(3, DB::table('tbl_tours')->value('quantity')); }
        $this->assertFalse($this->workflow->expire($b->bookingId));
    }

    public function test_rejected_cancellation_keeps_booking_and_seats(): void
    {
        $b = $this->workflow->create(10, $this->data(), $this->passengers());
        $this->workflow->requestCancellation($b->bookingId, 10, 'Thay đổi lịch đi');
        $this->workflow->reviewCancellation($b->bookingId, false, 'Vui lòng liên hệ để đổi lịch');
        $this->assertSame('p', DB::table('tbl_booking')->value('bookingStatus'));
        $this->assertSame(3, DB::table('tbl_tours')->value('quantity'));
    }

    public function test_expired_unpaid_booking_releases_seats_once(): void
    {
        $b = $this->workflow->create(10, $this->data(), $this->passengers());
        DB::table('tbl_booking')->update(['depositDueAt' => now()->subHour()]);
        $this->assertTrue($this->workflow->expire($b->bookingId));
        $this->assertFalse($this->workflow->expire($b->bookingId));
        $this->assertSame(3, DB::table('tbl_tours')->value('quantity'));
        $this->expectException(ValidationException::class);
        $this->workflow->receiveMoney($b->bookingId);
    }

    public function test_other_customer_cannot_view_cancel_or_report_payment(): void
    {
        $b = $this->workflow->create(10, $this->data(), $this->passengers());
        $this->withSession(['username' => 'other', 'userId' => 11]);
        $this->get('/tour-booked?bookingId=' . $b->bookingId)->assertNotFound();
        $this->post('/cancel-booking', ['bookingId' => $b->bookingId, 'reason' => 'Không phải đơn của tôi'])->assertNotFound();
        $this->post('/report-transfer', ['bookingId' => $b->bookingId, 'proof' => $this->proofImage()])->assertNotFound();
        $this->assertSame(3, DB::table('tbl_tours')->value('quantity'));
    }

    public function test_booking_endpoint_ignores_browser_price_and_transaction_flags(): void
    {
        Schema::create('tbl_admin', function (Blueprint $t) {
            $t->increments('adminId'); $t->string('username'); $t->string('full_name')->nullable(); $t->boolean('guideEnabled')->default(true);
        });
        (require database_path('migrations/2026_08_29_000001_create_tbl_guide_assignments_table.php'))->up();
        Schema::table('tbl_guide_assignments', fn (Blueprint $t) => $t->integer('groupNumber')->default(1));
        (require database_path('migrations/2026_09_30_000002_add_pickup_details.php'))->up();
        $data = array_merge($this->passengers()[0], $this->data(), ['agree' => 'on', 'totalPrice' => 1, 'transactionIdPaypal' => 'fake-paid']);
        $this->withSession(['username' => 'customer', 'userId' => 10])->post('/create-booking', $data)->assertRedirect();
        $this->assertSame(1, DB::table('tbl_booking')->count());
        $this->assertEquals(1690000, DB::table('tbl_booking')->value('totalPrice'));
        $this->assertSame('n', DB::table('tbl_checkout')->value('paymentStatus'));
        $this->post('/create-booking', $data)->assertRedirect();
        $this->assertSame(1, DB::table('tbl_booking')->count());
        $this->get('/tour-booked?bookingId=' . DB::table('tbl_booking')->value('bookingId'))
            ->assertOk()->assertSee('TRAVELA B1')->assertSee('1.690.000')->assertSee('Gửi ảnh chuyển khoản')->assertSee('Tour chưa được cập nhật điểm đón');
    }

    public function test_invalid_counts_and_unauthenticated_requests_are_rejected(): void
    {
        $this->post('/create-booking', [])->assertRedirect(route('login'));
        $this->withSession(['username' => 'customer', 'userId' => 10])->postJson('/create-booking', $this->data(['numAdults' => -1, 'agree' => 'on']))->assertUnprocessable();
        $this->assertSame(0, DB::table('tbl_booking')->count());
    }

    public function test_close_departures_cannot_be_cancelled_online(): void
    {
        $b = $this->workflow->create(10, $this->data(), $this->passengers());
        DB::table('tbl_tours')->update(['startDate' => now()->addDays(2)]);
        $this->expectException(ValidationException::class);
        $this->workflow->requestCancellation($b->bookingId, 10, 'Muốn hủy đơn');
    }

    public function test_refund_resolution_records_staff_note_without_changing_payment_or_seats(): void
    {
        $b = $this->workflow->create(10, $this->data(), $this->passengers());
        $this->workflow->receiveMoney($b->bookingId);
        $this->workflow->requestCancellation($b->bookingId, 10, 'Thay đổi lịch đi');
        $this->workflow->reviewCancellation($b->bookingId, true, 'Đã duyệt yêu cầu');
        $this->workflow->resolveRefund($b->bookingId, 'Đã đối chiếu và hoàn tiền qua giao dịch TEST123', ['amount'=>0, 'refundedAt'=>now()->toDateString(), 'requestToken'=>(string) Str::uuid(), 'confirmed'=>1]);
        $this->assertSame('resolved', DB::table('tbl_booking')->value('refundStatus'));
        $this->assertStringContainsString('TEST123', DB::table('tbl_booking')->value('cancelNote'));
        $this->assertSame(3, DB::table('tbl_tours')->value('quantity'));
        $this->assertSame('y', DB::table('tbl_checkout')->value('paymentStatus'));
    }

    public function test_admin_review_form_is_rendered_for_pending_requests(): void
    {
        $b = $this->workflow->create(10, $this->data(), $this->passengers());
        $this->workflow->requestCancellation($b->bookingId, 10, 'Muốn đổi lịch');
        $invoice = DB::table('tbl_booking')->join('tbl_checkout', 'tbl_booking.bookingId', '=', 'tbl_checkout.bookingId')->first();
        $html = view('admin.partials.quy-trinh-dat-tour', ['invoice_booking' => $invoice, 'errors' => new \Illuminate\Support\ViewErrorBag()])->render();
        $this->assertStringContainsString('Chấp thuận hủy và trả chỗ', $html);
        $this->assertStringContainsString('TRAVELA B1', $html);
    }

    public function test_full_transport_pickup_payment_and_cancellation_journey(): void
    {
        $option = DB::table('tbl_tour_transport_options')->first();
        $booking = $this->workflow->create(10, $this->data([
            'transportOptionId' => $option->id, 'pickupMode' => 'private',
            'pickupAddress' => 'San bay Noi Bai, sanh T1', 'pickupGuests' => 1,
        ]), $this->passengers());
        // Simulate a legacy paid pickup agreement.
        DB::table('tbl_private_pickups')->where('bookingId', $booking->bookingId)->update(['freeLocal'=>false]);
        $this->assertEquals(1890000, $booking->totalPrice);
        $this->assertEquals(200000, $booking->transportFee);
        $deposit = (int) $booking->depositAmount;
        $this->workflow->recordPayment($booking->bookingId, $deposit, 'bank-transfer', 'admin', '', 'Deposit verified', (string) Str::uuid());
        $quote = ['decision' => 'quote', 'fee' => 300000, 'pickupAt' => now()->addDays(19)->format('Y-m-d\TH:i'), 'adminNote' => 'Meet driver at arrival gate T1', 'version' => 0];
        $this->withAdminSession(['admin' => 'admin'])->post('/admin/booking/'.$booking->bookingId.'/private-pickup', $quote)->assertRedirect()->assertSessionHasNoErrors();
        $notification = DB::table('tbl_booking_notifications')->orderByDesc('id')->first();
        $this->assertSame('Có báo giá đón riêng mới', $notification->title);
        $this->withSession(['username' => 'customer', 'userId' => 10])->post('/thong-bao/'.$notification->id.'/open')->assertRedirect(route('tour-booked', ['bookingId' => $booking->bookingId]));
        $html = view('shared.don-rieng', ['pickupBookingId' => $booking->bookingId, 'errors' => new \Illuminate\Support\ViewErrorBag()])->render();
        $this->assertStringContainsString('Chờ bạn xác nhận', $html);
        $this->assertStringContainsString('300.000', $html);
        $this->assertStringNotContainsString('value="cancel"', $html);
        $url = '/booking/'.$booking->bookingId.'/private-pickup';
        foreach ([1, 2] as $attempt) $this->post($url, ['decision' => 'accept', 'version' => 1])->assertRedirect()->assertSessionHasNoErrors();
        $this->assertEquals(2190000, DB::table('tbl_booking')->value('totalPrice'));
        $this->assertEquals($deposit, DB::table('tbl_booking')->value('depositAmount'));
        $this->postJson($url.'/update', ['decision' => 'cancel', 'version' => 1])->assertUnprocessable();
        $balance = 2190000 - $deposit;
        $token = (string) Str::uuid();
        foreach ([1, 2] as $attempt) $this->workflow->recordPayment($booking->bookingId, $balance, 'bank-transfer', 'admin', '', 'Balance verified', $token);
        $this->assertSame(2, DB::table('tbl_payment_receipts')->count());
        $this->assertEquals(2190000, DB::table('tbl_booking')->value('amountPaid'));
        $this->assertSame('y', DB::table('tbl_checkout')->value('paymentStatus'));
        $this->workflow->transition($booking->bookingId, 'y');
        $this->workflow->requestCancellation($booking->bookingId, 10, 'Change travel plans');
        $this->workflow->reviewCancellation($booking->bookingId, true, 'Refund review including pickup fee');
        $this->assertSame('pending', DB::table('tbl_booking')->value('refundStatus'));
        $this->workflow->resolveRefund($booking->bookingId, 'Refund reconciled', ['amount'=>0, 'refundedAt'=>now()->toDateString(), 'requestToken'=>(string) Str::uuid(), 'confirmed'=>1]);
        $this->assertSame('resolved', DB::table('tbl_booking')->value('refundStatus'));
        $this->assertSame('c', DB::table('tbl_booking')->value('bookingStatus'));
        $this->assertSame(5, DB::table('tbl_booking_notifications')->count());
        $this->withSession(['username' => 'other', 'userId' => 11])->post('/thong-bao/'.$notification->id.'/open')->assertNotFound();
    }

    public function test_admin_worklist_tracks_actionable_states_without_duplicate_rows(): void
    {
        $booking = $this->workflow->create(10, $this->data(['pickupMode' => 'private', 'pickupAddress' => 'Test hotel', 'pickupGuests' => 1]), $this->passengers());
        $service = app(\App\Services\ViecCanXuLy::class);
        $this->assertSame(['payment'=>0, 'pickup'=>1, 'cancel'=>0, 'refund'=>0], $service->dashboard('pickup')['counts']);
        $this->workflow->reportTransfer($booking->bookingId, 10);
        $tasks = $service->dashboard('payment');
        $this->assertSame(1, $tasks['counts']['payment']);
        $this->assertEquals($booking->bookingId, $tasks['items']->first()->bookingId);
        $html = view('admin.partials.viec-can-xu-ly', compact('tasks'))->render();
        $this->assertStringContainsString(route('admin.booking-detail', ['id' => $booking->bookingId]), $html);
        $this->workflow->recordPayment($booking->bookingId, 10000, 'bank-transfer', 'admin', '', 'Verified', (string) Str::uuid());
        $this->assertSame(0, $service->dashboard('payment')['counts']['payment']);
        $this->workflow->requestCancellation($booking->bookingId, 10, 'Changed plans');
        $this->assertSame(['payment'=>0, 'pickup'=>0, 'cancel'=>1, 'refund'=>0], $service->dashboard('cancel')['counts']);
        $this->workflow->reviewCancellation($booking->bookingId, true, 'Please reconcile refund');
        $this->assertSame(['payment'=>0, 'pickup'=>0, 'cancel'=>0, 'refund'=>1], $service->dashboard('refund')['counts']);
        $this->workflow->resolveRefund($booking->bookingId, 'Refund reviewed', ['amount'=>0, 'refundedAt'=>now()->toDateString(), 'requestToken'=>(string) Str::uuid(), 'confirmed'=>1]);
        $this->assertSame(0, array_sum($service->dashboard('refund')['counts']));
        $this->get('/admin/dashboard?task=refund')->assertRedirect('/admin/login');
    }

    public function test_admin_worklist_excludes_quoted_and_departed_pickups_and_paginates(): void
    {
        $service = app(\App\Services\ViecCanXuLy::class);
        for ($i = 0; $i < 10; $i++) {
            $booking = $this->workflow->create(10, $this->data(['pickupMode' => 'private', 'pickupAddress' => 'Test hotel', 'pickupGuests' => 1]), $this->passengers());
        }
        $tasks = $service->dashboard('pickup');
        $this->assertSame(10, $tasks['counts']['pickup']);
        $this->assertSame(8, $tasks['items']->count());
        DB::table('tbl_private_pickups')->where('bookingId', $booking->bookingId)->update(['status' => 'quoted']);
        $this->assertSame(9, $service->dashboard('pickup')['counts']['pickup']);
        DB::table('tbl_tours')->update(['startDate' => now()->subDay()]);
        $this->assertSame(0, $service->dashboard('pickup')['counts']['pickup']);
    }

    public function test_admin_notifications_are_deduplicated_protected_and_read_per_admin(): void
    {
        $data = $this->data(['pickupMode' => 'private', 'pickupAddress' => 'Hotel Hanoi', 'pickupGuests' => 1]);
        $booking = $this->workflow->create(10, $data, $this->passengers());
        // Simulate a legacy paid pickup agreement.
        DB::table('tbl_private_pickups')->where('bookingId', $booking->bookingId)->update(['freeLocal'=>false]);
        $this->workflow->create(10, $data, $this->passengers());
        $this->assertSame(2, DB::table('tbl_admin_notifications')->count());
        $quote = ['decision' => 'quote', 'fee' => 200000, 'pickupAt' => now()->addDays(19)->format('Y-m-d\TH:i'), 'adminNote' => 'Pickup at arrival gate', 'version' => 0];
        $this->get('/admin/notifications')->assertRedirect('/admin/login');
        $id = DB::table('tbl_admin_notifications')->value('id');
        $this->post('/admin/notifications/'.$id.'/open')->assertRedirect('/admin/login');
        $this->withAdminSession(['admin'=>'staff-a'])->post('/admin/booking/'.$booking->bookingId.'/private-pickup', $quote)->assertRedirect()->assertSessionHasNoErrors();
        $this->withSession(['username'=>'customer','userId'=>10])->post('/booking/'.$booking->bookingId.'/private-pickup', ['decision'=>'accept','version'=>1])->assertRedirect();
        $this->post('/booking/'.$booking->bookingId.'/private-pickup', ['decision'=>'accept','version'=>1])->assertRedirect();
        $this->assertSame(3, DB::table('tbl_admin_notifications')->count());
        $this->workflow->requestCancellation($booking->bookingId, 10, 'Changed plans');
        $this->workflow->requestCancellation($booking->bookingId, 10, 'Changed plans again');
        $this->assertSame(4, DB::table('tbl_admin_notifications')->count());
        $this->withAdminSession(['admin'=>'staff-a'])->post('/admin/notifications/'.$id.'/open')->assertRedirect(route('admin.booking-detail', ['id'=>$booking->bookingId]));
        $this->post('/admin/notifications/'.$id.'/open')->assertRedirect();
        $this->assertSame(1, DB::table('tbl_admin_notification_reads')->count());
        $this->assertSame(3, \App\Services\ThongBaoQuanTri::forAdmin('staff-a')->whereNull('r.readAt')->count());
        $this->assertSame(4, \App\Services\ThongBaoQuanTri::forAdmin('staff-b')->whereNull('r.readAt')->count());
        $this->assertSame('pending', DB::table('tbl_booking')->value('cancelStatus'));
        $this->post('/admin/notifications/999999/open')->assertNotFound();
    }

    public function test_departure_calendar_counts_guests_and_scopes_passengers(): void
    {
        Schema::create('tbl_admin', function (Blueprint $t) { $t->increments('adminId'); $t->string('username'); $t->string('full_name')->nullable(); $t->boolean('guideEnabled')->default(true); });
        (require database_path('migrations/2026_08_29_000001_create_tbl_guide_assignments_table.php'))->up();
        Schema::table('tbl_guide_assignments', fn (Blueprint $t) => $t->integer('groupNumber')->default(1));
        (require database_path('migrations/2026_09_30_000002_add_pickup_details.php'))->up();
        $first = $this->workflow->create(10, $this->data(), $this->passengers());
        $second = $this->workflow->create(11, $this->data(), $this->passengers());
        $this->workflow->receiveMoney($first->bookingId);
        $this->workflow->transition($first->bookingId, 'y');
        $controller = app(\App\Http\Controllers\admin\DieuKhienLichKhoiHanh::class);
        $date = \Carbon\Carbon::parse(DB::table('tbl_tours')->value('startDate'))->toDateString();
        $request = \Illuminate\Http\Request::create('/admin/departures', 'GET', ['date'=>$date,'period'=>'day']);
        $data = $controller->index($request)->getData();
        $this->assertSame(1, $data['departures']->total());
        $this->assertEquals(2, $data['departures']->first()->registered);
        $this->assertEquals(1, $data['departures']->first()->confirmed);
        $this->assertNull($data['departures']->first()->pickup);
        DB::table('tbl_booking')->where('bookingId', $second->bookingId)->update(['bookingStatus'=>'c']);
        $this->assertSame(1, $controller->passengers(\Illuminate\Http\Request::create('/'), 1, 1)->getData()['passengers']->total());
        $this->assertSame(0, $controller->passengers(\Illuminate\Http\Request::create('/'), 1, 2)->getData()['passengers']->total());
        $this->assertEquals(1, $controller->index($request)->getData()['departures']->first()->registered);
        $empty = \Illuminate\Http\Request::create('/admin/departures', 'GET', ['date'=>now()->toDateString(),'period'=>'day']);
        $this->assertSame(0, $controller->index($empty)->getData()['departures']->total());
        $this->get('/admin/departures')->assertRedirect('/admin/login');
        $this->get('/admin/departures/1/1/passengers')->assertRedirect('/admin/login');
    }

    public function test_audit_records_changes_once_and_rolls_back_with_transaction(): void
    {
        $booking = $this->workflow->create(10, $this->data(), $this->passengers());
        $token = (string) Str::uuid();
        foreach ([1,2] as $attempt) $this->workflow->recordPayment($booking->bookingId, 10000, 'bank-transfer', 'staff-test', '', 'Private receipt note', $token);
        $this->assertSame(1, DB::table('tbl_booking_audit')->count());
        $entry = DB::table('tbl_booking_audit')->first();
        $this->assertSame('staff-test', $entry->actor);
        $this->assertEquals(['before'=>0,'after'=>10000], json_decode($entry->changes, true)['amountPaid']);
        $this->assertStringNotContainsString('Private receipt note', $entry->changes);
        try {
            DB::transaction(function () use ($booking) {
                \App\Services\LichSuXuLy::record($booking->bookingId, 'Rolled back', [], ['fee'=>123, 'password'=>'secret']);
                throw new \RuntimeException('rollback');
            });
        } catch (\RuntimeException $e) {}
        $this->assertSame(1, DB::table('tbl_booking_audit')->count());
        $this->workflow->requestCancellation($booking->bookingId, 10, 'Change plans');
        $this->withAdminSession(['admin'=>'reviewer']);
        $this->workflow->reviewCancellation($booking->bookingId, true, 'Approved');
        $this->workflow->resolveRefund($booking->bookingId, 'Reconciled', ['amount'=>0, 'refundedAt'=>now()->toDateString(), 'requestToken'=>(string) Str::uuid(), 'confirmed'=>1]);
        $this->assertSame(3, DB::table('tbl_booking_audit')->count());
        $html = view('admin.partials.lich-su-xu-ly', ['auditBookingId'=>$booking->bookingId])->render();
        $this->assertStringContainsString('10.000đ', $html);
        $this->assertStringContainsString('Admin: reviewer', $html);
        $this->assertStringNotContainsString('Private receipt note', $html);
    }
}
