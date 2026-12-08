<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\{DB, Schema};
return new class extends Migration {
    public function up(): void {
        Schema::table('tbl_private_pickups', function (Blueprint $t) {
            $t->boolean('freeLocal')->default(false);
            $t->decimal('distanceKm', 6, 2)->nullable();
            $t->decimal('radiusKm', 6, 2)->default(5);
            $t->string('originPoint', 500)->nullable();
        });
        // Existing accepted paid services keep their original financial agreement.
        DB::table('tbl_private_pickups')->where('status', '!=', 'accepted')->update(['freeLocal'=>true, 'fee'=>null]);
        DB::table('tbl_private_pickups')->where('status', 'quoted')->update(['status'=>'pending','pickupAt'=>null,'version'=>DB::raw('version + 1')]);
    }
    public function down(): void {
        // Policy conversion cannot safely be reversed by restoring stale quotes.
    }
};
