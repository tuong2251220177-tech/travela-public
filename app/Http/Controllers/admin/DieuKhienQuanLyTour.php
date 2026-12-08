<?php

namespace App\Http\Controllers\admin;

use App\Http\Controllers\Controller;
use App\Models\admin\DuLieuTour;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Intervention\Image\Facades\Image;

class DieuKhienQuanLyTour extends Controller
{
    private $tours;

    private function rejectPrivateTour(int $id): void
    {
        $tour = \Illuminate\Support\Facades\DB::table('tbl_tours')->where('tourId', $id)->first();
        abort_if($tour && !empty($tour->privateRequestId), 422, 'Lịch trình riêng đã chốt theo báo giá, không sửa hoặc xóa qua quản lý tour ghép.');
    }

    public function __construct()
    {
        $this->tours = new DuLieuTour();
    }
    public function index(Request $request)
    {
        $title = 'Quản lý tour';
        $filters = $request->validate([
            'q'=>'nullable|string|max:100', 'domain'=>'nullable|in:b,t,n',
            'availability'=>'nullable|in:0,1', 'from'=>'nullable|date_format:d/m/Y',
            'to'=>'nullable|date_format:d/m/Y', 'page'=>'nullable|integer|min:1',
        ]);
        $from = !empty($filters['from']) ? Carbon::createFromFormat('!d/m/Y', $filters['from']) : null;
        $to = !empty($filters['to']) ? Carbon::createFromFormat('!d/m/Y', $filters['to'])->endOfDay() : null;
        if ($from && $to && $to->lt($from)) {
            throw \Illuminate\Validation\ValidationException::withMessages(['to'=>'Đến ngày phải bằng hoặc sau Từ ngày.']);
        }
        $allTours = $this->tours->getAllTours();
        $hasTours = $allTours->isNotEmpty();
        $filtered = $allTours->filter(function ($tour) use ($filters, $from, $to) {
            $term = mb_strtolower(trim($filters['q'] ?? ''));
            if ($term !== '' && !str_contains(mb_strtolower('#'.$tour->tourId.' '.$tour->title), $term)) return false;
            if (!empty($filters['domain']) && $tour->domain !== $filters['domain']) return false;
            if (isset($filters['availability']) && $filters['availability'] !== '' && (int)$tour->availability !== (int)$filters['availability']) return false;
            if (($from || $to) && !$tour->startDate) return false;
            $date = $tour->startDate ? Carbon::parse($tour->startDate) : null;
            return (!$from || $date->gte($from)) && (!$to || $date->lte($to));
        })->values();
        $page = (int)($filters['page'] ?? 1);
        $tours = new \Illuminate\Pagination\LengthAwarePaginator($filtered->forPage($page, 10)->values(), $filtered->count(), 10, $page, [
            'path'=>$request->url(), 'query'=>$request->query(),
        ]);
        $images = \Illuminate\Support\Facades\DB::table('tbl_images')->whereIn('tourId', $tours->pluck('tourId'))
            ->orderByRaw('CASE WHEN imageURL = (SELECT coverImage FROM tbl_tours WHERE tbl_tours.tourId = tbl_images.tourId) THEN 0 ELSE 1 END')->orderBy('imageURL')->get()->groupBy('tourId')->map(fn ($rows) => $rows->first()->imageURL);
        $bookingCounts = DB::table('tbl_booking')->whereIn('tourId', $tours->pluck('tourId'))
            ->selectRaw('tourId, COUNT(*) as total')->groupBy('tourId')->pluck('total', 'tourId');
        return view('admin.danh-sach-tour', compact('title', 'tours', 'filters', 'images', 'hasTours', 'bookingCounts'));
    }

    public function closeBooking(Request $request, int $tourId)
    {
        DB::transaction(function () use ($tourId) {
            $tour = DB::table('tbl_tours')->where('tourId', $tourId)->lockForUpdate()->first();
            abort_unless($tour, 404);
            abort_if(!empty($tour->privateRequestId), 422, 'Tour riêng được quản lý trong hồ sơ yêu cầu riêng.');
            DB::table('tbl_tours')->where('tourId', $tourId)->update(['availability' => 0]);
        });
        return back()->with('tour_status_success', 'Đã ngừng mở đặt. Các đơn đã đặt và lịch sử tour được giữ nguyên.');
    }

