<?php
namespace App\Http\Controllers\admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class DieuKhienDoiChieuAnh extends Controller
{
    public function correction(Request $request, int $id)
    {
        $data = $request->validate(['decision'=>'required|in:checked,resubmit','note'=>'required|string|min:5|max:1000']);
        DB::transaction(function () use ($id, $data) {
            $candidate = DB::table('tbl_transfer_proofs')->where('id',$id)->first();
            abort_unless($candidate, 404);
            $booking = DB::table('tbl_booking')->where('bookingId',$candidate->bookingId)->lockForUpdate()->first();
            abort_unless($booking, 404);
            $proof = DB::table('tbl_transfer_proofs')->where('id',$id)->lockForUpdate()->first();
            abort_unless($proof && $proof->isCorrection, 404);
            if ($proof->correctionStatus !== 'pending') throw ValidationException::withMessages(['decision'=>'Ảnh đã được kiểm tra. Vui lòng tải lại trang.']);
            DB::table('tbl_transfer_proofs')->where('id',$id)->update(['correctionStatus'=>$data['decision'],'correctionNote'=>$data['note'],'correctionReviewer'=>(string)session('admin'),'correctionReviewedAt'=>now()]);
            DB::table('tbl_transfer_ocr_reviews')->where('proofId',$id)->where('status','pending')->update(['status'=>$data['decision']==='checked' ? 'checked' : 'rejected','reason'=>'Nhân viên đã kiểm tra ảnh đính chính; không ghi nhận thêm tiền.','reviewNote'=>$data['note'],'reviewedBy'=>(string)session('admin'),'reviewedAt'=>now()]);
            \App\Services\ThongBaoDonTour::send($booking, 'Kết quả kiểm tra ảnh đính chính', $data['decision']==='checked' ? 'Ảnh đã được kiểm tra. Xem phản hồi trong chi tiết đơn.' : 'Ảnh cần được gửi lại. Xem lý do trong chi tiết đơn.');
        });
        return back()->with('success','Đã phản hồi ảnh đính chính. Trạng thái thanh toán không thay đổi.');
    }

}
