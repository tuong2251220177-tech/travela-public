<?php

namespace Tests\Feature;

use Tests\TestCase;

class ContactLayoutTest extends TestCase
{
    public function test_contact_page_preserves_form_and_real_address(): void
    {
        $response = $this->get('/contact')->assertOk()
            ->assertSee('Chuyến đi của bạn bắt đầu')
            ->assertSee(config('contact.address'))
            ->assertSee(route('create-contact'))
            ->assertDontSee('85+');
        $document = new \DOMDocument();
        $previous = libxml_use_internal_errors(true);
        $document->loadHTML('<?xml encoding="utf-8" ?>' . $response->getContent());
        libxml_clear_errors();
        libxml_use_internal_errors($previous);
        $xpath = new \DOMXPath($document);
        foreach (['name', 'phone_number', 'email', 'message', '_token'] as $field) {
            $this->assertSame(1, $xpath->query('//form[@id="contactForm"]//*[@name="' . $field . '"]')->length);
        }
        $this->assertSame(1, $xpath->query('//footer')->length);
        $this->assertSame(1, $xpath->query('//iframe[@title and @loading="lazy"]')->length);
    }

    public function test_success_message_is_visible(): void
    {
        $this->withSession(['contact_success' => 'Đã gửi lời nhắn.'])->get('/contact')
            ->assertOk()->assertSee('Đã gửi lời nhắn.')->assertSee('contact-feedback success');
    }
}
