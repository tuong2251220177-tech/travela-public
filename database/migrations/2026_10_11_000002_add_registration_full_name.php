<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
    public function up(): void
    {
        if (!Schema::hasColumn('tbl_users', 'fullName')) {
            Schema::table('tbl_users', function (Blueprint $table) {
                $table->string('fullName', 100)->nullable();
            });
        }
    }
    public function down(): void
    {
        // Keep user names: this column may have existed before the migration.
    }
};
