<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('tbl_transfer_ocr_reviews', function (Blueprint $t) {
            $t->bigIncrements('id');
            $t->unsignedBigInteger('proofId')->unique();
            $t->unsignedBigInteger('bookingId')->index();
            $t->string('status');
            $t->text('reason');
            $t->string('transactionKey', 64)->nullable()->unique();
            $t->string('imageHash', 64)->nullable()->unique();
            $t->timestamp('created_at');
        });
    }
    public function down(): void { Schema::dropIfExists('tbl_transfer_ocr_reviews'); }
};
