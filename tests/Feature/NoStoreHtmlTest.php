<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Trang HTML gửi `no-store` để bấm back không hiện lại giao diện cũ trong cache; tệp `.ics` vẫn giữ cache riêng. */
class NoStoreHtmlTest extends TestCase
{
    use RefreshDatabase;

    public function test_app_pages_are_not_stored(): void
    {
        $this->withoutVite();
        $response = $this->actingAs(User::factory()->create())->get('/planner')->assertOk();

        $this->assertStringContainsString('no-store', $response->headers->get('Cache-Control'));
    }

    public function test_json_responses_keep_their_headers(): void
    {
        $response = $this->actingAs(User::factory()->create())->getJson('/search?q=a')->assertOk();

        $this->assertStringNotContainsString('no-store', (string) $response->headers->get('Cache-Control'));
    }
}
