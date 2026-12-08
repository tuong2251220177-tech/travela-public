<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        foreach (['phone'=>20, 'birthDate'=>10, 'specialties'=>1000, 'languages'=>1000, 'qualifications'=>1000] as $column=>$length) {
            if (!Schema::hasColumn('tbl_admin', $column)) Schema::table('tbl_admin', fn (Blueprint $t) => $t->string($column, $length)->nullable());
        }
        if (!Schema::hasColumn('tbl_admin', 'guideInactive')) Schema::table('tbl_admin', fn (Blueprint $t) => $t->boolean('guideInactive')->default(false));
    }
    public function down(): void
    {
        // Preserve personnel information; rollback must not delete existing profile data.
    }
};
