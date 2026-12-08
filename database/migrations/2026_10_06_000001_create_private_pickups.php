<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
    public function up(): void {
        Schema::create('tbl_private_pickups', function (Blueprint $t) {
            $t->bigIncrements('id'); $t->unsignedBigInteger('bookingId')->unique();
            $t->string('address', 500); $t->unsignedInteger('guests'); $t->text('note')->nullable();
            $t->string('status')->default('pending'); $t->unsignedBigInteger('fee')->nullable();
            $t->dateTime('pickupAt')->nullable(); $t->text('adminNote')->nullable();
            $t->unsignedInteger('version')->default(0); $t->string('quotedBy')->nullable();
            $t->timestamp('acceptedAt')->nullable(); $t->timestamps();
        });
    }
    public function down(): void { Schema::dropIfExists('tbl_private_pickups'); }
};
