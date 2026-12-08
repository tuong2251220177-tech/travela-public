<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    use CreatesApplication;

    protected function withAdminSession(array $session)
    {
        // Explicit fixture helper for business tests; access-control tests use withSession directly.
        $schema = \Illuminate\Support\Facades\Schema::getFacadeRoot();
        if (!$schema->hasTable('tbl_admin')) {
            $schema->create('tbl_admin', function (\Illuminate\Database\Schema\Blueprint $t) {
                $t->increments('adminId'); $t->string('username'); $t->string('email')->nullable();
            });
        }
        if (!$schema->hasColumn('tbl_admin', 'role')) {
            $schema->table('tbl_admin', fn (\Illuminate\Database\Schema\Blueprint $t) => $t->string('role')->nullable());
        }
        $name = (string) $session['admin'];
        if (!\Illuminate\Support\Facades\DB::table('tbl_admin')->where('username', $name)->exists()) {
            $data = ['username'=>$name];
            foreach (['email'=>'staff@example.test','password'=>bcrypt('test-password'),'role'=>'admin','guideEnabled'=>true,'full_name'=>'Test Staff','fullName'=>'Test Staff'] as $key=>$value) {
                if ($schema->hasColumn('tbl_admin',$key)) $data[$key] = $value;
            }
            \Illuminate\Support\Facades\DB::table('tbl_admin')->insert($data);
        }
        \Illuminate\Support\Facades\DB::table('tbl_admin')->where('username', $name)->update(['role'=>'admin']);
        return $this->withSession($session);
    }
}
