<?php

namespace Tests\Feature;

use Tests\TestCase;

class ProgressiveWebAppTest extends TestCase
{
    public function test_manifest_is_public_and_installable(): void
    {
        $response = $this->get('/manifest.webmanifest');

        $response->assertOk();

        $manifest = json_decode($response->getContent() ?: file_get_contents(public_path('manifest.webmanifest')), true);

        $this->assertIsArray($manifest);
        $this->assertSame('Aquí Hay Tomate', $manifest['name']);
        $this->assertSame('standalone', $manifest['display']);
        $this->assertSame('#1c1210', $manifest['theme_color']);
        $this->assertNotEmpty($manifest['icons']);
        $this->assertFileExists(public_path('icons/icon-192.png'));
        $this->assertFileExists(public_path('icons/icon-512.png'));
    }

    public function test_service_worker_is_public(): void
    {
        $this->get('/sw.js')
            ->assertOk();

        $contents = (string) file_get_contents(public_path('sw.js'));

        $this->assertStringContainsString('tomate-shell-v1', $contents);
        $this->assertStringContainsString('/jugar', $contents);
    }

    public function test_home_keeps_dark_theme_and_manifest_link(): void
    {
        $this->confirmAge()
            ->get(route('home'))
            ->assertOk()
            ->assertSee('manifest.webmanifest', false)
            ->assertSee('bg-ink', false)
            ->assertSee('theme-color', false);
    }
}
