<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
    public function up(): void {
        Schema::create('tbl_attendance_history', function(Blueprint $t) {
            $t->id(); $t->unsignedBigInteger('tour_id'); $t->unsignedInteger('groupNumber');
            $t->unsignedBigInteger('bookingId'); $t->unsignedInteger('passengerNumber');
            $t->date('attendance_date'); $t->unsignedBigInteger('guide_id'); $t->string('actor');
            $t->string('before_status',20); $t->string('after_status',20);
            $t->text('before_note')->nullable(); $t->text('after_note')->nullable();
            $t->text('reason')->nullable(); $t->timestamp('created_at');
            $t->index(['tour_id','groupNumber','attendance_date'],'attendance_history_group_day');
        });
    }
    public function down(): void { throw new RuntimeException('Attendance history must be preserved.'); }
};
