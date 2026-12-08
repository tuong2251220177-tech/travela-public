<?php

namespace App\Console\Commands;

use App\Services\DongBoSePay;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;

class DongBoThanhToanSePay extends Command
{
    protected $signature = 'sepay:sync {--rescan : Đọc lại từ SEPAY_START_AT, vẫn bỏ qua giao dịch đã nhập}';
    protected $description = 'Lấy giao dịch MB qua SePay API và đối soát đơn đặt tour';

    public function handle(DongBoSePay $sync): int
    {
        $lock = Cache::lock('travela-sepay-sync', 3600);
        if (!$lock->get()) {
            $this->warn('Một tiến trình đồng bộ SePay khác đang chạy.');
            return self::SUCCESS;
        }
        try {
            $counts = $sync->sync((bool) $this->option('rescan'));
            $this->info('SePay: đã ghi nhận '.$counts['approved'].', có tiền dư '.$counts['excess'].', cần đối soát '.$counts['review'].', đã nhập '.$counts['duplicate'].', bỏ qua '.$counts['ignored'].'.');
            return self::SUCCESS;
        } catch (\Throwable $e) {
            // Do not log exception request context: it may contain bank data or credentials.
            $this->error($e instanceof \RuntimeException && !($e instanceof \Illuminate\Http\Client\ConnectionException)
                && !($e instanceof \Illuminate\Database\QueryException) ? $e->getMessage()
                : 'Đồng bộ chưa hoàn tất. Kiểm tra kết nối, cấu trúc dữ liệu và migration; lần sau sẽ đọc lại, không ghi nhận trùng.');
            return self::FAILURE;
        } finally {
            $lock->release();
        }
    }
}
