<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
    public function up(): void {
        Schema::create('tbl_booking_audit', function (Blueprint $t) {
            $t->bigIncrements('id'); $t->unsignedBigInteger('bookingId')->index();
            $t->string('actor'); $t->string('action'); $t->text('changes'); $t->timestamp('created_at')->useCurrent();
        });
    }
    public function down(): void { Schema::dropIfExists('tbl_booking_audit'); }
};
