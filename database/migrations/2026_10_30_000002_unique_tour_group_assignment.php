<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;
return new class extends Migration {
    public function up(): void {
        if (DB::table('tbl_guide_assignments')->select('tour_id','groupNumber')->groupBy('tour_id','groupNumber')->havingRaw('COUNT(*) > 1')->exists()) {
            throw new RuntimeException('Resolve duplicate assignments in /admin/trip-resolution before running this migration. No records were deleted.');
        }
        Schema::table('tbl_guide_assignments',fn(Blueprint $t)=>$t->unique(['tour_id','groupNumber'],'one_assignment_per_tour_group'));
    }
    public function down(): void { Schema::table('tbl_guide_assignments',fn(Blueprint $t)=>$t->dropUnique('one_assignment_per_tour_group')); }
};
