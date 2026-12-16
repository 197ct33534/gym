<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PwaTest extends TestCase
{
    use RefreshDatabase;

    public function test_manifest_assets_and_offline_page(): void
    {
        $manifest = json_decode(file_get_contents(public_path('manifest.webmanifest')), true, flags: JSON_THROW_ON_ERROR);
        $this->assertSame('standalone', $manifest['display']);
        $this->assertSame('/', $manifest['start_url']);
        foreach ($manifest['icons'] as $icon) {
            [$width,$height,$type] = getimagesize(public_path($icon['src']));
            $this->assertSame($icon['sizes'], "{$width}x{$height}");
            $this->assertSame(IMAGETYPE_PNG, $type);
        }
        $this->assertStringContainsString('không lưu thay đổi', file_get_contents(public_path('offline.html')));
        $this->get('/')->assertOk()->assertSee('/manifest.webmanifest')->assertDontSee('data-private');
    }

    public function test_authenticated_pages_and_api_are_not_cacheable(): void
    {
        $user = User::factory()->create();
        $user->profile()->create(config('onboarding.profile') + ['age' => 27, 'age_as_of' => today(), 'activity_level' => 'light']);
        $this->actingAs($user);
        $this->get('/dashboard')->assertOk()->assertSee('data-private');
        foreach (['/dashboard', '/diary', '/api/v1/conversations'] as $path) {
            $res = $this->get($path)->assertOk();
            $this->assertStringContainsString('no-store', $res->headers->get('Cache-Control'));
        }
        $this->post('/logout')->assertRedirect();
        $this->get('/dashboard')->assertRedirect('/login');
    }
}
