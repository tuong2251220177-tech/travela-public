<?php

namespace Tests\Feature;

use Tests\TestCase;

class ProfileDesktopLayoutTest extends TestCase
{
    public function test_profile_preserves_forms_and_uses_one_footer(): void
    {
        $html = view('clients.ho-so-nguoi-dung', [
            'title' => 'Thông tin cá nhân',
            'user' => (object) ['fullName' => 'Khách thử nghiệm', 'email' => 'guest@example.com'],
            'errors' => new \Illuminate\Support\ViewErrorBag(),
        ])->render();
        $document = new \DOMDocument();
        $previous = libxml_use_internal_errors(true);
        $document->loadHTML('<?xml encoding="utf-8" ?>' . $html);
        libxml_clear_errors();
        libxml_use_internal_errors($previous);
        $xpath = new \DOMXPath($document);
        foreach (['updateUser', 'profile-avatar-form', 'profile-password-form'] as $class) {
            $this->assertSame(1, $xpath->query('//form[@class="' . $class . '"]//input[@name="_token"]')->length);
        }
        $this->assertSame(2, $xpath->query('//img[@data-profile-avatar]')->length);
        $this->assertSame(1, $xpath->query('//footer')->length);
        $this->assertSame(1, $xpath->query('//form[@class="updateUser"]//input[@name="email" and not(@readonly)]')->length);
        $this->assertStringContainsString('profile-layout.js', $html);
        $this->assertStringNotContainsString('Đã xác minh danh tính', $html);
    }
}
