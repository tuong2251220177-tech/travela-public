<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;
return new class extends Migration {
    public function up(): void {
        if (Schema::hasColumn('tbl_admin','role')) return;
        // Existing application identifies the legacy administrator by this username.
        // All other accounts were listed as guides; never grant them admin by default.
        Schema::table('tbl_admin',fn(Blueprint $t)=>$t->string('role',20)->default('guide')->index());
        DB::table('tbl_admin')->where('username','admin')->update(['role'=>'admin']);
    }
    public function down(): void { throw new RuntimeException('Removing account roles would invalidate access control.'); }
};
