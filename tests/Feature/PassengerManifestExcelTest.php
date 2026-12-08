<?php

namespace Tests\Feature;

use App\Services\XuatDanhSachHanhKhach;
use Shuchkin\SimpleXLSX;
use Tests\TestCase;

class PassengerManifestExcelTest extends TestCase
{
    public function test_excel_is_a_real_workbook_and_preserves_passenger_text(): void
    {
        $tour = (object) ['title' => 'Đà Nẵng – Hội An', 'destination' => 'Hội An', 'groupNumber' => 3];
        $passenger = (object) [
            'bookingId' => 125, 'passengerNumber' => 1, 'passengerType' => 'adult',
            'fullName' => '=1+1', 'email' => 'guest@example.test',
            'phoneNumber' => '0123456789', 'address' => '<b>Hội An</b>',
        ];
        $content = app(XuatDanhSachHanhKhach::class)->excel($tour, [$passenger]);
        $this->assertStringStartsWith('PK', $content);
        $workbook = SimpleXLSX::parseData($content);
        $this->assertNotFalse($workbook);
        $rows = $workbook->rows();
        $this->assertSame('Đà Nẵng – Hội An', $rows[0][1]);
        $this->assertSame('=1+1', $rows[8][3]);
        $this->assertSame('0123456789', $rows[8][5]);
        $this->assertSame('<b>Hội An</b>', $rows[8][6]);
        $this->assertSame('Chưa khai báo', $rows[8][7]);
    }
}
