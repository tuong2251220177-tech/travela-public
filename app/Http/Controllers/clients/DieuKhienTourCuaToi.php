<?php

namespace App\Http\Controllers\clients;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class DieuKhienTourCuaToi extends Controller
{
    public function __construct()
    {
        parent::__construct(); // Gọi constructor của Controller để khởi tạo $user
    }

    public function index(Request $request)
    {
        $title = 'Tours đã đặt';
        $userId = $this->getUserId();
        
            $status = $request->query('status', 'all');
            $period = $request->query('period', 'all');
            $allowedStatuses = ['all', 'p', 'b', 'y', 'f', 'c'];
            $allowedPeriods = ['all', 'upcoming', 'completed'];
            $status = in_array($status, $allowedStatuses, true) ? $status : 'all';
            $period = in_array($period, $allowedPeriods, true) ? $period : 'all';

            $myTours = $this->user->getMyTours($userId, $status, $period);
            $tourCounts = [
                'all' => $this->user->getMyTours($userId)->count(),
                'upcoming' => $this->user->getMyTours($userId, 'all', 'upcoming')->count(),
                'completed' => $this->user->getMyTours($userId, 'all', 'completed')->count(),
            ];
        $request->validate(['q' => 'nullable|string|max:150', 'sort' => 'nullable|in:newest,upcoming']);
        $search = trim((string) $request->query('q', ''));
        $sort = $request->query('sort', 'newest');
        if ($search !== '') {
            $myTours = $myTours->filter(fn ($tour) => (string) $tour->bookingId === ltrim($search, '#') || mb_stripos($tour->title, $search) !== false);
        }
        if ($sort === 'upcoming') {
            $myTours = $myTours->sortBy(fn ($tour) => $tour->startDate ?: '9999-12-31');
        }
        $page = max(1, (int) $request->query('page', 1));
        $myTours = new \Illuminate\Pagination\LengthAwarePaginator($myTours->forPage($page, 6)->values(), $myTours->count(), 6, $page, ['path' => $request->url(), 'query' => $request->query()]);
        $bankReviews = \App\Services\GiaoDichChoDoiSoat::forBookings($myTours->pluck('bookingId')->all());
        return response()->view('clients.tour-cua-toi', compact('title', 'myTours', 'status', 'period', 'tourCounts', 'search', 'sort', 'bankReviews'))->header('Cache-Control', 'private, no-store');
    }
}
