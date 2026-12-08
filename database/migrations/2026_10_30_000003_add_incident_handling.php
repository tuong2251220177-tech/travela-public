<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
    public function up(): void {
        Schema::table('tbl_guide_incidents', function(Blueprint $t) {
            $t->string('status',20)->default('pending')->index();
            $t->unsignedInteger('version')->default(0);
            $t->text('admin_response')->nullable();
            $t->string('handled_by')->nullable();
            $t->timestamp('handled_at')->nullable();
            $t->timestamp('resolved_at')->nullable();
        });
        Schema::create('tbl_incident_history', function(Blueprint $t) {
            $t->id(); $t->unsignedBigInteger('incident_id')->index();
            $t->string('actor'); $t->string('from_status',20); $t->string('to_status',20);
            $t->text('response'); $t->timestamp('created_at');
        });
    }
    public function down(): void { throw new RuntimeException('Incident handling history must be preserved.'); }
};
