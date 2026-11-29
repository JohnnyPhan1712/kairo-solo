<?php

namespace Tests\Feature\Email;

use App\Models\InboundEmail;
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

/** Settings → Inbox address: UC32 (FR34, NFR05). */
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
        $this->deliver($this->me->inbox_token.'@in.kairo.test', 'Sent to the private address');

        $this->actingAs($this->me)->get('/settings/inbox-address?partial=1')->assertOk()
            ->assertSeeInOrder(['x@in.kairo.test', 'Emails sent from', $this->me->email, 'me@uit.edu.vn', 'For Gmail auto-forwarding rules', $this->me->inbox_token.'@in.kairo.test'])
            ->assertDontSee('pending@uit.edu.vn')
            ->assertSeeInOrder(['Sent to the private address', 'Private address', 'Sent to the shared address', 'x@in.kairo.test']);
    }

    public function test_guests_are_sent_to_sign_in(): void
    {
        $this->get('/settings/inbox-address')->assertRedirect(route('login'));
        $this->post('/settings/inbox-address')->assertRedirect(route('login'));
        $this->assertNotNull($this->me->fresh()->inbox_token);
    }

    public function test_page_shows_my_own_address_and_only_my_recent_emails(): void
    {
        $other = User::factory()->create();
        $this->deliver($this->me->inbox_token.'@in.kairo.test', 'Scholarship form deadline');
        $this->deliver($other->inbox_token.'@in.kairo.test', 'Someone else secret');

        $this->actingAs($this->me)->get('/settings/inbox-address?partial=1')->assertOk()
            ->assertSee($this->me->inbox_token.'@in.kairo.test')
            ->assertSee('Scholarship form deadline')->assertSee('office@example.edu')->assertSee('Added to My tasks')
            ->assertDontSee($other->inbox_token)->assertDontSee('Someone else secret');
    }

    public function test_a_task_that_was_removed_for_good_shows_as_deleted(): void
    {
        $this->deliver($this->me->inbox_token.'@in.kairo.test');
        InboundEmail::sole()->update(['task_id' => null]);   // khóa ngoại set null khi việc bị xóa hẳn

        $this->actingAs($this->me)->get('/settings/inbox-address?partial=1')->assertOk()->assertSee('Task deleted')->assertDontSee('Task created');
    }

    public function test_only_the_ten_latest_emails_are_listed(): void
    {
        foreach (range(1, 12) as $i) {
            InboundEmail::create(['user_id' => $this->me->id, 'message_id' => "<$i@x>", 'subject' => "Mail number $i", 'received_at' => now()->addMinutes($i)]);
        }

        $this->actingAs($this->me)->get('/settings/inbox-address?partial=1')->assertSee('Mail number 12')->assertSee('Mail number 3')
            ->assertDontSee('Mail number 2<')->assertDontSee('Mail number 1<');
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

    public function test_page_lists_an_address_for_each_project_i_can_edit_and_where_each_email_went(): void
    {
        $projects = app(ProjectService::class);
        $mine = $projects->create($this->me, 'Thesis');
        $editor = $projects->create(User::factory()->create(), 'Group lab');
        ProjectMember::create(['project_id' => $editor->id, 'user_id' => $this->me->id, 'role' => ProjectMember::EDITOR]);
        $viewer = $projects->create(User::factory()->create(), 'Read only club');
        ProjectMember::create(['project_id' => $viewer->id, 'user_id' => $this->me->id, 'role' => ProjectMember::VIEWER]);
        $archived = $projects->create($this->me, 'Old term');
        $archived->forceFill(['archived_at' => now()])->save();
        $this->deliver("x+p{$mine->id}@in.kairo.test", 'Into the thesis');
        $this->deliver("x+p{$viewer->id}@in.kairo.test", 'Back to my tasks');

        // Q11: địa chỉ dự án có mã không hiện nữa
        $this->actingAs($this->me)->get('/settings/inbox-address?partial=1')->assertOk()
            ->assertSee("x+p{$mine->id}@in.kairo.test")->assertSee("x+p{$editor->id}@in.kairo.test")
            ->assertDontSee('Read only club')->assertDontSee('Old term')->assertDontSee($this->me->inbox_token.'+p')
            ->assertSee('Added to Thesis')->assertSee('Added to My tasks');
    }
}
