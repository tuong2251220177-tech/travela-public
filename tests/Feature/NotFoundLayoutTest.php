<?php

namespace Tests\Feature;

use Tests\TestCase;

class NotFoundLayoutTest extends TestCase
{
    public function test_missing_page_keeps_404_status_and_shows_working_navigation(): void
    {
        $this->get('/trang-khong-ton-tai')->assertNotFound()
            ->assertSee('Có vẻ bạn đã lạc đường')
            ->assertSee('not-found-stitch.css')
            ->assertSee(route('home'), false)
            ->assertSee(route('tours'), false)
            ->assertSee(route('help'), false)
            ->assertSee('noindex, follow')
            ->assertDontSee('OPPS!')
            ->assertDontSee('name="keyword"', false);
    }

    public function test_json_not_found_is_not_replaced_by_html(): void
    {
        $this->getJson('/trang-khong-ton-tai')->assertNotFound()
            ->assertHeader('Content-Type', 'application/json');
    }
}
