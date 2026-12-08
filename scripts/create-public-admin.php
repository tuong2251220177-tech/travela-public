<?php
require __DIR__.'/../vendor/autoload.php';
$app = require __DIR__.'/../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\Console\Input\ArgvInput;
use Symfony\Component\Console\Output\ConsoleOutput;
$io = new SymfonyStyle(new ArgvInput(), new ConsoleOutput());
$io->note('Creates a NEW admin in the configured database; never updates existing accounts.');
if (!$io->confirm('Continue in database '.DB::connection()->getDatabaseName().'?', false)) exit;
$username=$io->ask('Username'); $email=$io->ask('Email'); $name=$io->ask('Display name');
$password=$io->askHidden('New password (at least 12 characters)');
validator(compact('username','email','name','password'), ['username'=>'required|string|max:50','email'=>'required|email|max:50','name'=>'required|string|max:255','password'=>'required|string|min:12|max:72'])->validate();
if(DB::table('tbl_admin')->where('username',$username)->orWhere('email',$email)->exists()) { $io->error('Account already exists. Nothing changed.'); exit(1); }
DB::table('tbl_admin')->insert(['username'=>$username,'email'=>$email,'password'=>Hash::make($password),'fullName'=>$name,'full_name'=>$name,'role'=>'admin','guideEnabled'=>false,'guideInactive'=>false,'avatar'=>'avt_admin.jpg']);
$io->success('Created admin. Password is not printed or saved in source.');
