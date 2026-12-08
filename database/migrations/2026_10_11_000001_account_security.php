<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\{DB,Schema};
return new class extends Migration {
    public function up(): void {
        $duplicates = DB::table('tbl_users')->selectRaw('LOWER(TRIM(email)) as e, COUNT(*) as n')->whereNotNull('email')->whereRaw("TRIM(email) <> ''")->groupByRaw('LOWER(TRIM(email))')->havingRaw('COUNT(*) > 1')->exists();
        if ($duplicates) throw new RuntimeException('Duplicate emails require manual resolution before adding the unique index. No accounts were changed.');
        DB::table('tbl_users')->whereRaw("TRIM(email) = ''")->update(['email'=>null]);
        DB::table('tbl_users')->whereNotNull('email')->update(['email'=>DB::raw('LOWER(TRIM(email))')]);
        Schema::table('tbl_users', function(Blueprint $t) {
            $t->unique('email','users_registration_email_unique');
            $t->timestamp('emailVerifiedAt')->nullable();
            $t->boolean('requiresEmailVerification')->default(false);
        });
        Schema::create('tbl_account_tokens',function(Blueprint $t) {
            $t->id(); $t->unsignedInteger('userId'); $t->string('purpose',20); $t->string('tokenHash',64)->unique(); $t->timestamp('expiresAt');
            $t->unique(['userId','purpose']);
        });
    }
    public function down(): void {
        Schema::dropIfExists('tbl_account_tokens');
        Schema::table('tbl_users',function(Blueprint $t) { $t->dropUnique('users_registration_email_unique'); $t->dropColumn(['emailVerifiedAt','requiresEmailVerification']); });
    }
};
