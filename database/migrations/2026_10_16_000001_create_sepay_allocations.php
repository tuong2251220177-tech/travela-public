<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('tbl_sepay_allocations', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->uuid('transactionId')->unique();
            $table->unsignedBigInteger('bookingId')->index();
            $table->unsignedBigInteger('receiptId')->nullable()->unique();
            $table->decimal('appliedAmount', 15, 0);
            $table->decimal('excessAmount', 15, 0);
            $table->string('actor');
            $table->text('note');
            $table->timestamp('created_at');
            $table->timestamp('excessResolvedAt')->nullable();
            $table->string('excessResolvedBy')->nullable();
            $table->text('excessResolutionNote')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tbl_sepay_allocations');
    }
};
