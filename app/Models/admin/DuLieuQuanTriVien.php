<?php

namespace App\Models\admin;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class DuLieuQuanTriVien extends Model
{
    use HasFactory;

    protected $table = 'tbl_admin';

    public function getAdmin(){
        return DB::table($this->table)->where('username', session('admin'))->first();
    }

    public function updateAdmin($data){
        return DB::table($this->table)
        ->where('username', session('admin'))
        ->update($data);
    }
}
