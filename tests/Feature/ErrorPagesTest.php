<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Trang lỗi thật theo mockup "errors": đúng mã, đúng chữ, không lộ chi tiết kỹ thuật; API vẫn nhận JSON. */
class ErrorPagesTest extends TestCase
{
    use RefreshDatabase;

    public function test_unknown_page_shows_the_404_page(): void
    {
        $this->get('/khong-co-trang-nay')
            ->assertNotFound()
            ->assertSee('We could not find that')
            ->assertSee('Back to Schedule');
    }

    public function test_non_admin_sees_the_403_page(): void
    {
        $this->actingAs(User::factory()->create())
            ->get('/admin/users')
            ->assertForbidden()
            ->assertSee('You do not have access to this');
    }

    public function test_json_requests_still_get_json_errors(): void
    {
        $this->getJson('/khong-co-trang-nay')->assertNotFound()->assertJsonStructure(['message']);
    }

    public function test_every_error_view_renders_without_a_session(): void
    {
        foreach (['403', '404', '419', '500', '503'] as $code) {
            $html = view("errors.$code")->render();
            $this->assertStringContainsString("ERROR $code", $html);
            $this->assertStringNotContainsString('Exception', $html);
        }
    }
}