    public function pageAddTours()
    {
        $title = 'Thêm Tours';

        return view('admin.them-tour', compact('title'));
    }

    public function uploadItineraryImage(Request $request)
    {
        $request->validate(['upload' => 'required|image|mimes:jpg,jpeg,png,webp|max:10240|dimensions:min_width=1,min_height=1']);
        $file = $request->file('upload');
        $name = (string) \Illuminate\Support\Str::uuid() . '.' . $file->extension();
        $file->move(public_path('admin/assets/images/itinerary'), $name);
        return response()->json(['uploaded' => 1, 'fileName' => $name, 'url' => asset('admin/assets/images/itinerary/' . $name)]);
    }

    public function addTours(Request $request)
    {
        $this->validatePrices($request);
        $request->validate(['number' => 'required|integer|min:1|max:200', 'minGuests' => 'required|integer|min:1|lte:number']);
        $dates = $this->tourDates($request);
        $request->validate([
            'name' => 'required|string|max:255',
            'destination' => 'required|string|max:255',
            'domain' => 'required|in:b,t,n',
            'description' => 'required|string',
            'creation_key' => 'nullable|uuid',
            'tourId' => 'nullable|integer',
        ]);
        if (trim(html_entity_decode(strip_tags($request->input('description')), ENT_QUOTES, 'UTF-8'), " \t\n\r\0\x0B\xc2\xa0") === '') {
            throw \Illuminate\Validation\ValidationException::withMessages(['description' => 'Vui lòng nhập mô tả tour.']);
        }
        $name = $request->input('name');
        $destination = $request->input('destination');
        $domain = $request->input('domain');
        $quantity = $request->input('number');
        $price_adult = $request->input('price_adult');
        $price_child = $request->input('price_child');
        $description = $request->input('description');

        $dataTours = [
            'title' => $name,

            'description' => $description,
            'images' => '',
            'quantity' => $quantity, 'maxGuests' => $quantity, 'minGuests' => $request->integer('minGuests'),
            'priceAdult' => $price_adult,
            'priceChild' => $price_child,
            'pickupPoint' => $request->input('pickup_point'),

            'itinerary' => '',
            'destination' => $destination,
            'domain' => $domain,
            'availability' => 0,


        ];
        // dd($dataTours);

        $key = $request->input('creation_key');
        $existingId = $request->input('tourId') ?: ($key ? session('tour_creation.' . $key) : null);
        if ($existingId) {
            abort_unless((int) session('pending_tour_id') === (int) $existingId, 403);
            $this->rejectPrivateTour((int) $existingId);
            $query = \Illuminate\Support\Facades\DB::table('tbl_tours')->where('tourId', $existingId)->where('availability', 0);
            abort_unless($query->exists(), 422, 'Tour không còn ở trạng thái đang tạo.');
            unset($dataTours['images'], $dataTours['itinerary'], $dataTours['availability']);
            $query->update(array_merge($dataTours, $dates));
            $createTour = (int) $existingId;
        } else {
            $createTour = $this->tours->createTours(array_merge($dataTours, $dates));
        }
        if ($key) session(['tour_creation.' . $key => $createTour]);
        session(['pending_tour_id' => $createTour]);

        // dd($createTour);
        return response()->json([
            'success' => true,
            'message' => 'Tour added successfully!',
            'tourId' => $createTour
        ]);

    }

