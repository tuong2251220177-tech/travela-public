<?php

namespace App\Http\Controllers\clients;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\clients\DuLieuTrangChu as Home;
use App\Models\clients\DuLieuTour as Tours;
use App\Services\GoiYTour;

class DieuKhienTrangChu extends Controller
{
    private $homeTours;
    private $tours;

    public function __construct()
    {
        parent::__construct();
        $this->homeTours = new Home();
        $this->tours = new Tours();
    }
    public function index()
    {
        $title = 'Trang chủ';
        $tours = $this->homeTours->getHomeTours();

        $userId = $this->getUserId();
        if ($userId) {
            
            $tourIds = app(GoiYTour::class)->forUser((int) $userId);

            $toursPopular = $this->tours->toursRecommendation($tourIds);

            if ($toursPopular->isEmpty()) {
                $toursPopular = $this->tours->toursPopular(6);
                
            }

            // dd($toursPopular);
        }else {
            $toursPopular = $this->tours->toursPopular(6);
        }

        // dd($toursPopular);
        $homeReviews = \Illuminate\Support\Facades\DB::table('tbl_reviews as r')
            ->join('tbl_users as u', 'u.userId', '=', 'r.userId')
            ->join('tbl_tours as t', 't.tourId', '=', 'r.tourId')
            ->where('t.availability', 1)->whereNotNull('r.comment')->where('r.comment', '<>', '')
            ->orderByDesc('r.timestamp')->limit(3)
            ->get(['r.comment', 'r.rating', 'u.username as fullName', 't.title', 't.tourId']);
        $homeDestinations = \Illuminate\Support\Facades\DB::table('tbl_tours')
            ->where('availability', 1)->whereDate('startDate', '>=', now('Asia/Ho_Chi_Minh')->toDateString())->whereNotNull('destination')->where('destination', '<>', '')
            ->distinct()->orderBy('destination')->pluck('destination');
        return view('clients.trang-chu', compact('title', 'tours', 'toursPopular', 'homeReviews', 'homeDestinations'));
    }


}
