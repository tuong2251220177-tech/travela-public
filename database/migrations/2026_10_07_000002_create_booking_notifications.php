<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
    public function up(): void {
        Schema::create('tbl_booking_notifications', function (Blueprint $t) {
            $t->bigIncrements('id'); $t->unsignedBigInteger('userId'); $t->unsignedBigInteger('bookingId');
            $t->string('title'); $t->text('message'); $t->timestamp('readAt')->nullable(); $t->timestamp('created_at')->useCurrent();
            $t->index(['userId', 'readAt']);
        });
    }
    public function down(): void { Schema::dropIfExists('tbl_booking_notifications'); }
};
