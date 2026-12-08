<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::table('tbl_private_pickups', function (Blueprint $table) {
            $table->string('contactPhone', 30)->nullable();
            $table->dateTime('requestedAt')->nullable();
        });
    }
    public function down(): void {
        Schema::table('tbl_private_pickups', fn (Blueprint $table) => $table->dropColumn(['contactPhone', 'requestedAt']));
    }
};
