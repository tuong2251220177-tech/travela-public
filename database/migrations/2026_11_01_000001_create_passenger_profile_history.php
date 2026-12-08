<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
    public function up(): void {
        Schema::create('tbl_passenger_profile_history',function(Blueprint $t){
            $t->id(); $t->unsignedBigInteger('bookingId'); $t->unsignedInteger('passengerNumber');
            $t->unsignedBigInteger('userId'); $t->text('before_data'); $t->text('after_data'); $t->timestamp('created_at');
            $t->index(['bookingId','passengerNumber'],'passenger_profile_history_lookup');
        });
    }
    public function down(): void { throw new RuntimeException('Passenger profile history must be preserved.'); }
};
