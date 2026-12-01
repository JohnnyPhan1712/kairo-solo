<?php

namespace Tests\Feature\Account;

use App\Mail\NotificationMail;
use App\Models\User;
use App\Models\UserEmail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

/** Email phụ (Email forwarding kiểu Asana, kế hoạch 2026-11-28 bước 1; Q3, Q9): thêm, xác minh bằng link 24 giờ, trùng, giới hạn. */
class OtherEmailsTest extends TestCase
{
    use RefreshDatabase;

    private User $me;

    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();
        $this->me = User::factory()->create(['email' => 'me@example.com']);
    }

    private function add(string $address, ?User $as = null)
    {
        return $this->actingAs($as ?? $this->me)->from('/settings/account')->post('/settings/emails', ['address' => $address]);
    }

    /** Link trong thư xác minh gửi tới $address gần nhất. */
    private function link(string $address): string
    {
        $mail = Mail::queued(NotificationMail::class, fn ($m) => $m->kind === 'verify-email' && $m->hasTo($address))->last();
        $this->assertNotNull($mail, "no link sent to $address");

        // lấy từ chữ trong thư, không từ data: thư chữ thường mà mã hóa HTML (&amp;) thì link mất chữ ký
        $this->assertSame(1, preg_match('~https?://\S+~', $mail->render(), $m));

        return $m[0];
    }

    public function test_the_link_confirms_the_email_only_for_the_account_that_added_it(): void
    {
        $this->add('  Me.Phone@Example.org ')->assertRedirect('/settings/account')->assertSessionHasNoErrors();
        $row = UserEmail::sole();
        $this->assertSame(['me.phone@example.org', $this->me->id, null], [$row->email, $row->user_id, $row->verified_at]);
        $link = $this->link('me.phone@example.org');
        Mail::assertQueued(NotificationMail::class, fn ($m) => $m->data['account'] === 'me@example.com'); // thư nói rõ tài khoản nào

        // chưa đăng nhập (máy quét link của hộp thư): phải đăng nhập trước, chưa xác minh gì
        auth()->logout();
        $this->get($link)->assertRedirect(route('login'));
        // người khác đăng nhập (vd. chủ hộp thư bị lừa bấm link của tài khoản kẻ xấu): không xác minh cho tài khoản kia
        $this->actingAs(User::factory()->create())->get($link)->assertNotFound();
        $this->assertNull($row->fresh()->verified_at);

        $this->actingAs($this->me)->get($link)->assertRedirect('/settings/account');
        $this->assertNotNull($row->fresh()->verified_at);
        $this->get('/settings/account?partial=1')->assertSee('me.phone@example.org')->assertSee('Confirmed');
    }

    public function test_an_email_in_use_cannot_be_added(): void
    {
        $other = User::factory()->create(['email' => 'other@example.com']);
        UserEmail::forceCreate(['user_id' => $other->id, 'email' => 'other.phone@example.com', 'verified_at' => now()]);
        UserEmail::forceCreate(['user_id' => $this->me->id, 'email' => 'mine@example.com']);

        foreach (['me@example.com', 'OTHER@example.com', 'other.phone@example.com', 'mine@example.com', 'not an email'] as $address) {
            $this->add($address)->assertSessionHasErrors('address');
        }
        $this->assertSame(2, UserEmail::count());
        Mail::assertNothingQueued();
    }

    public function test_someone_elses_unconfirmed_claim_does_not_block_the_real_owner(): void
    {
        $squatter = User::factory()->create();
        $this->add('boss@example.com', $squatter)->assertSessionHasNoErrors();
        $old = $this->link('boss@example.com');

        $this->add('boss@example.com')->assertSessionHasNoErrors();

        $this->assertSame($this->me->id, UserEmail::sole()->user_id);
        $this->get($old)->assertNotFound(); // link của người kia không còn tác dụng
    }

    public function test_at_most_five_emails(): void
    {
        foreach (range(1, 5) as $i) {
            $this->add("me$i@example.org")->assertSessionHasNoErrors();
        }
        $this->add('me6@example.org')->assertSessionHasErrors(['address' => 'You can add up to 5 emails.']);
        $this->get('/settings/account?partial=1')->assertDontSee('Add new email');
    }

    public function test_an_expired_or_altered_link_does_not_confirm(): void
    {
        $this->add('late@example.org');
        $link = $this->link('late@example.org');

        $this->get($link.'x')->assertForbidden();
        $this->travel(25)->hours();
        $this->get($link)->assertForbidden();
        $this->assertNull(UserEmail::sole()->verified_at);
    }

    public function test_links_to_one_address_are_limited_to_three_an_hour(): void
    {
        $this->add('spam@example.org');
        $row = UserEmail::sole();
        $this->post("/settings/emails/{$row->id}/resend")->assertSessionHasNoErrors();
        $this->post("/settings/emails/{$row->id}/resend")->assertSessionHasNoErrors();
        $this->post("/settings/emails/{$row->id}/resend")->assertSessionHasErrors('address');
        // xóa rồi thêm lại cũng không gửi thêm được
        $this->delete("/settings/emails/{$row->id}");
        $this->add('spam@example.org')->assertSessionHasErrors('address');
        Mail::assertQueued(NotificationMail::class, 3);
    }

    public function test_only_my_own_emails_can_be_resent_or_removed(): void
    {
        $row = UserEmail::forceCreate(['user_id' => User::factory()->create()->id, 'email' => 'theirs@example.org']);

        $this->actingAs($this->me)->post("/settings/emails/{$row->id}/resend")->assertNotFound();
        $this->delete("/settings/emails/{$row->id}")->assertNotFound();
        $this->assertModelExists($row);
        Mail::assertNothingQueued();
    }

    public function test_the_sign_in_email_cannot_be_changed_in_profile(): void
    {
        // Q13: email đăng nhập do quản trị viên cấp, không ai tự đặt email của người khác được
        $this->actingAs($this->me)->from('/profile')->patch('/profile', ['name' => 'Me Again', 'email' => 'boss@example.org'])->assertSessionHasNoErrors();

        $this->assertSame(['Me Again', 'me@example.com'], [$this->me->fresh()->name, $this->me->fresh()->email]);
        $this->get('/profile?partial=1')->assertSee('id="p-email"', false)->assertSee('readonly', false);
    }

    public function test_sign_up_cannot_use_a_confirmed_email_of_someone_else(): void
    {
        UserEmail::forceCreate(['user_id' => $this->me->id, 'email' => 'mine@example.org', 'verified_at' => now()]);

        $this->post('/register', ['name' => 'X', 'email' => 'mine@example.org', 'password' => 'Secret-pass-123', 'password_confirmation' => 'Secret-pass-123'])
            ->assertSessionHasErrors('email');
    }

    public function test_signing_up_leaves_the_email_unconfirmed(): void
    {
        $this->post('/register', ['name' => 'X', 'email' => 'self@example.org', 'password' => 'Secret-pass-123', 'password_confirmation' => 'Secret-pass-123']);

        $this->assertFalse(User::where('email', 'self@example.org')->sole()->hasVerifiedEmail());
    }

    public function test_a_link_for_an_email_that_became_someones_account_email_does_nothing(): void
    {
        $this->add('later@example.org');
        $link = $this->link('later@example.org');
        User::factory()->create(['email' => 'later@example.org']);

        $this->get($link)->assertRedirect('/settings/account')->assertSessionHas('status', 'This email now belongs to another Kairo account');
        $this->assertSame(0, UserEmail::count());
    }
}
