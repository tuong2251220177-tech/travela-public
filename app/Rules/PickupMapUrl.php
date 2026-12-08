<?php
namespace App\Rules;
use Illuminate\Contracts\Validation\Rule;
class PickupMapUrl implements Rule
{
    public function passes($attribute, $value): bool
    {
        if (!is_string($value) || !filter_var($value, FILTER_VALIDATE_URL)) return false;
        $url = parse_url($value);
        if (($url['scheme'] ?? '') !== 'https' || isset($url['user']) || isset($url['pass']) || isset($url['port'])) return false;
        $host = strtolower($url['host'] ?? '');
        $path = $url['path'] ?? '';
        return $host === 'maps.app.goo.gl'
            || ($host === 'goo.gl' && str_starts_with($path, '/maps/'))
            || (in_array($host, ['google.com','www.google.com','google.com.vn','www.google.com.vn','maps.google.com'], true) && ($host === 'maps.google.com' || preg_match('~^/maps(?:/|$)~', $path)));
    }
    public function message(): string { return 'Vui lòng dán liên kết HTTPS từ Google Maps (Chia sẻ → Sao chép liên kết).'; }
}