    public function addImagesTours(Request $request)
    {
        $request->merge(['tourId' => $request->input('tourId') ?: session('pending_tour_id')]);
        $request->validate([
            'tourId' => 'required|integer|exists:tbl_tours,tourId',
            'image' => 'required|image|mimes:jpg,jpeg,png,webp|dimensions:min_width=1,min_height=1|max:10240',
            'upload_key' => 'required|uuid',
        ], ['image.max' => 'Ảnh không được vượt quá 10 MB.']);
        abort_unless((int) $request->input('tourId') === (int) session('pending_tour_id'), 403);
        return \Illuminate\Support\Facades\DB::transaction(function () use ($request) {
        $tour = \Illuminate\Support\Facades\DB::table('tbl_tours')->where('tourId', $request->input('tourId'))->lockForUpdate()->first();
        abort_unless($tour && (int) $tour->availability === 0 && empty($tour->privateRequestId), 422);
        $filename = $request->input('upload_key') . '.' . $request->file('image')->extension();
        $images = \Illuminate\Support\Facades\DB::table('tbl_images')->where('tourId', $tour->tourId);
        if ((clone $images)->where('imageURL', $filename)->exists()) {
            return response()->json(['success' => true, 'data' => ['filename' => $filename, 'tourId' => $tour->tourId]]);
        }
        if ($images->count() >= 5) {
            return response()->json(['success' => false, 'message' => 'Tour đã có đủ 5 ảnh. Hãy xóa ảnh trước khi thêm ảnh khác.'], 422);
        }
        try {
            $image = $request->file('image');
            $tourId = $request->input('tourId') ?: session('pending_tour_id');

            if (!$tourId) {
                return response()->json(['success' => false, 'message' => 'Không tìm thấy tour cần lưu ảnh.'], 422);
            }

            // Kiểm tra xem file có hợp lệ không
            if (!$image->isValid()) {
                return response()->json(['success' => false, 'message' => 'Invalid file upload'], 400);
            }

            // Lấy tên gốc của file (không bao gồm đường dẫn)
            $originalName = pathinfo($image->getClientOriginalName(), PATHINFO_FILENAME);

            // Lấy phần mở rộng của file
            $extension = $image->getClientOriginalExtension();

            // Tạo tên file mới: [original_name]_[timestamp].[extension]
            $filename = $request->input('upload_key') . '.' . $image->extension();

            // Resize hình ảnh về kích thước 400x350
            // Preserve the validated original without requiring GD to decode large images.

            // Di chuyển file vào thư mục đích
            $destinationPath = public_path('admin/assets/images/gallery-tours/');
            $image->move($destinationPath, $filename);

            // Tạo dữ liệu để lưu vào cơ sở dữ liệu
            $dataUpload = [
                'tourId' => $tourId,
                'imageURL' => $filename,
                'description' => $originalName
            ];

            // Lưu thông tin vào cơ sở dữ liệu
            $uploadImage = $this->tours->uploadImages($dataUpload);

            // Kiểm tra kết quả lưu trữ
            if ($uploadImage) {
                return response()->json([
                    'success' => true,
                    'message' => 'Image uploaded successfully',
                    'data' => [
                        'filename' => $filename,
                        'tourId' => $tourId
                    ]
                ], 200);
            }

            return response()->json(['success' => false, 'message' => 'Failed to save image data'], 500);
        } catch (\Exception $e) {
            // Xử lý lỗi bất ngờ
            return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
        }
        });
    }

    public function removeCreationImage(Request $request)
    {
        $data = $request->validate(['tourId' => 'required|integer', 'upload_key' => 'required|uuid']);
        abort_unless((int) $data['tourId'] === (int) session('pending_tour_id'), 403);
        return \Illuminate\Support\Facades\DB::transaction(function () use ($data) {
            $tour = \Illuminate\Support\Facades\DB::table('tbl_tours')->where('tourId', $data['tourId'])->lockForUpdate()->first();
            abort_unless($tour && (int) $tour->availability === 0 && empty($tour->privateRequestId), 422);
            $image = \Illuminate\Support\Facades\DB::table('tbl_images')->where('tourId', $data['tourId'])->where('imageURL', 'like', $data['upload_key'] . '.%');
            $filename = $image->value('imageURL');
            if ($filename) {
                $path = public_path('admin/assets/images/gallery-tours/' . basename($filename));
                if (is_file($path) && !unlink($path)) {
                    return response()->json(['success' => false, 'message' => 'Chưa xóa được ảnh. Vui lòng thử lại.'], 500);
                }
                $image->delete();
            }
            return response()->json(['success' => true]);
        });
    }

