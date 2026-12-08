<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('tbl_sepay_transactions', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->uuid('transactionId')->unique();
            $table->uuid('bankAccountId');
            $table->string('reference', 255)->nullable();
            $table->string('referenceKey', 64)->nullable()->unique();
            $table->string('accountNumber', 50);
            $table->unsignedBigInteger('bookingId')->nullable()->index();
            $table->decimal('amount', 15, 0);
            $table->text('content');
            $table->dateTime('transactionAt');
            $table->string('status', 20)->index();
            $table->text('reason');
            $table->timestamps();
        });
        Schema::create('tbl_sepay_sync', function (Blueprint $table) {
            $table->uuid('bankAccountId')->primary();
            $table->dateTime('syncedThrough')->nullable();
            $table->timestamp('updated_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tbl_sepay_sync');
        Schema::dropIfExists('tbl_sepay_transactions');
    }
};
