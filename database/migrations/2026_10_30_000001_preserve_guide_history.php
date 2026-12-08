<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;
return new class extends Migration {
    public function up(): void {
        if (DB::getDriverName() === 'mysql' && Schema::hasColumn('tbl_admin','createData')) {
            // Preserve existing values; remove automatic modification on profile updates.
            DB::statement('ALTER TABLE tbl_admin MODIFY createData TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP');
        }
        Schema::create('tbl_assignment_resolution_log', function(Blueprint $t) {
            $t->id(); $t->unsignedBigInteger('tour_id'); $t->unsignedInteger('groupNumber');
            $t->string('actor'); $t->string('action'); $t->text('reason');
            $t->longText('before_data'); $t->longText('after_data'); $t->timestamp('created_at');
        });
    }
    public function down(): void { throw new RuntimeException('Historical records must be preserved.'); }
};
