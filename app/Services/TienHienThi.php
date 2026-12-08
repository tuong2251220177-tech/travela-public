<?php
namespace App\Services;

class TienHienThi
{
    public static function nghin($amount): string
    {
        return number_format((float) $amount, 0, ',', '.') . ' ₫';
    }
}
