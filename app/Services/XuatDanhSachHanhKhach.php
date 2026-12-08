<?php

namespace App\Services;

use Shuchkin\SimpleXLSXGen;

class XuatDanhSachHanhKhach
{
    public function excel(object $tour, iterable $passengers): string
    {
        $rows = [
            ['Danh sách hành khách', $tour->title],
            ['Điểm đến', $tour->destination],
            ['Ngày khởi hành', $tour->departure_date ?? $tour->startDate ?? ''],
            ['Đoàn', $tour->groupNumber ?? 'Chưa cập nhật'],
            ['Điểm tập trung', ($tour->meeting_point ?? $tour->pickupPoint ?? '') ?: 'Chờ admin bổ sung'],
            ['Giờ tập trung', !empty($tour->meeting_time) ? substr($tour->meeting_time, 0, 5) : 'Chờ admin bổ sung'],
            [],
            ['Mã booking', 'STT', 'Loại khách', 'Họ và tên', 'Email', 'Số điện thoại', 'Địa chỉ', 'Quốc tịch'],
        ];
        foreach ($passengers as $passenger) {
            $rows[] = [
                $passenger->bookingId, $passenger->passengerNumber,
                $passenger->passengerType === 'child' ? 'Trẻ em' : 'Người lớn',
                $passenger->fullName, $passenger->email, $passenger->phoneNumber,
                $passenger->address, $passenger->nationality ?? 'Chưa khai báo',
            ];
        }
        foreach ($rows as &$row) {
            foreach ($row as &$value) {
                $value = SimpleXLSXGen::raw((string) $value);
            }
            unset($value);
        }
        unset($row);

        return (string) SimpleXLSXGen::fromArray($rows)
            ->setColWidth(1, 22)->setColWidth(2, 24)->setColWidth(3, 16)
            ->setColWidth(4, 30)->setColWidth(5, 32)->setColWidth(6, 20)
            ->setColWidth(7, 40)->setColWidth(8, 20);
    }
}
