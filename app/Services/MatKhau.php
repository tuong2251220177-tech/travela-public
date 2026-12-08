<?php
namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class MatKhau
{
    public static function verify(string $plain, ?string $stored): bool
    {
        if (!$stored || $plain === '') return false;
        if (preg_match('/^[a-f0-9]{32}$/i', $stored)) return hash_equals(strtolower($stored), md5($plain));
        try { return Hash::check($plain, $stored); }
        catch (\RuntimeException $e) { return false; }
    }

    public static function authenticate($record, string $plain, string $table, string $key, string $column)
    {
        if (!$record) return null;
        // Imported MySQL schemas can return adminid instead of adminId.
        // SQL column names ignore case; PHP object properties do not.
        $properties = array_change_key_case(get_object_vars($record), CASE_LOWER);
        if (!array_key_exists(strtolower($key), $properties) || !array_key_exists(strtolower($column), $properties)) return null;
        $record->{$key} = $properties[strtolower($key)];
        $record->{$column} = $properties[strtolower($column)];
        if (!$record || !self::verify($plain, $record->{$column})) return null;
        if (Hash::needsRehash($record->{$column})) {
            $hash = Hash::make($plain);
            // Never overwrite a concurrent password change.
            $updated = DB::table($table)->where($key, $record->{$key})
                ->where($column, $record->{$column})->update([$column => $hash]);
            if (!$updated) return null;
            $record->{$column} = $hash;
        }
        return $record;
    }
}
