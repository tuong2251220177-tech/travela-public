<?php
namespace App\Services;
class DanhMucNgonNgu {
    public static function languages(): array { return ['Tiếng Việt','Tiếng Anh','Tiếng Hàn','Tiếng Nhật','Tiếng Trung','Tiếng Pháp','Tiếng Đức','Tiếng Nga','Tiếng Tây Ban Nha','Tiếng Thái']; }
    public static function countries(): array { return ['Việt Nam','Hàn Quốc','Nhật Bản','Trung Quốc','Hoa Kỳ','Anh','Pháp','Đức','Nga','Tây Ban Nha','Thái Lan','Singapore','Malaysia','Úc','Canada','Ấn Độ']; }
    public static function language(?string $value): string {
        $value=trim((string)$value); $key=mb_strtolower($value);
        foreach (self::languages() as $label) if (mb_strtolower($label)===$key) return $label;
        return ['vi'=>'Tiếng Việt','việt'=>'Tiếng Việt','vn'=>'Tiếng Việt','vietnamese'=>'Tiếng Việt','anh'=>'Tiếng Anh','en'=>'Tiếng Anh','english'=>'Tiếng Anh','hàn'=>'Tiếng Hàn','ko'=>'Tiếng Hàn','korean'=>'Tiếng Hàn','nhật'=>'Tiếng Nhật','ja'=>'Tiếng Nhật','japanese'=>'Tiếng Nhật','trung'=>'Tiếng Trung','zh'=>'Tiếng Trung','chinese'=>'Tiếng Trung','pháp'=>'Tiếng Pháp','đức'=>'Tiếng Đức','nga'=>'Tiếng Nga'][$key] ?? $value;
    }
    public static function split(?string $value): array {
        return array_values(array_unique(array_filter(array_map(fn($v)=>self::language($v),preg_split('/[;,\r\n]+/u',(string)$value)))));
    }
    public static function country(?string $value): string {
        $value=trim((string)$value); $key=mb_strtolower($value);
        foreach(self::countries() as $label) if(mb_strtolower($label)===$key)return $label;
        return ['vn'=>'Việt Nam','vietnam'=>'Việt Nam','việt nam'=>'Việt Nam','korea'=>'Hàn Quốc','south korea'=>'Hàn Quốc','hàn'=>'Hàn Quốc','japan'=>'Nhật Bản','china'=>'Trung Quốc','usa'=>'Hoa Kỳ','mỹ'=>'Hoa Kỳ'][$key] ?? $value;
    }
    public static function passenger(array $data): array {
        foreach(['nationality','preferredLanguage'] as $field) {
            if (isset($data[$field])) {
                validator([$field=>$data[$field]],[$field=>'nullable|string|max:100'])->validate();
                $data[$field]=$field==='nationality' ? self::country($data[$field]) : self::language($data[$field]);
            }
        }
        return $data;
    }
}
