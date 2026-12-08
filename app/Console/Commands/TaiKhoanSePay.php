<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;

class TaiKhoanSePay extends Command
{
    protected $signature = 'sepay:accounts';
    protected $description = 'Chỉ đọc danh sách tài khoản SePay để lấy UUID cấu hình, không ghi nhận tiền';

    public function handle(): int
    {
        if (!trim((string) config('sepay.token'))) {
            $this->error('Chưa cấu hình SEPAY_API_TOKEN trong .env.');
            return self::FAILURE;
        }
        try {
            for ($page = 1; $page <= 100; $page++) {
                if ($page > 1) usleep(500000);
                $response = Http::withToken((string) config('sepay.token'))->acceptJson()
                    ->connectTimeout(5)->timeout(20)->withoutRedirecting()
                    ->get('https://userapi.sepay.vn/v2/bank-accounts', ['page' => $page, 'per_page' => 100]);
                if (!$response->successful() || $response->json('status') !== 'success'
                    || !is_array($response->json('data')) || !is_bool($response->json('meta.pagination.has_more'))) {
                    $this->error('Không đọc được danh sách tài khoản SePay. HTTP '.$response->status().'.');
                    return self::FAILURE;
                }
                $rows = [];
                foreach ($response->json('data') as $account) {
                    $rows[] = [$account['id'] ?? '', $account['bank_code'] ?? $account['bank_short_name'] ?? '',
                        $account['account_number'] ?? '', $account['active'] ?? ''];
                }
                $this->table(['UUID (SEPAY_BANK_ACCOUNT_ID)', 'Ngân hàng', 'Số tài khoản', 'Hoạt động'], $rows);
                if (!$response->json('meta.pagination.has_more')) return self::SUCCESS;
            }
            $this->error('Danh sách vượt 100 trang. Liên hệ hỗ trợ để kiểm tra.');
        } catch (\Throwable $e) {
            $this->error('Không kết nối được SePay. Kiểm tra Internet và cấu hình token.');
        }
        return self::FAILURE;
    }
}
