<?php
require __DIR__.'/../vendor/autoload.php';
$app=require __DIR__.'/../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
config(['mail.default'=>'array']); // Never send email during this check.
Illuminate\Support\Facades\DB::beginTransaction();
try {
    $email='schema-check-'.Illuminate\Support\Str::uuid().'@example.com';
    app(App\Services\DangKyTaiKhoan::class)->create(['fullName'=>'Registration check','email_register'=>$email,'password_register'=>'Test-only-secret123','re_pass'=>'Test-only-secret123']);
    $user=Illuminate\Support\Facades\DB::table('tbl_users')->where('email',$email)->first();
    if (!$user || !$user->requiresEmailVerification) throw new RuntimeException('Registration verification state missing');
    echo 'Registration succeeds on current database schema. No email sent; test data rolled back.'.PHP_EOL;
} finally {
    Illuminate\Support\Facades\DB::rollBack();
}
