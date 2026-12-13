<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Trang HTML và JSON thuộc nhóm web gửi `Cache-Control: no-store` kèm `Vary: Accept` để Chrome
 * không phục hồi tab bị discard/back bằng bản JSON cũ của cùng URL; tệp không phải HTML/JSON (CSV, `.ics`) giữ header riêng.
 */
class NoStoreHtmlTest extends TestCase
{
    use RefreshDatabase;

    public function test_app_pages_and_negotiated_json_are_not_stored_and_vary_on_accept(): void
    {
        $this->withoutVite();
        $user = User::factory()->create();

        $html = $this->actingAs($user)->get('/my-tasks')->assertOk();
        $this->assertStringContainsString('no-store', (string) $html->headers->get('Cache-Control'));
        $this->assertContains('Accept', $html->getVary());

        $negotiatedJson = $this->actingAs($user)->getJson('/my-tasks')->assertOk();
        $this->assertStringContainsString('no-store', (string) $negotiatedJson->headers->get('Cache-Control'));
        $this->assertContains('Accept', $negotiatedJson->getVary());

        $pureJson = $this->actingAs($user)->getJson('/search?q=a')->assertOk();
        $this->assertStringContainsString('no-store', (string) $pureJson->headers->get('Cache-Control'));
        $this->assertContains('Accept', $pureJson->getVary());
    }

    public function test_non_html_and_non_json_responses_keep_their_headers(): void
    {
        $user = User::factory()->create();

        $csv = $this->actingAs($user)->post('/tasks/export', [
            'rows' => 'all',
            'columns' => 'all',
        ])->assertOk();

        $this->assertStringStartsWith('text/csv', (string) $csv->headers->get('Content-Type'));
        $this->assertStringNotContainsString('no-store', (string) $csv->headers->get('Cache-Control'));
    }
}
