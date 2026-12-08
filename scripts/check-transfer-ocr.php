<?php
// Checks the synthetic, clearly labelled demo fixture without writing any payment.
require __DIR__.'/../vendor/autoload.php';
$app = require __DIR__.'/../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
$reader = $app->make(App\Services\DocAnhChuyenKhoan::class);
$text = $reader->read($argv[1] ?? storage_path('app/ocr-demo-test.png'));
$result = $reader->inspect($text, (int) ($argv[2] ?? 58), (int) ($argv[3] ?? 338000));
echo $result['matched'] ? "PASS: Windows OCR image matches the supplied order and amount\n" : "NOT MATCHED: ".$result['reason']."\n";
exit($result['matched'] ? 0 : 1);
