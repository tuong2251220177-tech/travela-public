<?php
// Run locally after entering SMTP credentials in .env. Never prints credentials.
require __DIR__.'/../vendor/autoload.php';
$root=dirname(__DIR__);
$values=Dotenv\Dotenv::parse(file_get_contents($root.'/.env'));
foreach (['MAIL_USERNAME','MAIL_PASSWORD'] as $key) {
    if (empty($values[$key]) || $values[$key]==='null') {
        fwrite(STDERR, "Missing $key. Enter it directly in .env, then rerun this script.\n"); exit(1);
    }
}
if (!filter_var($values['MAIL_USERNAME'], FILTER_VALIDATE_EMAIL)) { fwrite(STDERR,"MAIL_USERNAME must be an email address.\n"); exit(1); }
$content=file_get_contents($root.'/.env');
$settings=['MAIL_MAILER'=>'smtp','MAIL_HOST'=>'smtp.gmail.com','MAIL_PORT'=>'587','MAIL_ENCRYPTION'=>'tls','MAIL_FROM_ADDRESS'=>$values['MAIL_USERNAME'],'MAIL_FROM_NAME'=>'"Travela"'];
foreach ($settings as $key=>$value) {
    $line=$key.'='.$value;
    $pattern='/^'.preg_quote($key,'/').'=.*$/m';
    $content=preg_match($pattern,$content) ? preg_replace_callback($pattern,fn()=>$line,$content) : $content.PHP_EOL.$line;
}
if (file_put_contents($root.'/.env',$content)===false) { fwrite(STDERR,"Could not update .env\n"); exit(1); }
$app=require $root.'/bootstrap/app.php';
$kernel=$app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->call('config:clear');
echo "Gmail SMTP enabled. No email has been sent. Use /account-help to resend verification.\n";
