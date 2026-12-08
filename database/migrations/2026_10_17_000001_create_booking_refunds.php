<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('tbl_booking_refunds', function (Blueprint $t) {
            $t->bigIncrements('id');
            $t->unsignedBigInteger('bookingId')->unique();
            $t->uuid('requestToken')->unique();
            $t->decimal('amount',15,0);
            $t->string('reference')->nullable();
            $t->string('referenceKey',64)->nullable()->unique();
            $t->date('refundedAt');
            $t->string('actor');
            $t->text('note');
            $t->boolean('legacyBackfill')->default(false);
            $t->timestamp('created_at');
        });
    }
    public function down(): void { Schema::dropIfExists('tbl_booking_refunds'); }
};
