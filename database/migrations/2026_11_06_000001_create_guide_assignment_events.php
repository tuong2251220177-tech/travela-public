<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up(): void {
  Schema::create('tbl_guide_assignment_events', function(Blueprint $t) {
   $t->id(); $t->unsignedBigInteger('tour_id'); $t->unsignedInteger('groupNumber');
   $t->unsignedBigInteger('old_guide_id')->nullable()->index(); $t->unsignedBigInteger('guide_id')->index();
   $t->string('tour_title'); $t->string('actor'); $t->text('reason')->nullable();
   $t->text('before_data'); $t->text('after_data'); $t->timestamp('created_at');
  });
 }
 public function down(): void { throw new RuntimeException('Preserve assignment history.'); }
};
