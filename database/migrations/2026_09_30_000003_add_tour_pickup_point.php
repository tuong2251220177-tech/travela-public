<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('tbl_tours', function (Blueprint $table) {
            $table->string('pickupPoint', 255)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('tbl_tours', fn (Blueprint $table) => $table->dropColumn('pickupPoint'));
    }
};
