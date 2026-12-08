<?php
namespace App\Services;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;

class HoSoHuongDanVien
{
    public static function validated(Request $request): array
    {
        if ($request->has('language_selection')) {
            $v=$request->validate(['language_selection'=>'required|in:1','language_choices'=>'nullable|array|max:30','language_choices.*'=>'required|string|max:1000']);
            $request->merge(['languages'=>implode('; ', array_unique(array_map(fn($value)=>DanhMucNgonNgu::language($value),$v['language_choices'] ?? [])))]);
        }
        $data = $request->validate([
            'phone'=>['nullable','string','max:20','regex:/^\+?[0-9 ()-]{9,20}$/'],
            'address'=>'nullable|string|max:255',
            'birthDate'=>'nullable|date_format:Y-m-d|before:today',
            'specialties'=>'nullable|string|max:1000',
            'languages'=>'nullable|string|max:1000',
            'qualifications'=>'nullable|string|max:1000',
        ], [], ['birthDate'=>'Ngày sinh','specialties'=>'Sở trường, chuyên môn','languages'=>'Ngoại ngữ','qualifications'=>'Bằng cấp, chứng chỉ']);
        foreach ($data as $field=>$value) {
            if (!Schema::hasColumn('tbl_admin', $field)) {
                if ($value !== null && $value !== '') throw ValidationException::withMessages([$field=>'Cần cập nhật database hồ sơ hướng dẫn viên trước khi lưu.']);
                unset($data[$field]);
            }
        }
        return $data;
    }
}
