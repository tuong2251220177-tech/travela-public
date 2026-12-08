<?php

namespace App\Http\Controllers\clients;

use App\Http\Controllers\Controller;
use App\Services\QuyTrinhDatTour;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DieuKhienTourDaDat extends Controller
{
    public function index(Request $req)
    {
        $req->validate(['bookingId' => 'required|integer|min:1']);
        $bookingId = (int) $req->input('bookingId');
        $paymentVersion = app(\App\Services\TrangThaiThanhToan::class)->version($bookingId, (int) $this->getUserId());
        $title = 'Chi tiết đơn đặt tour';
        $tour_booked = DB::table('tbl_booking as b')
            ->join('tbl_tours as t', 't.tourId', '=', 'b.tourId')
            ->join('tbl_checkout as c', 'c.bookingId', '=', 'b.bookingId')
            ->where('b.bookingId', $bookingId)->where('b.userId', $this->getUserId())
            ->select('t.*', 'c.*', 'b.*')->first();
        abort_unless($tour_booked, 404);
        $bankReviews = \App\Services\GiaoDichChoDoiSoat::forBookings([$bookingId])->get($bookingId, collect());
        $bankExcess = \App\Services\GiaoDichChoDoiSoat::excessForBooking($bookingId);
        $hide = !in_array($tour_booked->bookingStatus, ['c', 'f'])
            && $tour_booked->cancelStatus !== 'pending'
            && $tour_booked->startDate && Carbon::parse($tour_booked->startDate)->gte(now()->addDays(7)) ? '' : 'hide';
        $proofs = DB::table('tbl_transfer_proofs')->where('bookingId', $bookingId)->orderByDesc('id')->get();
        $passengers = DB::table('tbl_booking_passengers')->where('bookingId', $bookingId)->orderBy('passengerNumber')->get();
        $groupSummary = app(\App\Services\NhomTour::class)->summary($tour_booked->tourId, $tour_booked->groupNumber);
        $pickup = app(\App\Services\DiemDonTour::class)->forGroup((int) $tour_booked->tourId, (int) $tour_booked->groupNumber);
        $canEditPassengers = !\Illuminate\Support\Facades\Schema::hasTable('tbl_guide_assignments') || !DB::table('tbl_guide_assignments')->where('tour_id',$tour_booked->tourId)->where('groupNumber',$tour_booked->groupNumber)->whereIn('tour_status',['in_progress','completed','cancelled'])->exists();
        return response()->view('clients.tour-da-dat', compact('canEditPassengers', 'paymentVersion', 'bankExcess', 'bankReviews', 'pickup', 'groupSummary', 'title', 'tour_booked', 'hide', 'bookingId', 'proofs', 'passengers'))->header('Cache-Control', 'private, no-store');
    }

    public function updatePassenger(Request $request,int $bookingId,int $number)
    {
        $data=$request->validate(['version'=>'required|string|size:64','nationality'=>'required|string|max:100','preferredLanguage'=>'required|string|max:100','documentType'=>'nullable|string|in:cccd,passport','documentNumber'=>'nullable|string|max:30']);
        app(\App\Services\BoSungHanhKhach::class)->update((int)$this->getUserId(),$bookingId,$number,$data);
        return redirect()->route('tour-booked',['bookingId'=>$bookingId])->with('success','Đã cập nhật thông tin hành khách và lưu lịch sử thay đổi.');
    }

    public function paymentStatus(int $id)
    {
        return response()->json(['version' => app(\App\Services\TrangThaiThanhToan::class)->version($id, (int) $this->getUserId())])
            ->header('Cache-Control', 'private, no-store');
    }

    public function cancelBooking(Request $req, QuyTrinhDatTour $workflow)
    {
        $data = $req->validate(['bookingId' => 'required|integer|min:1', 'reason' => 'required|string|min:5|max:1000']);
        $workflow->requestCancellation((int) $data['bookingId'], (int) $this->getUserId(), $data['reason']);
        return redirect()->route('tour-booked', ['bookingId' => $data['bookingId']])->with('success', 'Đã gửi yêu cầu hủy. Nhân viên sẽ kiểm tra và phản hồi tại đây.');
    }

    public function reportTransfer(Request $req, QuyTrinhDatTour $workflow)
    {
        $data = $req->validate(['bookingId' => 'required|integer|min:1', 'proof' => 'required|image|mimes:jpg,jpeg,png,webp|dimensions:min_width=1,min_height=1|max:5120'],
            ['proof.required' => 'Vui lòng chọn ảnh chuyển khoản.', 'proof.max' => 'Ảnh tối đa 5 MB.']);
        $correction = $req->boolean('correction');
        $path = null;
        $ocrText = null;
        $ocrMessage = '';
        if (app(\App\Services\DocAnhChuyenKhoan::class)->enabled()) {
            // Authorize before the expensive image recognition operation.
            abort_unless(DB::table('tbl_booking')->where('bookingId', $data['bookingId'])->where('userId', $this->getUserId())->exists(), 404);
            try {
                $ocrText = app(\App\Services\DocAnhChuyenKhoan::class)->read($req->file('proof')->getRealPath());
            } catch (\Throwable $e) {
                // Fail closed: OCR errors retain the ordinary manual review flow.
                \Illuminate\Support\Facades\Log::warning('Transfer OCR failed', ['bookingId' => $data['bookingId'], 'exception' => get_class($e), 'message' => $e->getMessage()]);
                $ocrText = null;
            }
        }
        try {
            DB::transaction(function () use ($req, $data, $workflow, &$path, $ocrText, &$ocrMessage, $correction) {
                $booking = DB::table('tbl_booking')->where('bookingId', $data['bookingId'])->lockForUpdate()->first();
                abort_unless($booking && (int) $booking->userId === (int) $this->getUserId(), 404);
                $checkout = DB::table('tbl_checkout')->where('bookingId', $booking->bookingId)->first();
                abort_unless($checkout && $checkout->paymentMethod === 'bank-transfer' && ($correction || $checkout->paymentStatus !== 'y') && !in_array($booking->bookingStatus, ['c', 'f']), 422, 'Đơn không còn nhận ảnh chuyển khoản.');
                if ($correction) abort_unless(DB::table('tbl_transfer_proofs')->where('bookingId', $booking->bookingId)->exists(), 422);
                $path = $req->file('proof')->store('transfer-proofs', 'local');
                if (!$path) throw new \RuntimeException('Không lưu được ảnh chuyển khoản.');
                $proofId = DB::table('tbl_transfer_proofs')->insertGetId(['bookingId' => $booking->bookingId, 'path' => $path, 'created_at' => now(), 'isCorrection'=>$correction, 'correctionStatus'=>$correction ? 'pending' : null]);
                \App\Services\ThongBaoQuanTri::send((int) $booking->bookingId, 'Khách gửi ảnh chuyển khoản', 'Có ảnh chuyển khoản mới. Mở đơn để kiểm tra kết quả đối chiếu; ảnh không phải xác nhận tiền đã vào ngân hàng.');
                if ($correction) {
                    $ocrMessage = app(\App\Services\DuyetAnhThuNghiem::class)->review($booking, $proofId, hash_file('sha256', $req->file('proof')->getRealPath()), $ocrText);
                    $review = DB::table('tbl_transfer_ocr_reviews')->where('proofId',$proofId)->latest('id')->first();
                    DB::table('tbl_transfer_proofs')->where('id',$proofId)->update(['correctionStatus'=>$review && in_array($review->status,['demo_approved','checked']) ? 'checked' : 'pending', 'correctionNote'=>$ocrMessage ?: 'OCR chưa bật. Chờ nhân viên kiểm tra.']);
                    $ocrMessage = $ocrMessage ?: 'Đã gửi lại ảnh. OCR chưa bật, vui lòng chờ nhân viên kiểm tra.';
                    return;
                }
                $workflow->reportTransfer((int) $booking->bookingId, (int) $this->getUserId());
                $ocrMessage = app(\App\Services\DuyetAnhThuNghiem::class)->review($booking, $proofId, hash_file('sha256', $req->file('proof')->getRealPath()), $ocrText);
            });
        } catch (\Throwable $e) {
            if ($path) \Illuminate\Support\Facades\Storage::disk('local')->delete($path);
            throw $e;
        }
        return redirect()->route('tour-booked', ['bookingId' => $data['bookingId']])->with('success', $ocrMessage ?: 'Đã báo chuyển khoản. Đơn chỉ được ghi nhận đã thanh toán sau khi nhân viên đối chiếu.');
    }
    public function transferProof(int $id)
    {
        $proof = DB::table('tbl_transfer_proofs as p')->join('tbl_booking as b', 'b.bookingId', '=', 'p.bookingId')->where('p.id', $id)->select('p.path', 'b.userId')->first();
        abort_unless($proof, 404);
        $admin = session()->has('admin') ? DB::table('tbl_admin')->where('username', session('admin'))->first() : null;
        $authorizedAdmin = $admin && ($admin->role ?? 'admin') !== 'guide' && ($admin->guideEnabled ?? true);
        abort_unless($authorizedAdmin || (session()->has('username') && (int) $proof->userId === (int) $this->getUserId()), 403);
        return \Illuminate\Support\Facades\Storage::disk('local')->response($proof->path, null, ['Cache-Control' => 'private, no-store', 'X-Content-Type-Options' => 'nosniff']);
    }
}
