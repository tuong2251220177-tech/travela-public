<?php
// Setup helper only. Never runs automatically; refuses databases containing tables.
require __DIR__.'/../vendor/autoload.php';
$app = require __DIR__.'/../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
use Illuminate\Support\Facades\DB;
$expected = $argv[1] ?? '';
if (!$expected || DB::connection()->getDriverName() !== 'mysql' || DB::connection()->getDatabaseName() !== $expected) {
    fwrite(STDERR, "Usage: php scripts/install-public-schema.php EXACT_NEW_DATABASE_NAME\n"); exit(1);
}
if (DB::select('SHOW TABLES')) { fwrite(STDERR, "Refused: database must be empty.\n"); exit(1); }
DB::unprepared(file_get_contents(__DIR__.'/../database/schema/public-schema.sql'));
foreach (json_decode(file_get_contents(__DIR__.'/../database/schema/baseline-migrations.json'), true) as $migration) {
    DB::table('migrations')->insert(['migration'=>$migration, 'batch'=>1]);
}
echo "Installed schema without customer data. Existing migrations recorded as baseline.\n";
