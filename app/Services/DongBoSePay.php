<?php

namespace App\Services;

use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use RuntimeException;

class DongBoSePay
{
    private const ENDPOINT = 'https://userapi.sepay.vn/v2/transactions';
    private const TIMEZONE = 'Asia/Ho_Chi_Minh';

    public function sync(bool $rescan = false): array
    {
        $start = $this->validateConfiguration();
        $account = (string) config('sepay.bank_account_id');
        $checkpoint = DB::table('tbl_sepay_sync')->where('bankAccountId', $account)->value('syncedThrough');
        // Re-read a window for delayed bank records; the database deduplicates payments.
        $from = $checkpoint && !$rescan ? Carbon::parse($checkpoint, self::TIMEZONE)->subDays(2)->max($start) : $start;
        $until = now(self::TIMEZONE);
        $counts = ['approved' => 0, 'excess' => 0, 'review' => 0, 'ignored' => 0, 'duplicate' => 0];

        for ($page = 1; $page <= 100; $page++) {
            if ($page > 1) usleep(500000);
            $response = Http::withToken((string) config('sepay.token'))->acceptJson()
                ->connectTimeout(5)->timeout(20)->withoutRedirecting()->get(self::ENDPOINT, [
                    'bank_account_id' => $account,
                    'transaction_date_from' => $from->format('Y-m-d H:i:s'),
                    'transaction_date_to' => $until->format('Y-m-d H:i:s'),
                    'transfer_type' => 'in', 'transaction_date_sort' => 'asc',
                    'timestamp_format' => 'iso8601', 'per_page' => 100, 'page' => $page,
                ]);
            // Never print response bodies or request headers (bank data / token).
            if (!$response->successful()) throw new RuntimeException('SePay trả HTTP '.$response->status().'. Chưa hoàn tất đồng bộ; kiểm tra token, quyền API hoặc giới hạn gọi.');
            $body = $response->json();
            $pagination = $body['meta']['pagination'] ?? [];
            if (($body['status'] ?? null) !== 'success' || !is_array($body['data'] ?? null)
                || !is_bool($pagination['has_more'] ?? null) || (int) ($pagination['current_page'] ?? 0) !== $page) {
                throw new RuntimeException('Phản hồi SePay không đúng cấu trúc API v2. Chưa cập nhật mốc đồng bộ.');
            }
            foreach ($body['data'] as $item) {
                if (!is_array($item)) throw new RuntimeException('Giao dịch SePay không hợp lệ.');
                $counts[$this->reconcile($item, $start, $until)]++;
            }
            if (!$pagination['has_more']) {
                DB::table('tbl_sepay_sync')->updateOrInsert(['bankAccountId' => $account], [
                    'syncedThrough' => $until->format('Y-m-d H:i:s'), 'updated_at' => now(),
                ]);
                return $counts;
            }
        }
        throw new RuntimeException('Đã đạt giới hạn 100 trang; chưa cập nhật mốc đồng bộ. Cần kiểm tra khoảng thời gian nhập giao dịch.');
    }

    private function validateConfiguration(): Carbon
    {
        if (!config('sepay.enabled')) throw new RuntimeException('SePay chưa bật (SEPAY_ENABLED=false).');
        if (!trim((string) config('sepay.token')) || !Str::isUuid((string) config('sepay.bank_account_id')))
            throw new RuntimeException('Cần SEPAY_API_TOKEN và SEPAY_BANK_ACCOUNT_ID (UUID của tài khoản trên SePay).');
        if (config('bank_transfer.bank') !== 'MB' || !preg_match('/^\d+$/D', (string) config('bank_transfer.account_number')))
            throw new RuntimeException('Kiểm tra tài khoản MB nhận tiền trong config/bank_transfer.php.');
        $value = (string) config('sepay.start_at');
        if (!Carbon::hasFormat($value, 'Y-m-d H:i:s')) throw new RuntimeException('SEPAY_START_AT phải có dạng YYYY-MM-DD HH:MM:SS (giờ Việt Nam).');
        $start = Carbon::createFromFormat('Y-m-d H:i:s', $value, self::TIMEZONE);
        if ($start->format('Y-m-d H:i:s') !== $value || $start->isFuture()) throw new RuntimeException('SEPAY_START_AT không hợp lệ hoặc nằm trong tương lai.');
        foreach (['tbl_sepay_transactions', 'tbl_sepay_sync', 'tbl_payment_receipts', 'tbl_sepay_allocations'] as $table) {
            if (!Schema::hasTable($table)) throw new RuntimeException('Thiếu bảng '.$table.'. Cần chuẩn bị migration trước khi đồng bộ.');
        }
        return $start;
    }

