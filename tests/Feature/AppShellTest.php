<?php

namespace Tests\Feature;

use App\Models\User;
use Tests\TestCase;

class AppShellTest extends TestCase
{
    // The real shell renders from the signed-in user alone: no MockData, no mockup links. The user is made, not saved,
    // so this runs without a database.
    public function test_shell_renders_for_the_signed_in_user(): void
    {
        $this->withoutVite();
        $this->actingAs(User::factory()->make(['name' => 'Lan Tran', 'email' => 'lan@example.test']));

        $view = $this->blade('<x-app-shell title="Inbox" active="inbox"><p>Page body</p></x-app-shell>');

        $view->assertSee('Lan Tran');
        $view->assertSee('lan@example.test');
        $view->assertSee('<p>Page body</p>', false);
        $view->assertSee('href="'.url('/inbox').'"', false);
        $view->assertDontSee('/mockup/');
        $view->assertDontSee('Audit log');
    }
}
