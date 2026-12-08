<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    public function up(): void
    {
        if (DB::getDriverName() === 'mysql') {
            DB::statement('ALTER TABLE tbl_users MODIFY passWord VARCHAR(255) NOT NULL');
            DB::statement('ALTER TABLE tbl_admin MODIFY password VARCHAR(255) NOT NULL');
        }
    }
    public function down(): void
    {
        // Retain length to avoid truncating upgraded password hashes.
    }
};
