<?php

namespace App\Http\Controllers\clients;

use App\Http\Controllers\Controller;
use App\Models\clients\DuLieuTour as Tours;
use Illuminate\Http\Request;

class DieuKhienDiemDen extends Controller
{
    private $tours;
    public function __construct(){
        $this->tours = new Tours();
    }

    public function index(Request $request)
    {
        $request->validate(['q' => 'nullable|string|max:100', 'region' => 'nullable|in:b,t,n', 'place' => 'nullable|string|max:80']);
        $title = 'Điểm đến';
        $allDestinations = collect(config('destinations'));
        $search = trim((string) $request->query('q', ''));
        $region = $request->query('region', '');
        $selected = null;
        $tours = collect();
        if ($request->filled('place')) {
            $selected = $allDestinations->get($request->query('place'));
            abort_unless($selected, 404);
            $tours = $this->tours->searchTours(['destination' => $selected['keyword']]);
        }
        $destinations = $allDestinations->filter(function ($destination) use ($search, $region) {
            return (!$region || $destination['region'] === $region)
                && ($search === '' || str_contains(\Illuminate\Support\Str::lower(\Illuminate\Support\Str::ascii($destination['name'])), \Illuminate\Support\Str::lower(\Illuminate\Support\Str::ascii($search))));
        });
        return view('clients.diem-den', compact('title', 'destinations', 'search', 'region', 'selected', 'tours'));
    }

    
}
