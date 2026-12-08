<?php

namespace Tests\Feature;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class GuidesLayoutTest extends TestCase
{
    public function test_empty_directory_does_not_invent_guides(): void
    {
        $this->get('/travel-guides')->assertOk()
            ->assertSee('Đội ngũ đang được cập nhật')
            ->assertDontSee('DEV DIEN');
    }

    public function test_only_enabled_guides_show_real_profile_information(): void
    {
        Schema::create('tbl_admin', function (Blueprint $table) {
            $table->increments('adminId');
            foreach (['username', 'email', 'role', 'full_name', 'avatar', 'description', 'languages', 'specialties'] as $column) $table->string($column)->nullable();
            $table->boolean('guideEnabled')->default(false);
        });
        DB::table('tbl_admin')->insert([
            ['username'=>'guide-test', 'email'=>'private@example.com', 'role'=>'guide', 'guideEnabled'=>true, 'full_name'=>'Guide Test', 'languages'=>'Tiếng Việt; Tiếng Anh', 'description'=>'Giới thiệu thực tế'],
            ['username'=>'hidden-guide', 'email'=>null, 'role'=>'guide', 'guideEnabled'=>false, 'full_name'=>'Hidden Guide', 'languages'=>null, 'description'=>null],
            ['username'=>'admin-test', 'email'=>null, 'role'=>'admin', 'guideEnabled'=>true, 'full_name'=>'Hidden Admin', 'languages'=>null, 'description'=>null],
        ]);
        $this->get('/travel-guides')->assertOk()
            ->assertSee('Guide Test')->assertSee('Tiếng Anh')->assertSee('Giới thiệu thực tế')
            ->assertSee('Chưa cập nhật ảnh')->assertSee('Xem hồ sơ')
            ->assertDontSee('Hidden Guide')->assertDontSee('Hidden Admin')->assertDontSee('private@example.com');
    }
}
