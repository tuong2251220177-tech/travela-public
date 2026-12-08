<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
    public function up(): void { Schema::table('tbl_private_pickups', function (Blueprint $table) { $table->string('mapUrl', 1000)->nullable(); }); }
    public function down(): void { Schema::table('tbl_private_pickups', function (Blueprint $table) { $table->dropColumn('mapUrl'); }); }
};
