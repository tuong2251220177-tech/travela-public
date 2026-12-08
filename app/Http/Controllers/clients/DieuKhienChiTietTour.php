<?php

namespace App\Http\Controllers\clients;

use App\Http\Controllers\Controller;
use App\Models\clients\DuLieuTour as Tours;
use Illuminate\Http\Request;
use App\Services\GoiYTour;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class DieuKhienChiTietTour extends Controller
{

    private $tours;

    public function __construct()
    {
        parent::__construct(); // Gọi constructor của Controller để khởi tạo $user
        $this->tours = new Tours();
    }
    public function index($id = 0)
    {
        $title = 'Chi tiết tours';
        $userId = $this->getUserId();

        $tourDetail = $this->tours->getTourDetail($id);
        abort_unless($tourDetail && empty($tourDetail->privateRequestId), 404);
        $getReviews = $this->tours->getReviews($id);
        $reviewStats = $this->tours->reviewStats($id);

        $avgStar = round($reviewStats->averageRating);
        $countReview = $reviewStats->reviewCount;

        $checkReviewExist = $this->tours->checkReviewExist($id, $userId);
        $completed = $userId && DB::table('tbl_booking')->where('tourId', $id)->where('userId', $userId)->where('bookingStatus', 'f')->exists();
        if (!$checkReviewExist && $completed) {
            $checkDisplay = '';
        } else {
            $checkDisplay = 'hide';
        }

        
        $tourRecommendations = $this->tours->toursRecommendation(app(GoiYTour::class)->forTour((int) $id));
        if ($tourRecommendations->isEmpty()) {
            $fallback = DB::table('tbl_tours')->where('availability', 1)->whereDate('startDate', '>=', now('Asia/Ho_Chi_Minh')->toDateString())->whereNull('privateRequestId')
                ->where('tourId', '!=', $id)->where('startDate', '>', now())
                ->orderBy('startDate')->orderBy('tourId')->limit(6)->pluck('tourId')->all();
            $tourRecommendations = $this->tours->toursRecommendation($fallback);
        }
        // dd($tourRecommendations);    
        // dd($avgStar);

        return view('clients.chi-tiet-tour', compact('title', 'tourDetail', 'getReviews', 'avgStar', 'countReview', 'checkDisplay','tourRecommendations'));
    }

    public function checkBooking(Request $req)
    {
        $data = $req->validate(['tourId' => 'required|integer|min:1|exists:tbl_tours,tourId']);
        $userId = $this->getUserId();
        return response()->json(['success' => DB::table('tbl_booking')->where('tourId', $data['tourId'])
            ->where('userId', $userId)->where('bookingStatus', 'f')->exists()
            && !$this->tours->checkReviewExist($data['tourId'], $userId)]);
    }

    public function reviews(Request $req)
    {
        $userId = $this->getUserId();
        $data = $req->validate([
            'tourId' => 'required|integer|min:1|exists:tbl_tours,tourId',
            'rating' => 'required|integer|between:1,5',
            'message' => 'required|string|max:2000',
        ], ['rating.between' => 'Vui lòng chọn từ 1 đến 5 sao.', 'message.max' => 'Đánh giá tối đa 2.000 ký tự.']);
        $tourId = $data['tourId'];
        DB::transaction(function () use ($userId, $tourId, $data) {
            // Serialize submissions by the same customer, including concurrent requests.
            $user = DB::table('tbl_users')->where('userId', $userId)->lockForUpdate()->first();
            abort_unless($user, 403);
            $tour = DB::table('tbl_tours')->where('tourId', $tourId)->first();
            abort_unless($tour && empty($tour->privateRequestId), 404);
            abort_unless(DB::table('tbl_booking')->where('tourId', $tourId)->where('userId', $userId)
                ->where('bookingStatus', 'f')->exists(), 403, 'Chỉ khách đã hoàn thành tour mới được đánh giá.');
            if ($this->tours->checkReviewExist($tourId, $userId)) {
                throw ValidationException::withMessages(['message' => 'Bạn đã đánh giá tour này.']);
            }
            $this->tours->createReviews(['tourId' => $tourId, 'userId' => $userId,
                'comment' => $data['message'], 'rating' => $data['rating'], 'timestamp' => now()]);
        }, 3);
        $tourDetail = $this->tours->getTourDetail($tourId);
        $getReviews = $this->tours->getReviews($tourId);
        $reviewStats = $this->tours->reviewStats($tourId);

        $avgStar = round($reviewStats->averageRating);
        $countReview = $reviewStats->reviewCount;

        // Trả về phản hồi thành công
        return response()->json([
            'success' => true,
            'message' => 'Đánh giá của bạn đã được gửi thành công!',
            'data' => view('clients.partials.danh-gia', compact('tourDetail', 'getReviews', 'avgStar', 'countReview'))->render()
        ], 200);
    }
}
