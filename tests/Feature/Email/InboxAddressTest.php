<?php

namespace Tests\Feature\Email;

use App\Models\ProjectMember;
use App\Models\Task;
use App\Models\User;
use App\Models\UserEmail;
use App\Services\ProjectService;
use App\Support\MailAuth;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\SignedMail;
use Tests\TestCase;

/** Settings → Inbox address: UC09.09 (FR34, NFR05). */
class InboxAddressTest extends TestCase
{
    use RefreshDatabase;

    const KEY = 'test-signing-key';

    private User $me;

    protected function setUp(): void
    {
        parent::setUp();
        config(['services.inbound_email.signing_key' => self::KEY, 'services.inbound_email.domain' => 'in.kairo.test']);
        Storage::fake('local');
        $this->app->instance(MailAuth::class, SignedMail::trust());
        $this->me = User::factory()->create(['timezone' => 'Asia/Ho_Chi_Minh']);
    }

    private function deliver(string $to, string $subject = 'Hello'): void
    {
        $ts = (string) now()->timestamp;
        $token = Str::random(50);
        $this->post('/webhooks/inbound-email/mime', ['recipient' => $to, 'sender' => 'office@example.edu',
            // địa chỉ chung: thư của chính mình; địa chỉ có mã: thư của văn phòng (đã xác thực thì ghi email ở From)
            'body-mime' => SignedMail::raw(['From' => preg_match('/^x[+@]/', $to) ? $this->me->email : 'office@example.edu', 'To' => $to, 'Subject' => $subject]),
            'timestamp' => $ts, 'token' => $token, 'signature' => hash_hmac('sha256', $ts.$token, self::KEY),
        ])->assertOk();
    }

    public function test_the_shared_address_comes_first_with_the_emails_i_can_send_from(): void
    {
        UserEmail::forceCreate(['user_id' => $this->me->id, 'email' => 'me@uit.edu.vn', 'verified_at' => now()]);
        UserEmail::forceCreate(['user_id' => $this->me->id, 'email' => 'pending@uit.edu.vn']);
        $this->deliver('x@in.kairo.test', 'Sent to the shared address');

        // 2026-11-30, gọn như Asana: không còn Recent emails (Inbox đã báo từng email), địa chỉ dự án ở menu của dự án
        $this->actingAs($this->me)->get('/settings/inbox-address?partial=1')->assertOk()
            ->assertSeeInOrder(['x@in.kairo.test', 'Emails sent from', $this->me->email, 'me@uit.edu.vn', 'Advanced', 'For Gmail auto-forwarding rules', $this->me->inbox_token.'@in.kairo.test'])
            ->assertDontSee('pending@uit.edu.vn')->assertDontSee('Recent emails')->assertDontSee('Sent to the shared address')->assertDontSee('Project addresses');
    }

    public function test_guests_are_sent_to_sign_in(): void
    {
        $this->get('/settings/inbox-address')->assertRedirect(route('login'));
        $this->post('/settings/inbox-address')->assertRedirect(route('login'));
        $this->assertNotNull($this->me->fresh()->inbox_token);
    }

    public function test_page_shows_only_my_own_private_address(): void
    {
        $other = User::factory()->create();

        $this->actingAs($this->me)->get('/settings/inbox-address?partial=1')->assertOk()
            ->assertSee($this->me->inbox_token.'@in.kairo.test')->assertDontSee($other->inbox_token);
    }

    public function test_generating_a_new_address_stops_the_old_one(): void
    {
        $old = $this->me->inbox_token;

        $this->actingAs($this->me)->from('/settings/inbox-address?partial=1')->post('/settings/inbox-address')->assertRedirect('/settings/inbox-address?partial=1');

        $new = $this->me->fresh()->inbox_token;
        $this->assertNotSame($old, $new);
        $this->deliver("$old@in.kairo.test", 'To the old address');
        $this->assertSame(0, Task::count());
        $this->deliver("$new@in.kairo.test", 'To the new address');
        $this->assertSame('To the new address', Task::sole()->title);
        $this->get('/settings/inbox-address?partial=1')->assertSee("$new@in.kairo.test");
    }

    public function test_regenerating_only_changes_my_own_token(): void
    {
        $other = User::factory()->create();
        $before = $other->inbox_token;

        $this->actingAs($this->me)->post('/settings/inbox-address');

        $this->assertSame($before, $other->fresh()->inbox_token);
    }

    public function test_each_project_shows_its_address_to_owners_and_editors_only(): void
    {
        $projects = app(ProjectService::class);
        $mine = $projects->create($this->me, 'Thesis');
        $editor = $projects->create(User::factory()->create(), 'Group lab');
        ProjectMember::create(['project_id' => $editor->id, 'user_id' => $this->me->id, 'role' => ProjectMember::EDITOR]);
        $viewer = $projects->create(User::factory()->create(), 'Read only club');
        ProjectMember::create(['project_id' => $viewer->id, 'user_id' => $this->me->id, 'role' => ProjectMember::VIEWER]);
        $archived = $projects->create($this->me, 'Old term');
        $archived->forceFill(['archived_at' => now()])->save();

        $this->actingAs($this->me)->get("/projects/$mine->id")->assertOk()->assertSee('Add tasks via email')->assertSee("x+p{$mine->id}@in.kairo.test");
        $this->get("/projects/$editor->id")->assertOk()->assertSee("x+p{$editor->id}@in.kairo.test");
        $this->get("/projects/$viewer->id")->assertOk()->assertDontSee("x+p{$viewer->id}@");
        $this->get("/projects/$archived->id")->assertOk()->assertDontSee("x+p{$archived->id}@");
        $this->get('/settings/inbox-address?partial=1')->assertDontSee("x+p{$mine->id}@");
    }
}
