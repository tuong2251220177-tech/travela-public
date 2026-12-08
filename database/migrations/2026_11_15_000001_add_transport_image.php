<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tbl_tour_transport_options', function (Blueprint $table) {
            $table->string('imagePath')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('tbl_tour_transport_options', function (Blueprint $table) {
            $table->dropColumn('imagePath');
        });
    }
};
