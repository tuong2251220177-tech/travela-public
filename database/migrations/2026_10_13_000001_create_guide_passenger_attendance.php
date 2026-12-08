<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('tbl_guide_passenger_attendance', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('guide_id');
            $t->unsignedBigInteger('bookingId');
            $t->unsignedInteger('passengerNumber');
            $t->string('status', 20);
            $t->string('note', 1000)->nullable();
            $t->timestamps();
            $t->unique(['guide_id', 'bookingId', 'passengerNumber'], 'guide_passenger_attendance_unique');
        });
        // Keep legacy booking-level attendance unchanged: it cannot prove
        // which individual passengers were present.
    }

    public function down(): void
    {
        Schema::dropIfExists('tbl_guide_passenger_attendance');
    }
};