    public function addTimeline(Request $request)
    {
        $request->merge(['tourId' => $request->input('tourId') ?: session('pending_tour_id')]);
        $request->validate(['tourId' => 'required|integer|min:1', 'creation_key' => 'nullable|uuid']);
        $tourId = $request->integer('tourId');
        $key = $request->input('creation_key');
        $knownCreation = $key && (int) session('tour_creation.' . $key) === $tourId;
        abort_unless($tourId === (int) session('pending_tour_id') || $knownCreation, 403);
        \Illuminate\Support\Facades\DB::transaction(function () use ($request, $tourId, $knownCreation) {
            $tour = \Illuminate\Support\Facades\DB::table('tbl_tours')->where('tourId', $tourId)->lockForUpdate()->first();
            abort_unless($tour && empty($tour->privateRequestId), 422);
            if ((int) $tour->availability === 1 && $knownCreation) return;
            abort_unless((int) $tour->availability === 0 && $tourId === (int) session('pending_tour_id'), 422);
            if (\Illuminate\Support\Facades\DB::table('tbl_images')->where('tourId', $tourId)->count() !== 5) {
                throw \Illuminate\Validation\ValidationException::withMessages(['images' => 'Cần tải thành công đủ 5 ảnh trước khi hoàn tất tour.']);
            }
            $start = Carbon::parse($tour->startDate)->startOfDay();
            $end = Carbon::parse($tour->endDate)->startOfDay();
            abort_if($end->lt($start), 422, 'Khoảng ngày của tour không hợp lệ.');
            $days = (int) $start->diffInDays($end) + 1;
            $rules = [];
            for ($day = 1; $day <= $days; $day++) {
                $rules['day-' . $day] = 'required|string|max:255';
                $rules['itinerary-' . $day] = 'required|string';
            }
            $validated = $request->validate($rules, [
                'required' => 'Vui lòng nhập đầy đủ tiêu đề và nội dung cho từng ngày.',
                'max' => 'Tiêu đề mỗi ngày không được vượt quá 255 ký tự.',
            ]);
            foreach ($request->keys() as $field) {
                if (preg_match('/^(day|itinerary)-/', $field) && !array_key_exists($field, $rules)) {
                    throw \Illuminate\Validation\ValidationException::withMessages(['timeline' => 'Số ngày lịch trình phải khớp với khoảng thời gian của tour.']);
                }
            }
            $timelines = [];
            for ($day = 1; $day <= $days; $day++) {
                $title = trim($validated['day-' . $day]);
                $description = $validated['itinerary-' . $day];
                $text = trim(html_entity_decode(strip_tags($description), ENT_QUOTES, 'UTF-8'), " \t\n\r\0\x0B\xc2\xa0");
                if ($title === '' || $text === '') {
                    throw \Illuminate\Validation\ValidationException::withMessages(['itinerary-' . $day => 'Ngày ' . $day . ' cần có tiêu đề và nội dung thực tế.']);
                }
                $timelines[] = ['tourId' => $tourId, 'title' => $title, 'description' => $description];
            }
            \Illuminate\Support\Facades\DB::table('tbl_timeline')->where('tourId', $tourId)->delete();
            \Illuminate\Support\Facades\DB::table('tbl_timeline')->insert($timelines);
            \Illuminate\Support\Facades\DB::table('tbl_tours')->where('tourId', $tourId)->update(['availability' => 1, 'coverImage' => $this->validatedCover($request, DB::table('tbl_images')->where('tourId', $tourId)->pluck('imageURL')->all())]);
        });
        if ((int) session('pending_tour_id') === $tourId) session()->forget('pending_tour_id');
        if ($request->expectsJson()) {
            return response()->json(['success' => true, 'redirect' => route('admin.tours')]);
        }
        toastr()->success('Thêm tour thành công!');
        return redirect()->route('admin.tours');
    }

    public function getTourEdit(Request $request)
    {
        $this->rejectPrivateTour((int) $request->tourId);
        $tourId = $request->tourId;

        $getTour = $this->tours->getTour($tourId);
        $getImages = $this->tours->getImages($tourId);
        $getTimeLine = $this->tours->getTimeLine($tourId);
        if ($getTour) {
            return response()->json([
                'success' => true,
                'tour' => $getTour,
                'canChangeDates' => !\Illuminate\Support\Facades\Schema::hasTable('tbl_guide_assignments') || !\Illuminate\Support\Facades\DB::table('tbl_guide_assignments')->where('tour_id',$tourId)->exists(),
                'images' => $getImages,
                'timeline' => $getTimeLine
            ]);
        } else {
            return response()->json([
                'success' => false,
            ]);
        }
    }

