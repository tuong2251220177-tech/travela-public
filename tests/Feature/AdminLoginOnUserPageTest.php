<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class AdminLoginOnUserPageTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        \Illuminate\Support\Facades\Schema::create('tbl_admin', function (\Illuminate\Database\Schema\Blueprint $t) {
            $t->increments('adminId'); $t->string('username'); $t->string('password'); $t->string('email');
        });
        \Illuminate\Support\Facades\Schema::create('tbl_users', function (\Illuminate\Database\Schema\Blueprint $t) {
            $t->increments('userId'); $t->string('userName'); $t->string('email'); $t->string('passWord');
        });
    }
    public function test_admin_credentials_do_not_authenticate_on_customer_login(): void
    {
        $data = [
            'username' => 'admin',
            'password' => md5('admin123'),
            'email' => 'admin@travela.local',
        ];

        if (DB::getSchemaBuilder()->hasColumn('tbl_admin', 'created_at')) {
            $data['created_at'] = now();
        }

        if (DB::getSchemaBuilder()->hasColumn('tbl_admin', 'updated_at')) {
            $data['updated_at'] = now();
        }

        DB::table('tbl_admin')->updateOrInsert(['username' => 'admin'], $data);

        $response = $this->from('/login')->post('/login', [
            'username' => 'admin',
            'password' => 'admin123',
        ]);

        $response->assertRedirect('/login')->assertSessionMissing('userId');
        $this->assertNull(session('admin'));
    }

    public function test_admin_credentials_in_customer_form_fields_do_not_authenticate(): void
    {
        $data = [
            'username' => 'admin',
            'password' => md5('admin123'),
            'email' => 'admin@travela.local',
        ];

        if (DB::getSchemaBuilder()->hasColumn('tbl_admin', 'created_at')) {
            $data['created_at'] = now();
        }

        if (DB::getSchemaBuilder()->hasColumn('tbl_admin', 'updated_at')) {
            $data['updated_at'] = now();
        }

        DB::table('tbl_admin')->updateOrInsert(['username' => 'admin'], $data);

        $response = $this->from('/login')->post('/login', [
            'username_login' => 'admin',
            'password_login' => 'admin123',
        ]);

        $response->assertRedirect('/login')->assertSessionMissing('userId');
        $this->assertNull(session('admin'));
    }
}
