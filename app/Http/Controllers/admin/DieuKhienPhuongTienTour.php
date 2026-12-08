<?php
namespace App\Http\Controllers\admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class DieuKhienPhuongTienTour extends Controller
{
    private function tour(int $id): object
    {
        $tour = DB::table('tbl_tours')->where('tourId', $id)->first();
        abort_unless($tour && empty($tour->privateRequestId), 404);
        return $tour;
    }

    public function index(int $tourId)
    {
        return view('admin.phuong-tien-tour', ['title' => 'Phương tiện di chuyển', 'tour' => $this->tour($tourId),
            'options' => DB::table('tbl_tour_transport_options')->where('tourId', $tourId)->orderBy('id')->get()]);
    }

    public function store(Request $request, int $tourId)
    {
        $this->tour($tourId);
        $data = $request->validate(['name' => 'required|string|max:100', 'surcharge' => 'required|integer|min:0|max:100000000',
            'chargeUnit' => 'required|in:person,booking',
            'image' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:5120|dimensions:min_width=1,min_height=1']);
        unset($data['image']);
        $path = $request->hasFile('image') ? $request->file('image')->store('', 'transport') : null;
        try {
            DB::table('tbl_tour_transport_options')->insert($data + ['imagePath' => $path, 'tourId' => $tourId, 'active' => true, 'created_at' => now(), 'updated_at' => now()]);
        } catch (\Throwable $exception) {
            if ($path) Storage::disk('transport')->delete($path);
            throw $exception;
        }
        return back()->with('success', 'Đã thêm phương tiện.');
    }

    public function update(Request $request, int $tourId, int $optionId)
    {
        $this->tour($tourId);
        $data = $request->validate(['surcharge' => 'required|integer|min:0|max:100000000',
            'chargeUnit' => 'required|in:person,booking', 'active' => 'required|boolean',
            'remove_image' => 'nullable|boolean',
            'image' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:5120|dimensions:min_width=1,min_height=1']);
        abort_unless(DB::table('tbl_tour_transport_options')->where('tourId', $tourId)->where('id', $optionId)->exists(), 404);
        unset($data['image'], $data['remove_image']);
        $path = $request->hasFile('image') ? $request->file('image')->store('', 'transport') : null;
        $oldPath = null;
        try {
            DB::transaction(function () use ($request, $tourId, $optionId, $data, $path, &$oldPath) {
                $option = DB::table('tbl_tour_transport_options')->where('tourId', $tourId)->where('id', $optionId)->lockForUpdate()->first();
                abort_unless($option, 404);
                if ($path || $request->boolean('remove_image')) {
                    $oldPath = $option->imagePath;
                    $data['imagePath'] = $path;
                }
                DB::table('tbl_tour_transport_options')->where('id', $optionId)->update($data + ['updated_at' => now()]);
            });
        } catch (\Throwable $exception) {
            if ($path) Storage::disk('transport')->delete($path);
            throw $exception;
        }
        if ($oldPath) Storage::disk('transport')->delete($oldPath);
        return back()->with('success', 'Đã cập nhật. Giá trong các đơn đã đặt được giữ nguyên.');
    }
}
