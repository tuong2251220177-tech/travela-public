<?php

namespace App\Services;

use Illuminate\Support\Str;
use Symfony\Component\Process\Process;

class DocAnhChuyenKhoan
{
    public function enabled(): bool
    {
        return !config('sepay.enabled') && app()->environment(['local', 'testing']) && (bool) config('transfer_ocr.enabled');
    }

    public function read(string $path): string
    {
        // PHP owns the upload handle; WinRT must read a separate, closed file.
        $snapshot = tempnam(storage_path('app'), 'ocr-');
        if ($snapshot === false) throw new \RuntimeException('Cannot create OCR snapshot');
        try {
            if (!copy($path, $snapshot)) throw new \RuntimeException('Cannot copy OCR image');
            // Apache/PHP may have a different PATH from the terminal.
            $windows = getenv('SystemRoot') ?: getenv('WINDIR') ?: 'C:\\Windows';
            $powershell = rtrim($windows, '\\/').'\\System32\\WindowsPowerShell\\v1.0\\powershell.exe';
            if (!is_file($powershell)) throw new \RuntimeException('Windows PowerShell executable not found');
            $process = new Process([$powershell, '-NoProfile', '-NonInteractive', '-ExecutionPolicy', 'Bypass', '-File', base_path('scripts/read-transfer-image.ps1'), '-ImagePath', $snapshot]);
            // Laravel's web server may filter inherited environment variables.
            // PowerShell/.NET needs these even when its executable is absolute.
            $process->setEnv(['SystemRoot' => $windows, 'WINDIR' => $windows,
                'PATH' => $windows.'\\System32;'.$windows.';'.dirname($powershell)]);
            $process->setTimeout(25);
            $process->mustRun();
            return (string) (json_decode(trim($process->getOutput()), true, 512, JSON_THROW_ON_ERROR)['text'] ?? '');
        } finally {
            if (is_file($snapshot)) unlink($snapshot);
        }
    }

    public function inspect(string $text, int $bookingId, int $expected): array
    {
        $text = str_replace(['₫', 'đ', 'Đ'], [' VND ', 'd', 'D'], $text);
        $text = implode("\n", array_map(fn ($line) => trim(preg_replace('/\h+/u', ' ', strtoupper(Str::ascii($line)))), preg_split('/\R/u', $text)));
        $account = (string) config('bank_transfer.account_number');
        $errors = [];
        // English Windows OCR consistently reads Vietnamese "thành" as "thdnh".
        // Limit this tolerance to the status phrase; never alter account/amount/order digits.
        $success = preg_match('/\b(?:(?:CHUYEN TIEN|GIAO DICH) TH(?:A|D)NH CONG|TRANSFER SUCCESSFUL|SUCCESSFUL TRANSFER)\b/', $text);
        $failure = preg_match('/\b(?:THAT BAI|KHONG THANH CONG|DANG XU LY|PENDING|FAILED|UNSUCCESSFUL)\b/', $text);
        if (!$success || $failure) $errors[] = 'Chưa đọc được trạng thái chuyển khoản thành công.';
        preg_match_all('/\bTRAVELA\s*B\s*([0-9]+)\b/', $text, $orders);
        $orderIds = array_values(array_unique($orders[1]));
        if ($orderIds !== [(string) $bookingId]) $errors[] = 'Nội dung chuyển khoản thiếu, không khớp hoặc có nhiều mã đơn.';
        // MB success screens may show the recipient account on its own line.
        $accountPattern = preg_quote($account, '/');
        $labelledAccount = preg_match('/(?:TAI KHOAN (?:THU HUONG|NHAN)|SO TAI KHOAN (?:THU HUONG|NHAN)|BEN NHAN|NGUOI NHAN)[\s:]+'.$accountPattern.'\b/', $text);
        $standaloneAccount = preg_match('/^\h*'.$accountPattern.'\h*$/m', $text);
        $senderAccount = preg_match('/(?:TAI KHOAN GUI|TAI KHOAN NGUON|NGUOI GUI)[\s:]+'.$accountPattern.'\b/', $text);
        if (!$account || $senderAccount || (!$labelledAccount && !$standaloneAccount)) $errors[] = 'Chưa đọc được đúng tài khoản nhận tiền.';
        preg_match_all('/(?<![A-Z0-9.,+\-])([0-9][0-9., ]*)\s*(?:VND|DONG|D)(?![A-Z0-9])/u', $text, $amounts);
        $values = [];
        $invalidAmount = false;
        foreach ($amounts[1] as $raw) {
            $raw = trim($raw);
            // Accept plain integers or consistent thousands separators, never round fractions.
            if (!preg_match('/^(?:[0-9]+|[0-9]{1,3}([., ])[0-9]{3}(?:\1[0-9]{3})*)$/', $raw)) {
                $invalidAmount = true;
                continue;
            }
            $values[] = (int) str_replace([',', '.', ' '], '', $raw);
        }
        $values = array_values(array_unique($values));
        if ($invalidAmount || count($values) !== 1 || $expected <= 0) {
            $errors[] = 'Chưa đọc được một số tiền rõ ràng trên ảnh. Đơn yêu cầu '.number_format($expected, 0, ',', '.').'đ.';
        } elseif ($values[0] !== $expected) {
            $errors[] = 'Ảnh ghi '.number_format($values[0], 0, ',', '.').'đ, nhưng đơn yêu cầu '.number_format($expected, 0, ',', '.').'đ.';
        }
        preg_match_all('/(?:MA GIAO DICH|TRANSACTION ID|SO THAM CHIEU)\s*[:#]?\s*([A-Z0-9-]{6,50})\b/', $text, $references);
        $references = array_values(array_unique($references[1]));
        preg_match_all('/(?:^|:\s*)([0-9]{6,20})\h*$/m', $text, $accountCandidates);
        $accountMatch = $account && !$senderAccount && ($labelledAccount || $standaloneAccount);
        $details = [
            'status' => ['label' => 'Trạng thái', 'read' => $failure ? 'Có thông tin thất bại / đang xử lý' : ($success ? 'Chuyển tiền thành công' : 'Chưa đọc rõ'), 'expected' => 'Chuyển tiền thành công', 'matched' => (bool) ($success && !$failure)],
            'amount' => ['label' => 'Số tiền', 'read' => implode(' / ', array_map(fn ($v) => number_format($v, 0, ',', '.').'đ', $values)) ?: 'Chưa đọc rõ', 'expected' => number_format($expected, 0, ',', '.').'đ', 'matched' => !$invalidAmount && count($values) === 1 && $values[0] === $expected && $expected > 0, 'expectedValue' => $expected],
            'account' => ['label' => 'Tài khoản nhận', 'read' => $accountMatch ? $account : (implode(' / ', array_unique($accountCandidates[1])) ?: 'Chưa xác định được người nhận'), 'expected' => $account, 'matched' => (bool) $accountMatch],
            'order' => ['label' => 'Nội dung', 'read' => implode(' / ', array_map(fn ($id) => 'TRAVELA B'.$id, $orderIds)) ?: 'Chưa đọc rõ', 'expected' => 'TRAVELA B'.$bookingId, 'matched' => $orderIds === [(string) $bookingId]],
        ];
        return ['matched' => !$errors, 'reason' => implode(' ', $errors), 'reference' => count($references) === 1 ? $references[0] : null, 'details' => $details];
    }
}
