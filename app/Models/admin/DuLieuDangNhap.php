<?php

namespace App\Models\admin;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class DuLieuDangNhap extends Model
{
    use HasFactory;

    protected $table = 'tbl_admin';

    public function login($username, $pass)
    {
        if (!\Illuminate\Support\Facades\Schema::hasColumn($this->table, 'role')) return null;
        $record = DB::table($this->table)
            ->where('username', $username)
            ->where('guideEnabled', true)
            ->where('role', 'admin')
            ->first();

        return \App\Services\MatKhau::authenticate($record, (string) $pass, $this->table, 'adminId', 'password');
    }
}
