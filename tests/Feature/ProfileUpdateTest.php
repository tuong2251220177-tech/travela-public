<?php
namespace Tests\Feature;
use Tests\TestCase;
use Illuminate\Support\Facades\{DB,Schema,Hash};
use Illuminate\Database\Schema\Blueprint;
class ProfileUpdateTest extends TestCase {
 protected function setUp(): void {
  parent::setUp();config(['database.default'=>'sqlite','database.connections.sqlite.database'=>':memory:']);DB::purge('sqlite');
  Schema::create('tbl_users',function(Blueprint $t){$t->increments('userId');foreach(['userName','fullName','email','passWord','address','phoneNumber','emailVerifiedAt'] as $key)$t->string($key)->nullable();$t->unique('email');});
  DB::table('tbl_users')->insert(['userName'=>'stable-login','fullName'=>'Old Name','email'=>'a@example.com','passWord'=>Hash::make('Secret123456!')]);
 }
 public function test_name_is_not_login_and_email_change_needs_password(): void {
  $data=['fullName'=>'New Name','email'=>'a@example.com','address'=>'','phone'=>''];
  $this->post('/user-profile',$data)->assertRedirect();
  $this->withSession(['username'=>'stable-login','userId'=>1])->postJson('/user-profile',$data)->assertOk()->assertJson(['success'=>true]);
  $this->assertSame('stable-login',DB::table('tbl_users')->value('userName'));
  $this->assertSame('New Name',DB::table('tbl_users')->value('fullName'));
  $data['email']='new@example.com';
  $this->postJson('/user-profile',$data)->assertUnprocessable()->assertJsonValidationErrors('currentPassword');
  $data['currentPassword']='Secret123456!';
  $this->postJson('/user-profile',$data)->assertOk();
  $this->assertSame('new@example.com',DB::table('tbl_users')->value('email'));
  DB::table('tbl_users')->insert(['userName'=>'other','email'=>'used@example.com']);
  $data['email']='used@example.com';$data['phone']='abc';
  $this->postJson('/user-profile',$data)->assertUnprocessable()->assertJsonValidationErrors(['email','phone']);
 }
 public function test_password_change_accepts_six_characters_and_requires_confirmation(): void {
  $this->withSession(['username'=>'stable-login','userId'=>1]);
  $data=['oldPass'=>'Secret123456!','newPass'=>'abc&12','newPass_confirmation'=>'wrong'];
  $this->postJson('/change-password-profile',$data)->assertUnprocessable()->assertJsonValidationErrors('newPass_confirmation');
  $data['newPass_confirmation']='abc&12';
  $this->postJson('/change-password-profile',$data)->assertOk()->assertJson(['success'=>true]);
  $this->assertTrue(Hash::check('abc&12',DB::table('tbl_users')->value('passWord')));
 }
}
