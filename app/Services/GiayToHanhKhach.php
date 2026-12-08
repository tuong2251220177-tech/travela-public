<?php
namespace App\Services;
class GiayToHanhKhach
{
    public static function validate(array $passenger): array
    {
        $data = validator($passenger, [
            'documentType'=>'nullable|string|in:cccd,passport|required_with:documentNumber',
            'documentNumber'=>'nullable|string|max:30|required_with:documentType',
        ], [], ['documentType'=>'Loại giấy tờ','documentNumber'=>'Số giấy tờ'])->validate();
        $number = strtoupper(trim($data['documentNumber'] ?? ''));
        if (($data['documentType'] ?? '') === 'cccd' && !preg_match('/^[0-9]{12}$/D',$number)) {
            throw \Illuminate\Validation\ValidationException::withMessages(['documentNumber'=>'CCCD phải gồm đúng 12 chữ số.']);
        }
        if (($data['documentType'] ?? '') === 'passport' && !preg_match('/^[A-Z0-9]{5,30}$/D',$number)) {
            throw \Illuminate\Validation\ValidationException::withMessages(['documentNumber'=>'Số hộ chiếu phải gồm 5–30 chữ cái hoặc chữ số.']);
        }
        $country = DanhMucNgonNgu::country($passenger['nationality'] ?? null);
        if (($data['documentType'] ?? '') === 'cccd' && $country !== '' && $country !== 'Việt Nam') {
            throw \Illuminate\Validation\ValidationException::withMessages(['documentType'=>'Khách khai quốc tịch nước ngoài vui lòng dùng hộ chiếu. Nếu có quốc tịch Việt Nam, hãy khai đúng quốc tịch sử dụng cho giấy tờ.']);
        }
        return ['documentType'=>$data['documentType'] ?? null,'documentNumber'=>$number ?: null];
    }
}