    public function uploadTempImagesTours(Request $request)
    {
        $request->validate([
            'tourId' => 'required|integer|exists:tbl_tours,tourId',
            'image' => 'required|image|mimes:jpg,jpeg,png,webp|dimensions:min_width=1,min_height=1|max:10240',
        ], ['image.max' => 'Ảnh không được vượt quá 10 MB.', 'image.image' => 'Tệp tải lên phải là ảnh hợp lệ.']);
        try {
            $image = $request->file('image');
            $tourId = $request->tourId;

            // Kiểm tra xem file có hợp lệ không
            if (!$image->isValid()) {
                return response()->json(['success' => false, 'message' => 'Invalid file upload'], 400);
            }

            // Lấy tên gốc của file (không bao gồm đường dẫn)
            $originalName = pathinfo($image->getClientOriginalName(), PATHINFO_FILENAME);

            // Lấy phần mở rộng của file
            $extension = $image->getClientOriginalExtension();

            // Tạo tên file mới: [original_name]_[timestamp].[extension]
            $filename = (string) \Illuminate\Support\Str::uuid() . '.' . $image->extension();

            // Resize hình ảnh về kích thước 400x350
            // Store the validated original; uploading must not depend on the GD extension.

            // Di chuyển file vào thư mục đích
            $destinationPath = public_path('admin/assets/images/gallery-tours/');
            $image->move($destinationPath, $filename);

            // Tạo dữ liệu để lưu vào cơ sở dữ liệu
            $dataUpload = [
                'tourId' => $tourId,
                'imageTempURL' => $filename,
            ];

            // Lưu thông tin vào cơ sở dữ liệu
            $uploadImage = $this->tours->uploadTempImages($dataUpload);

            // Kiểm tra kết quả lưu trữ
            if ($uploadImage) {
                return response()->json([
                    'success' => true,
                    'message' => 'Image uploaded successfully',
                    'data' => [
                        'filename' => $filename,
                        'tourId' => $tourId
                    ]
                ], 200);
            }

            return response()->json(['success' => false, 'message' => 'Failed to save image data'], 500);
        } catch (\Exception $e) {
            // Xử lý lỗi bất ngờ
            return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }

    private function validatedCover(Request $request, array $images, ?string $current = null): ?string
    {
        $request->validate(['cover_image' => 'nullable|string|max:255']);
        $cover = $request->input('cover_image');
        if ($cover && !in_array($cover, $images, true)) {
            throw \Illuminate\Validation\ValidationException::withMessages(['cover_image' => 'Ảnh đại diện phải thuộc bộ ảnh đã tải của tour.']);
        }
        return $cover ?: (in_array($current, $images, true) ? $current : ($images[0] ?? null));
    }

    public function updateTour(Request $request)
    {
        $this->rejectPrivateTour((int) $request->tourId);
        $this->validatePrices($request);
        $request->validate(['number' => 'required|integer|min:1|max:200', 'minGuests' => 'required|integer|min:1|lte:number']);
        $request->validate([
            'tourId' => 'required|integer|exists:tbl_tours,tourId',
            'images' => 'required|array|size:5',
            'images.*' => 'required|string|distinct|max:255',
        ], ['images.size' => 'Cần đủ 5 ảnh tải thành công trước khi lưu tour.']);
        $dates = $this->tourDates($request);
        return \Illuminate\Support\Facades\DB::transaction(function () use ($request, $dates) {
        $allowedImages = $this->tours->getImages($request->tourId)->pluck('imageURL')
            ->merge(\Illuminate\Support\Facades\DB::table('tbl_temp_images')->where('tourId', $request->tourId)->pluck('imageTempURL'));
        foreach ($request->input('images') as $filename) {
            if (!$allowedImages->contains($filename)) {
                throw \Illuminate\Validation\ValidationException::withMessages(['images' => 'Có ảnh chưa tải thành công hoặc không thuộc tour này. Vui lòng chọn lại ảnh.']);
            }
        }
        $tourId = $request->tourId;
        $currentTour = \Illuminate\Support\Facades\DB::table('tbl_tours')->where('tourId', $tourId)->lockForUpdate()->first();
        if ($currentTour && (substr((string)$currentTour->startDate,0,10) !== $dates['startDate'] || substr((string)$currentTour->endDate,0,10) !== $dates['endDate'])
            && \Illuminate\Support\Facades\Schema::hasTable('tbl_guide_assignments')
            && \Illuminate\Support\Facades\DB::table('tbl_guide_assignments')->where('tour_id',$tourId)->exists()) {
            throw \Illuminate\Validation\ValidationException::withMessages(['start_date'=>'Tour đã phân công HDV nên không thể đổi lịch tại đây.']);
        }
        $largest = \Illuminate\Support\Facades\DB::table('tbl_booking')->where('tourId', $tourId)->where('bookingStatus', '!=', 'c')->selectRaw('SUM(numAdults + numChildren) as guests')->groupBy('groupNumber')->get()->max('guests');
        if ($largest > $request->integer('number')) throw \Illuminate\Validation\ValidationException::withMessages(['number' => 'Max không được nhỏ hơn số khách đã xếp trong một đoàn.']);
        $name = $request->input('name');
        $destination = $request->input('destination');
        $domain = $request->input('domain');
        $quantity = $request->input('number');
        $price_adult = $request->input('price_adult');
        $price_child = $request->input('price_child');
        $description = $request->input('description');

        $dataTours = [
            'title'       => $name,
            'description' => $description,
            'quantity' => $quantity, 'maxGuests' => $quantity, 'minGuests' => $request->integer('minGuests'),
            'priceAdult'  => $price_adult,
            'priceChild'  => $price_child,
            'pickupPoint' => $request->input('pickup_point'),
            'destination' => $destination,
            'domain'      => $domain,
        ];

        $dataTours['coverImage'] = $this->validatedCover($request, $request->input('images'), $currentTour->coverImage ?? null);
        $delete_timeline = $this->tours->deleteData($tourId, 'tbl_timeline');
        $delete_images = $this->tours->deleteData($tourId, 'tbl_images');

        $updateTour = $this->tours->updateTour($tourId, array_merge($dataTours, $dates));

        // Tạo mảng tạm để lưu tên ảnh
        $images = $request->input('images');  // Mảng các tên ảnh gửi lên từ request

        if ($images && is_array($images)) {
            foreach ($images as $image) {
                $dataUpload = [
                    'tourId' => $tourId,
                    'imageURL' => $image, 
                    'description' => $name  
                ];
                $this->tours->uploadImages($dataUpload);
            }
        }

        $timelines = $request->input('timeline');

        if ($timelines && is_array($timelines)) {
            foreach ($timelines as $timeline) {
                $data = [
                    'tourId' => $tourId,
                    'title' => $timeline['title'],
                    'description' => $timeline['itinerary']
                ];

                $this->tours->addTimeLine($data);  // Gọi phương thức addTimeLine()
            }
        }

        return response()->json([
            'success' => true,
            'message' => 'Sửa thành công!',
        ]);
        });

    }

    public function deleteTour(Request $request)
    {
        $this->rejectPrivateTour((int) $request->tourId);
        $request->validate(['tourId' => 'required|integer|min:1']);
        $tourId = $request->tourId;

        $result = $this->tours->deleteTour($tourId);
        // Kiểm tra kết quả trả về từ Model
        if ($result['success']) {
            return response()->json([
                'success' => true,
                'message' => $result['message'],
                  'tourId' => (int) $tourId
            ]);
        } else {
            return response()->json([
                'success' => false,
                'message' => $result['message']
            ]);
        }
    }

    private function validatePrices(Request $request): void
    {
        $request->validate([
            'price_adult' => 'required|integer|min:1',
            'price_child' => 'required|integer|min:0',
            'pickup_point' => 'required|string|max:255',
        ], [
            'pickup_point.required' => 'Vui lòng nhập điểm đón của tour.',
            'price_adult.integer' => 'Giá người lớn phải là số đồng nguyên, không nhập dấu chấm/phẩy. Ví dụ: 3590000 là 3.590.000 đồng.',
            'price_child.integer' => 'Giá trẻ em phải là số đồng nguyên, không nhập dấu chấm/phẩy. Ví dụ: 2490000 là 2.490.000 đồng.',
            'price_adult.min' => 'Giá người lớn phải lớn hơn 0 đồng.',
            'price_child.min' => 'Giá trẻ em không được âm.',
        ]);
    }

    private function tourDates(Request $request): array
    {
        $data = $request->validate([
            'start_date' => 'required|date_format:d/m/Y',
            'end_date' => 'required|date_format:d/m/Y|after_or_equal:start_date',
        ]);
        $start = Carbon::createFromFormat('!d/m/Y', $data['start_date']);
        $end = Carbon::createFromFormat('!d/m/Y', $data['end_date']);
        $nights = (int) $start->diffInDays($end);
        $duration = ($nights + 1) . ' ngày ' . $nights . ' đêm';
        return ['startDate' => $start->format('Y-m-d'), 'endDate' => $end->format('Y-m-d'), 'time' => $duration, 'duration' => $duration];
    }

}
