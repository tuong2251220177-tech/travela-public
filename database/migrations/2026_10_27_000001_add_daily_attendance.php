<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
    public function up(): void {
        Schema::table('tbl_guide_passenger_attendance', function (Blueprint $t) {
            // Legacy rows remain undated; do not invent historical attendance.
            $t->date('attendance_date')->nullable();
            $t->dropUnique('guide_passenger_attendance_unique');
            $t->unique(['guide_id', 'bookingId', 'passengerNumber', 'attendance_date'], 'guide_passenger_day_unique');
        });
    }
    public function down(): void {
        throw new \RuntimeException('Cannot remove daily attendance without losing historical records.');
    }
};
