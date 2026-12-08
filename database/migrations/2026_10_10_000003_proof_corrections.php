<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
    public function up(): void { Schema::table('tbl_transfer_proofs', function(Blueprint $t) {
        $t->boolean('isCorrection')->default(false);
        $t->string('correctionStatus')->nullable();
        $t->text('correctionNote')->nullable();
        $t->string('correctionReviewer')->nullable();
        $t->timestamp('correctionReviewedAt')->nullable();
    }); }
    public function down(): void { Schema::table('tbl_transfer_proofs', function(Blueprint $t) { $t->dropColumn(['isCorrection','correctionStatus','correctionNote','correctionReviewer','correctionReviewedAt']); }); }
};
