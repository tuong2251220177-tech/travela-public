<?php
namespace App\Http\Controllers;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class DieuKhienDonRieng extends Controller
{
    public function revise(Request $request, int $id)
    {
        abort_unless(DB::table('tbl_booking')->where('bookingId', $id)->where('userId', $this->getUserId())->exists(), 404);
        $data = $request->validate([
            'mapUrl' => ['nullable','string','max:1000',new \App\Rules\PickupMapUrl()],
            'decision' => 'required|in:update,cancel', 'version' => 'required|integer|min:0',
            'address' => 'required_if:decision,update|nullable|string|max:500',
            'guests' => 'required_if:decision,update|nullable|integer|min:1|max:200',
            'contactPhone' => ['required_if:decision,update', 'nullable', 'regex:/^\+?[0-9 ()-]{9,20}$/'],
            'requestedAt' => 'nullable|date|after:now', 'note' => 'nullable|string|max:1000',
        ], [
            'requestedAt.after' => 'Giờ đón mong muốn phải sau thời điểm hiện tại. Vui lòng chọn lại hoặc để trống để được tư vấn.',
            'requestedAt.date' => 'Giờ đón mong muốn không hợp lệ. Vui lòng chọn lại ngày, giờ hoặc để trống để được tư vấn.',
        ]);
        DB::transaction(function () use ($id, $data) {
            $booking = $this->activeBooking($id);
            $pickup = DB::table('tbl_private_pickups')->where('bookingId', $id)->lockForUpdate()->first();
            abort_unless($pickup, 404);
            abort_if($pickup->status === 'accepted' || (int) $pickup->version !== (int) $data['version'], 422, 'Yêu cầu đã thay đổi hoặc đã được chấp nhận. Vui lòng tải lại trang.');
            $changes = ['status' => 'cancelled', 'fee' => null, 'pickupAt' => null, 'adminNote' => null, 'quotedBy' => null, 'acceptedAt' => null, 'version' => $pickup->version + 1, 'updated_at' => now()];
            if ($data['decision'] === 'update') {
                $count = DB::table('tbl_booking_passengers')->where('bookingId', $id)->count();
                abort_if((int) $data['guests'] > $count, 422, 'Số khách cần đón không được vượt số khách trong đơn.');
                $start = DB::table('tbl_tours')->where('tourId', $booking->tourId)->value('startDate');
                abort_if(!empty($data['requestedAt']) && Carbon::parse($data['requestedAt'])->gt(Carbon::parse($start)), 422, 'Giờ đón mong muốn phải trước giờ khởi hành.');
                $changes = array_merge($changes, ['mapUrl' => $data['mapUrl'] ?? null, 'status' => 'pending', 'address' => trim($data['address']), 'guests' => $data['guests'], 'contactPhone' => $data['contactPhone'], 'requestedAt' => empty($data['requestedAt']) ? null : Carbon::parse($data['requestedAt']), 'note' => $data['note'] ?? null]);
            }
            if ($pickup->freeLocal ?? false) $changes['distanceKm'] = null;
            DB::table('tbl_private_pickups')->where('bookingId', $id)->update($changes);
            \App\Services\ThongBaoQuanTri::send($id, $data['decision'] === 'cancel' ? 'Khách hủy yêu cầu đón riêng' : 'Khách cập nhật yêu cầu đón riêng', 'Mở đơn để xem yêu cầu mới nhất trước khi sắp xếp xe.');
        });
        return back()->with('success', $data['decision'] === 'cancel' ? 'Đã hủy yêu cầu đón riêng, không phát sinh phí.' : 'Đã cập nhật yêu cầu. Travela sẽ kiểm tra lại thông tin và khả năng phục vụ.');
    }
    private function activeBooking(int $id): object
    {
        $booking = DB::table('tbl_booking')->where('bookingId', $id)->lockForUpdate()->first();
        abort_unless($booking, 404);
        $start = DB::table('tbl_tours')->where('tourId', $booking->tourId)->value('startDate');
        abort_if(in_array($booking->bookingStatus, ['c', 'f']) || $booking->cancelStatus === 'pending' || !$start || Carbon::parse($start)->lte(now()), 422, 'Đơn không còn nhận thay đổi dịch vụ đón.');
        return $booking;
    }
    public function quote(Request $request, int $id)
    {
        if (DB::table('tbl_private_pickups')->where('bookingId', $id)->value('freeLocal')) return $this->confirmFree($request, $id);
        $data = $request->validateWithBag('pickupQuote', ['decision' => 'required|in:quote,unavailable', 'fee' => 'required_if:decision,quote|nullable|integer|min:0|max:100000000', 'pickupAt' => 'required_if:decision,quote|nullable|date|after:now', 'adminNote' => 'required|string|min:5|max:1000', 'version' => 'required|integer|min:0'], [
            'pickupAt.after' => 'Chưa gửi báo giá: ngày, giờ đón phải sau thời điểm hiện tại. Kiểm tra lại thứ tự tháng/ngày trong ô chọn.',
            'pickupAt.required_if' => 'Vui lòng chọn ngày, giờ đón trước khi gửi báo giá.',
            'pickupAt.date' => 'Ngày, giờ đón không hợp lệ.',
            'fee.required_if' => 'Vui lòng nhập tổng phí đón cả nhóm.',
            'fee.integer' => 'Phí đón phải là số nguyên, không nhập dấu chấm hoặc dấu phẩy.',
            'fee.min' => 'Phí đón không được âm.', 'fee.max' => 'Phí đón không được vượt 100.000.000 đồng.',
            'adminNote.required' => 'Vui lòng bổ sung thông tin xe, điểm gặp và liên hệ.',
            'adminNote.min' => 'Thông tin đón cần ít nhất 5 ký tự.',
        ]);
        DB::transaction(function () use ($id, $data) {
            $booking = $this->activeBooking($id);
            $pickup = DB::table('tbl_private_pickups')->where('bookingId', $id)->lockForUpdate()->first();
            abort_unless($pickup, 404);
            abort_if($pickup->status === 'cancelled', 422, 'Khách đã hủy yêu cầu đón riêng.');
            abort_if($pickup->status === 'accepted' || (int) $pickup->version !== (int) $data['version'], 422, 'Yêu cầu đã thay đổi hoặc khách đã chấp nhận. Tải lại trang.');
            \App\Services\LichSuXuLy::record($id, 'Cập nhật báo giá đón riêng', (array) $pickup, ['status'=>$data['decision'] === 'quote' ? 'quoted' : 'unavailable', 'fee'=>$data['decision'] === 'quote' ? $data['fee'] : null, 'pickupAt'=>$data['decision'] === 'quote' ? Carbon::parse($data['pickupAt'])->toDateTimeString() : null]);
            if ($data['decision'] === 'quote') {
                $start = DB::table('tbl_tours')->where('tourId', $booking->tourId)->value('startDate');
                abort_if(Carbon::parse($data['pickupAt'])->gt(Carbon::parse($start)), 422, 'Giờ đón phải trước hoặc bằng giờ khởi hành tour.');
            }
            DB::table('tbl_private_pickups')->where('bookingId', $id)->update(['status' => $data['decision'] === 'quote' ? 'quoted' : 'unavailable', 'fee' => $data['decision'] === 'quote' ? $data['fee'] : null, 'pickupAt' => $data['decision'] === 'quote' ? Carbon::parse($data['pickupAt']) : null, 'adminNote' => $data['adminNote'], 'quotedBy' => (string) session('admin'), 'version' => $pickup->version + 1, 'updated_at' => now()]);
            \App\Services\ThongBaoDonTour::send($booking,
                $data['decision'] === 'quote' ? 'Có báo giá đón riêng mới' : 'Cập nhật yêu cầu đón riêng',
                $data['decision'] === 'quote' ? 'Travela đã gửi báo giá '.number_format($data['fee'], 0, ',', '.').'đ cho cả nhóm. Mở đơn để xem giờ đón và xác nhận.' : 'Travela chưa thể phục vụ yêu cầu đón riêng. Mở đơn để xem thông tin và phương án di chuyển.');
        });
        return back()->with('success', 'Đã cập nhật yêu cầu đón riêng. Khách xem trong chi tiết đơn.');
    }
    public function decide(Request $request, int $id)
    {
        $data = $request->validate(['decision' => 'required|in:accept,decline', 'version' => 'required|integer|min:1']);
        DB::transaction(function () use ($id, $data) {
            // Ownership is checked before disclosing booking state.
            abort_unless(DB::table('tbl_booking')->where('bookingId', $id)->where('userId', $this->getUserId())->exists(), 404);
            $booking = $this->activeBooking($id);
            $pickup = DB::table('tbl_private_pickups')->where('bookingId', $id)->lockForUpdate()->first();
            abort_unless($pickup, 404);
            abort_if($pickup->freeLocal ?? false, 422, 'Yêu cầu đón miễn phí do admin kiểm tra khoảng cách và xác nhận, không cần chấp nhận báo giá.');
            if ($pickup->status === 'accepted' && $data['decision'] === 'accept' && (int) $pickup->version === (int) $data['version']) return;
            abort_if($pickup->status !== 'quoted' || (int) $pickup->version !== (int) $data['version'] || !$pickup->pickupAt || Carbon::parse($pickup->pickupAt)->lte(now()), 422, 'Báo giá đã thay đổi hoặc hết thời gian đón. Vui lòng tải lại trang và liên hệ nhân viên.');
            if ($data['decision'] === 'accept') {
                $total = (int) $booking->totalPrice + (int) $pickup->fee;
                DB::table('tbl_booking')->where('bookingId', $id)->update(['totalPrice' => $total]);
                DB::table('tbl_checkout')->where('bookingId', $id)->update(['amount' => $total, 'paymentStatus' => (int) $booking->amountPaid >= $total ? 'y' : 'n', 'paymentDate' => (int) $booking->amountPaid >= $total ? DB::raw('paymentDate') : null]);
                // Existing deposit stays unchanged; the agreed pickup fee is due with the balance.
            }
            DB::table('tbl_private_pickups')->where('bookingId', $id)->update(['status' => $data['decision'] === 'accept' ? 'accepted' : 'declined', 'acceptedAt' => $data['decision'] === 'accept' ? now() : null, 'updated_at' => now()]);
            \App\Services\ThongBaoQuanTri::send($id, $data['decision'] === 'accept' ? 'Khách đồng ý báo giá đón riêng' : 'Khách từ chối báo giá đón riêng', $data['decision'] === 'accept' ? 'Khách đã xác nhận phí và giờ đón. Mở đơn để chuẩn bị dịch vụ.' : 'Khách chọn tự đến điểm tập trung, không sử dụng báo giá đón riêng.');
        });
        return back()->with('success', $data['decision'] === 'accept' ? 'Đã xác nhận dịch vụ đón. Phí được cộng một lần vào tổng đơn và số tiền còn phải thanh toán.' : 'Đã từ chối báo giá. Bạn tự di chuyển đến điểm tập trung.');
    }

