<?php

namespace App\Http\Controllers\admin;

use App\Http\Controllers\Controller;
use App\Models\admin\DuLieuNguoiDung;
use Illuminate\Http\Request;

class DieuKhienQuanLyNguoiDung extends Controller
{

    private $users;

    public function __construct()
    {
        $this->users = new DuLieuNguoiDung();
    }
    public function index(Request $request)
    {
        $title = 'Quản lý người dùng';

        $filters = $request->validate(['q'=>'nullable|string|max:100', 'status'=>'nullable|in:active,blocked,deleted']);
        $query = \Illuminate\Support\Facades\DB::table('tbl_users')->when(!empty($filters['q']), function ($query) use ($filters) {
            $term = '%'.trim($filters['q']).'%';
            $query->where(fn ($search) => $search->where('fullName','like',$term)->orWhere('userName','like',$term)->orWhere('email','like',$term)->orWhere('phoneNumber','like',$term));
        });
        $stateSql = "CASE WHEN status = 'b' THEN 'blocked' WHEN status = 'd' THEN 'deleted' ELSE 'active' END";
        $counts = (clone $query)->selectRaw($stateSql.' AS state, COUNT(*) AS total')->groupBy('state')->pluck('total','state');
        $users = $query->when(!empty($filters['status']), fn ($query) => $query->whereRaw('('.$stateSql.') = ?', [$filters['status']]))->orderByDesc('userId')->paginate(15)->withQueryString();
        return view('admin.nguoi-dung', compact('title', 'users', 'filters', 'counts'));
    }

    public function activeUser(Request $request)
    {
        $request->validate(['userId'=>'required|integer|exists:tbl_users,userId']);
        $userId = $request->userId;

        $updateActive = $this->users->updateActive($userId);

        if ($updateActive) {
            return response()->json([
                'success' => true,
                'message' => 'Người dùng đã được kích hoạt thành công!'
            ]);
        } else {
            return response()->json([
                'success' => false,
                'message' => 'Có lỗi xảy ra khi kích hoạt người dùng!'
            ], 500); // Trả về mã lỗi HTTP 500 nếu có lỗi
        }
    }

    public function changeStatus(Request $request)
    {
        $request->validate(['userId' => 'required|integer|exists:tbl_users,userId', 'status' => 'present|nullable|in:b,d']);
        $userId = $request->userId;
        $status = $request->status ?? '';

        $dataUpdate = [
            'userId' => $userId,
            'status' => $status
        ];

        $changeStatus = $this->users->changeStatus($userId, $dataUpdate);
        $statusText = $this->getStatusText($status);
        if ($changeStatus || \Illuminate\Support\Facades\DB::table('tbl_users')->where('userId',$userId)->where('status',$status)->exists()) {
            return response()->json([
                'success' => true,
                'status' => $statusText,
                'message' => "Trạng thái người dùng đã được cập nhật thành công!"
            ]);
        } else {
            return response()->json([
                'success' => false,
                'message' => "Có lỗi xảy ra khi cập nhật trạng thái người dùng!"
            ], 500); // Trả về mã lỗi HTTP 500 nếu có lỗi
        }
    }

    private function getStatusText($status)
    {
        switch ($status) {
            case 'b':
                return 'Đã chặn';
            case 'd':
                return 'Đã xóa';
            default:
                return 'Đang hoạt động';
        }
    }

}
