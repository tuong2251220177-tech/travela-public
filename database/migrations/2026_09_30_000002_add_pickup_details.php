<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
    public function up(): void {
        Schema::table('tbl_guide_assignments', function (Blueprint $t) {
            $t->time('meeting_time')->nullable();
            $t->string('contact_phone', 30)->nullable();
        });
    }
    public function down(): void {
        Schema::table('tbl_guide_assignments', fn (Blueprint $t) => $t->dropColumn(['meeting_time', 'contact_phone']));
    }
};
