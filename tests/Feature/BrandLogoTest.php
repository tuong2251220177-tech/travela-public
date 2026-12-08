<?php

namespace Tests\Feature;

use Tests\TestCase;

class BrandLogoTest extends TestCase
{
    public function test_shared_logo_and_favicon_use_the_selected_artwork(): void
    {
        $this->view('shared.brand-logo')
            ->assertSee('travela-pa1-logo.svg', false)
            ->assertSee('alt="Travela"', false);
        $this->view('shared.brand-assets')
            ->assertSee('travela-pa1-mark.svg', false)
            ->assertSee('travela-pa1.css', false);
        foreach (['logo' => '8 8 929 304', 'mark' => '8 8 304 304'] as $name => $viewBox) {
            $asset = file_get_contents(public_path("clients/assets/images/brand/travela-pa1-{$name}.svg"));
            $this->assertStringContainsString('viewBox="' . $viewBox . '"', $asset);
            preg_match('/base64,([^"]+)/', $asset, $matches);
            $image = base64_decode($matches[1], true);
            $this->assertSame("\x89PNG\r\n\x1a\n", substr($image, 0, 8));
            $this->assertSame([1300, 320], array_slice(getimagesizefromstring($image), 0, 2));
        }
    }

    public function test_all_three_workspaces_and_login_pages_include_shared_branding(): void
    {
        $sidebar = file_get_contents(resource_path('views/admin/blocks/thanh-ben.blade.php'));
        $this->assertStringContainsString('class="travela-pa1-mark"', $sidebar);
        $this->assertStringNotContainsString('travela-brand-mark', $sidebar);
        foreach ([
            'clients/blocks/dieu-huong-giao-dien', 'clients/blocks/chan-trang-giao-dien',
            'guide/blocks/dieu-huong', 'admin/blocks/thanh-ben',
            'clients/dang-nhap', 'guide/dang-nhap', 'admin/dang-nhap',
        ] as $view) {
            $this->assertStringContainsString("@include('shared.brand-logo')", file_get_contents(resource_path("views/{$view}.blade.php")));
        }
        foreach (['clients/blocks/dau-trang-giao-dien', 'guide/bang-dieu-khien', 'admin/blocks/dau-trang'] as $view) {
            $this->assertStringContainsString("@include('shared.brand-assets')", file_get_contents(resource_path("views/{$view}.blade.php")));
        }
    }
}
