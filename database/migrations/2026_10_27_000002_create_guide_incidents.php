<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
    public function up(): void {
        Schema::create('tbl_guide_incidents', function (Blueprint $t) {
            $t->id(); $t->unsignedBigInteger('tour_id'); $t->unsignedInteger('groupNumber');
            $t->unsignedBigInteger('guide_id'); $t->string('guide_name'); $t->string('tour_title');
            $t->text('content'); $t->text('note')->nullable(); $t->dateTime('occurred_at');
            $t->uuid('submission_key')->unique(); $t->timestamps();
            $t->index(['tour_id','groupNumber']); $t->index(['guide_id','created_at']);
        });
    }
    public function down(): void { Schema::dropIfExists('tbl_guide_incidents'); }
};
