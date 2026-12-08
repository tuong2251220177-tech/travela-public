<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('tbl_users', 'google_id')) {
            Schema::table('tbl_users', function (Blueprint $table) {
                $table->string('google_id')->nullable()->unique();
            });
        }
    }

    public function down(): void
    {
        throw new \RuntimeException('Preserve Google account identities; do not drop this column automatically.');
    }
};
