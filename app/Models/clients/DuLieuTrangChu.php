<?php

namespace App\Models\clients;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class DuLieuTrangChu extends Model
{
    use HasFactory;

    protected $table = 'tbl_tours';

    public function getHomeTours()
    {
        // Lấy thông tin tour
        $tours = DB::table($this->table)
            ->where('availability', 1)->whereDate('tbl_tours.startDate', '>=', now('Asia/Ho_Chi_Minh')->toDateString())
            ->take(6)
            ->get();

        foreach ($tours as $tour) {
            // Lấy danh sách hình ảnh thuộc về tour
            $tour->images = DB::table('tbl_images')
                ->where('tourId', $tour->tourId)
                ->orderByRaw('CASE WHEN imageURL = (SELECT coverImage FROM tbl_tours WHERE tbl_tours.tourId = tbl_images.tourId) THEN 0 ELSE 1 END')->orderBy('imageURL')->pluck('imageURL');

            // Tạo instance của Tours và gọi reviewStats
            $toursModel = new DuLieuTour();
            $tour->rating = $toursModel->reviewStats($tour->tourId)->averageRating;
        }

        return $tours;
    }
}
