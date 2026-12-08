<?php

namespace Tests\Feature;

use Tests\TestCase;

class AboutLayoutTest extends TestCase
{
    public function test_about_page_has_story_values_and_real_navigation(): void
    {
        $response = $this->get('/about')->assertOk()
            ->assertSee('hiểu từng hành trình.')
            ->assertSee('Giá trị hướng đến')
            ->assertSee('Cách Travela đồng hành')
            ->assertSee(route('tours'))
            ->assertSee(route('contact'))
            ->assertSee('about-stitch.css');
        $this->assertSame(1, substr_count($response->getContent(), '<footer class="site-footer">'));
        preg_match_all('/<img[^>]+src="([^"]+)"/', $response->getContent(), $images);
        $contentImages = array_filter($images[1], fn ($image) => !str_contains($image, '/images/brand/'));
        $this->assertCount(count($contentImages), array_unique($contentImages), 'Each content image on the about page should be distinct.');
        foreach ($images[1] as $image) {
            $this->assertFileExists(public_path(ltrim(parse_url($image, PHP_URL_PATH), '/')));
        }
    }
}
