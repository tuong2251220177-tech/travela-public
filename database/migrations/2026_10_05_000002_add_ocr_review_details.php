<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;
return new class extends Migration {
    public function up(): void {
        Schema::table('tbl_transfer_ocr_reviews', function (Blueprint $t) {
            $t->text('details')->nullable();
            $t->string('reviewedBy')->nullable();
            $t->timestamp('reviewedAt')->nullable();
            $t->text('reviewNote')->nullable();
        });
        Schema::table('tbl_payment_receipts', fn (Blueprint $t) => $t->boolean('isDemo')->default(false)->index());
        DB::table('tbl_payment_receipts')->where('staff', 'OCR DEMO')->update(['isDemo' => true]);
    }
    public function down(): void {
        Schema::table('tbl_transfer_ocr_reviews', fn (Blueprint $t) => $t->dropColumn(['details', 'reviewedBy', 'reviewedAt', 'reviewNote']));
        Schema::table('tbl_payment_receipts', fn (Blueprint $t) => $t->dropColumn('isDemo'));
    }
};
