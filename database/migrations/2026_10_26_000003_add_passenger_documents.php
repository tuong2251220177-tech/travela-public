<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
    public function up(): void {
        foreach (['documentType'=>20, 'documentNumber'=>50] as $field=>$length) {
            if (!Schema::hasColumn('tbl_booking_passengers',$field)) Schema::table('tbl_booking_passengers',fn(Blueprint $t)=>$t->string($field,$length)->nullable());
        }
    }
    public function down(): void { Schema::table('tbl_booking_passengers',fn(Blueprint $t)=>$t->dropColumn(['documentType','documentNumber'])); }
};