    private function confirmFree(Request $request, int $id)
    {
        $data = $request->validateWithBag('pickupQuote', [
            'decision'=>'required|in:confirm,unavailable', 'version'=>'required|integer|min:0',
            'distanceKm'=>'required_if:decision,confirm|nullable|numeric|min:0|max:9999',
            'distanceVerified'=>'required_if:decision,confirm|in:1',
            'pickupAt'=>'required_if:decision,confirm|nullable|date|after:now',
            'adminNote'=>'required|string|min:5|max:1000',
        ], ['distanceKm.required_if'=>'Nhập quãng đường xe chạy đã kiểm tra.', 'distanceVerified.required_if'=>'Vui lòng xác nhận đã kiểm tra đường xe chạy.', 'pickupAt.after'=>'Giờ đón phải sau thời điểm hiện tại.', 'pickupAt.required_if'=>'Vui lòng chọn giờ đón.', 'adminNote.required'=>'Nhập điểm gặp và thông tin liên hệ.']);
        DB::transaction(function () use ($id, $data) {
            $booking = $this->activeBooking($id);
            $pickup = DB::table('tbl_private_pickups')->where('bookingId',$id)->lockForUpdate()->first();
            abort_unless($pickup && $pickup->freeLocal, 404);
            abort_if(in_array($pickup->status,['accepted','cancelled']) || (int)$pickup->version !== (int)$data['version'],422,'Yêu cầu đã thay đổi. Vui lòng tải lại trang.');
            $tour = DB::table('tbl_tours')->where('tourId',$booking->tourId)->first();
            $origin = $tour->pickupPoint ?? null;
            if ($data['decision'] === 'confirm') {
                if (!trim((string)$origin) || $data['distanceKm'] > $pickup->radiusKm) throw \Illuminate\Validation\ValidationException::withMessages(['distanceKm'=>'Chưa có điểm tập trung hoặc vượt phạm vi '.$pickup->radiusKm.' km. Không thể xác nhận đón miễn phí.'])->errorBag('pickupQuote');
                if (Carbon::parse($data['pickupAt'])->gt(Carbon::parse($tour->startDate))) throw \Illuminate\Validation\ValidationException::withMessages(['pickupAt'=>'Giờ đón phải trước giờ khởi hành tour.'])->errorBag('pickupQuote');
            }
            $changes = ['status'=>$data['decision']==='confirm'?'accepted':'unavailable','fee'=>0,'distanceKm'=>$data['distanceKm'] ?? null,'originPoint'=>$origin,'pickupAt'=>$data['decision']==='confirm'?Carbon::parse($data['pickupAt'])->toDateTimeString():null,'adminNote'=>$data['adminNote'],'quotedBy'=>(string)session('admin'),'acceptedAt'=>$data['decision']==='confirm'?now():null,'version'=>$pickup->version+1,'updated_at'=>now()];
            DB::table('tbl_private_pickups')->where('bookingId',$id)->update($changes);
            \App\Services\LichSuXuLy::record($id,'Xác nhận hỗ trợ đón miễn phí',(array)$pickup,$changes);
            \App\Services\ThongBaoDonTour::send($booking,$data['decision']==='confirm'?'Đã xác nhận đón miễn phí':'Yêu cầu đón chưa được chấp thuận','Mở chi tiết đơn để xem giờ đón và hướng dẫn từ Travela. Không phát sinh phụ phí.');
        });
        return back()->with('success','Đã cập nhật yêu cầu đón miễn phí. Tổng tiền đơn không thay đổi.');
    }
}
