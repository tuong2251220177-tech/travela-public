<?php

namespace App\Http\Controllers\clients;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class DieuKhienHuongDanVien extends Controller
{
    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function index()
    {
        $title = 'Hướng dẫn viên';

        $guides = collect();

        if (Schema::hasTable('tbl_admin')) {
            $select = [
                'a.adminId as id',
                'a.username as name',
                'a.email',
            ];

            if (Schema::hasColumn('tbl_admin', 'full_name')) {
                $select[] = 'a.full_name';
            }

            if (Schema::hasColumn('tbl_admin', 'avatar')) {
                $select[] = 'a.avatar';
            }

            if (Schema::hasColumn('tbl_admin', 'description')) {
                $select[] = 'a.description';
            }

            foreach (['languages', 'specialties'] as $column) {
                if (Schema::hasColumn('tbl_admin', $column)) $select[] = 'a.'.$column;
            }

            $query = DB::table('tbl_admin as a')->select($select);
            $query->where('a.guideEnabled', true);

            if (Schema::hasColumn('tbl_admin', 'role')) {
                $query->where('a.role', 'guide');
            } else {
                $query->where(function ($q) {
                    $q->where('a.username', 'not like', '%admin%')
                        ->where('a.username', '!=', 'admin');
                });
            }

            $guides = $query->orderBy('a.adminId')->get();
        }

        $guides = $guides->map(function ($guide) {
            $avatar = trim((string) ($guide->avatar ?? ''));
            if ($avatar !== '' && !str_contains($avatar, '/')) {
                $avatar = 'admin/assets/images/user-profile/'.$avatar;
            }
            $guide->avatar = $avatar !== '' && !str_contains($avatar, '..') && is_file(public_path($avatar)) ? $avatar : null;
            $guide->display_name = trim((string) ($guide->full_name ?? '')) ?: $guide->name;
            $guide->description = trim((string) ($guide->description ?? ''));
            $guide->language_labels = collect(explode(';', $guide->languages ?? ''))->map(fn ($language) => trim($language))->filter()->unique()->values();
            return $guide;
        });

        return view('clients.huong-dan-vien', compact('title', 'guides'));
    }

    /**
     * Show the form for creating a new resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function create()
    {
        //
    }

    /**
     * Store a newly created resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function store(Request $request)
    {
        //
    }

    /**
     * Display the specified resource.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function show($id)
    {
        //
    }

    /**
     * Show the form for editing the specified resource.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function edit($id)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function update(Request $request, $id)
    {
        //
    }

    /**
     * Remove the specified resource from storage.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function destroy($id)
    {
        //
    }
}
