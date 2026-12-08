<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;

class GoiYTour
{
    public function forUser(int $id): array
    {
        return $this->fetch('user-recommendations', 'user_id', $id, 'recommended_tours');
    }

    public function forTour(int $id): array
    {
        return array_values(array_diff($this->fetch('tour-recommendations', 'tour_id', $id, 'related_tours'), [$id]));
    }

    private function fetch(string $path, string $parameter, int $id, string $key): array
    {
        $base = rtrim((string) config('services.recommendations.url'), '/');
        if (!config('services.recommendations.enabled') || $id < 1 || $base === '') return [];
        try {
            $response = Http::acceptJson()->connectTimeout(1)->timeout(2)->withoutRedirecting()
                ->get($base.'/api/'.$path, [$parameter => $id]);
            if (!$response->successful()) return [];
            $ids = $response->json($key);
            if (!is_array($ids) || count($ids) > 100 || $ids !== array_values($ids)) return [];
            $valid = [];
            foreach ($ids as $value) {
                if (!is_int($value) && !is_string($value)) continue;
                if (!preg_match('/^[1-9][0-9]{0,9}$/D', (string) $value)) continue;
                $valid[] = (int) $value;
            }
            return array_slice(array_values(array_unique($valid)), 0, 12);
        } catch (\Illuminate\Http\Client\ConnectionException $e) {
            return [];
        }
    }
}