    private function reconcile(array $item, Carbon $start, Carbon $until): string
    {
        $data = validator($item, [
            'id' => 'required|uuid', 'bank_account_id' => 'required|uuid',
            'account_number' => 'required|string|max:50', 'bank_brand_name' => 'required|string',
            'transfer_type' => 'required|in:in,out', 'amount_in' => 'required|integer|min:0|max:999999999999999',
            'amount_out' => 'required|integer|min:0', 'transaction_content' => 'present|nullable|string|max:10000',
            'reference_number' => 'nullable|string|max:255', 'transaction_date' => 'required|date',
        ])->validate();
        if ($data['bank_account_id'] !== config('sepay.bank_account_id')
            || $data['account_number'] !== (string) config('bank_transfer.account_number')
            || !in_array(strtoupper($data['bank_brand_name']), ['MB', 'MBBANK'], true)
            || $data['transfer_type'] !== 'in' || (int) $data['amount_out'] !== 0 || (int) $data['amount_in'] <= 0) return 'ignored';
        $date = Carbon::parse($data['transaction_date'], self::TIMEZONE)->setTimezone(self::TIMEZONE);
        if ($date->lt($start) || $date->gt($until)) return 'ignored';

        return DB::transaction(function () use ($data, $date) {
            $reference = trim($data['reference_number'] ?? '');
            $row = [
                'transactionId' => $data['id'], 'bankAccountId' => $data['bank_account_id'],
                'reference' => $reference ?: null,
                'referenceKey' => $reference !== '' ? hash('sha256', $data['bank_account_id'].':'.strtoupper($reference)) : null,
                'accountNumber' => $data['account_number'], 'amount' => (int) $data['amount_in'],
                'content' => $data['transaction_content'] ?? '', 'transactionAt' => $date->format('Y-m-d H:i:s'),
                'status' => 'review', 'reason' => 'Chờ đối soát.', 'created_at' => now(), 'updated_at' => now(),
            ];
            // Unique transaction and bank reference constraints serialize concurrent imports.
            if (!DB::table('tbl_sepay_transactions')->insertOrIgnore($row)) return 'duplicate';
            $bookingId = null;
            $reason = 'Không tìm thấy duy nhất một mã đơn TRAVELA B<mã đơn> trong nội dung.';
            preg_match_all('/(?<![A-Z0-9])TRAVELA\s*B([1-9][0-9]{0,9})(?![A-Z0-9])/i', $row['content'], $matches);
            if (count($matches[1]) === 1) {
                $candidate = (int) $matches[1][0];
                $booking = DB::table('tbl_booking')->where('bookingId', $candidate)->lockForUpdate()->first();
                if ($booking) {
                    $bookingId = $candidate;
                    try {
                        $id = DB::table('tbl_sepay_transactions')->where('transactionId', $row['transactionId'])->value('id');
                        return app(GhiNhanGiaoDichSePay::class)->apply((int) $id, $bookingId, 'SEPAY API', 'Tự đối soát giao dịch MB qua SePay.');
                    } catch (ValidationException $e) {
                        $reason = 'Cần đối soát: '.collect($e->errors())->flatten()->implode(' ');
                    }
                } else {
                    $reason = 'Mã đơn không tồn tại.';
                }
            }
            $status = $reason === null ? 'approved' : 'review';
            DB::table('tbl_sepay_transactions')->where('transactionId', $row['transactionId'])->update([
                'bookingId' => $bookingId, 'status' => $status,
                'reason' => $reason ?? 'Đã ghi nhận tiền và xác nhận đơn tự động.', 'updated_at' => now(),
            ]);
            if ($bookingId) ThongBaoQuanTri::send($bookingId,
                $status === 'approved' ? 'Đã tự duyệt thanh toán MB' : 'Giao dịch MB cần đối soát',
                $reason ?? 'Đã ghi nhận '.number_format($row['amount'], 0, ',', '.').'đ qua SePay.');
            return $status;
        }, 3);
    }

}
