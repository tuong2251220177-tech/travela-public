<?php

namespace Tests\Feature;

use Tests\TestCase;

class DestinationLayoutTest extends TestCase
{
    public function test_destination_images_exist_and_replacements_are_rendered(): void
    {
        foreach (config('destinations') as $destination) {
            $this->assertFileExists(public_path($destination['image']));
        }
        $this->get('/destination')->assertOk()
            ->assertSee('72afcfd7-3af8-4d20-a484-2217942e495a.svg')
            ->assertSee('a20a9846-5829-43e8-8244-1855587ba29a.svg')
            ->assertDontSee('editorial/phuquoc.svg')
            ->assertDontSee('editorial/hoian.svg');
    }

    public function test_directory_filters_and_empty_state(): void
    {
        $this->get('/destination')->assertOk()->assertSee('Mỗi miền đất, một dấu ấn')->assertSee('Phố cổ Hội An');
        $this->get('/destination?region=n')->assertOk()->assertSee('Đảo Phú Quốc')->assertDontSee('Phố cổ Hội An');
        $this->get('/destination?q=ha+long')->assertOk()->assertSee('Vịnh Hạ Long')->assertDontSee('Đảo Phú Quốc');
        $this->get('/destination?q=nonexistent')->assertOk()->assertSee('Chưa tìm thấy điểm đến phù hợp');
        $this->get('/destination?place=invalid')->assertNotFound();
    }
}
