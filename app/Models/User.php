<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use App\Models\Concerns\Auditable;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\DB;
use Laravel\Passport\Contracts\OAuthenticatable;
use Laravel\Passport\HasApiTokens;

/** Tài khoản không bị xóa, chỉ bị khóa (BR43). role, is_locked, token chỉ gán tường minh. */
#[Fillable([
    'name', 'email', 'password', 'timezone',
    'remind_week_before', 'remind_day_before', 'remind_hour_before', 'remind_at_due', 'daily_digest', 'mention_digest', 'notify_unblocked',
    'about', 'week_start', 'toast_seconds', 'compact', 'row_numbers', 'notify_paused_until', 'browser_notify', 'away_pause', // Đợt 25
    'nav', 'quiet_on', 'quiet_from', 'quiet_to', 'quiet_days', 'email_assigned', 'email_comments', 'email_completed', 'weekly_overdue', // Đợt 26
    'day_review',
    'must_change_password', // 2026-11-21: tài khoản do quản trị viên cấp, mật khẩu tự sinh
])]
#[Hidden(['password', 'remember_token', 'inbox_token', 'calendar_token'])]
class User extends Authenticatable implements OAuthenticatable
{
    /** @use HasFactory<UserFactory> */
    use Auditable, HasApiTokens, HasFactory, Notifiable; // HasApiTokens: OAuth cho MCP (2026-11-25)

    protected $attributes = ['timezone' => 'Asia/Ho_Chi_Minh'];

    // BR39: khóa, mở khóa tài khoản
    protected array $audit = ['events' => ['updated'], 'fields' => ['is_locked']];

    public function auditOwnerId(): ?int
    {
        return $this->id;
    }

    protected static function booted(): void
    {
        // NFR05, NFR12: token ngẫu nhiên, chữ thường để dùng được trong địa chỉ email
        static::creating(function (User $user) {
            $user->inbox_token ??= self::newToken();
            $user->calendar_token ??= self::newToken();
        });

        // UC01: dữ liệu mặc định của tài khoản mới
        static::created(function (User $user) {
            $user->fields()->create(Field::section(['Recently assigned']));
            $user->views()->createMany(View::defaults(View::MY_TASKS));
            $user->workingHours()->createMany(array_map(
                fn ($weekday) => ['weekday' => $weekday, 'start_time' => '08:00', 'end_time' => '17:00'],
                range(1, 5),
            ));
        });
    }

    /** UC01, UC42: tạo tài khoản; dữ liệu mặc định (User::created) cùng thành hoặc cùng hỏng. Đăng ký và quản trị viên cùng dùng. */
    public static function open(array $attributes): self
    {
        return DB::transaction(fn () => self::create($attributes));
    }

    public static function newToken(): string
    {
        return bin2hex(random_bytes(20));
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'must_change_password' => 'boolean', // 2026-11-21
            'is_locked' => 'boolean',
            'doc_categories' => 'array',
            'remind_day_before' => 'boolean',
            'remind_hour_before' => 'boolean',
            'remind_at_due' => 'boolean',
            'notify_unblocked' => 'boolean',
            'remind_week_before' => 'boolean',
            'daily_digest' => 'boolean',
            'mention_digest' => 'boolean',
            'daily_digest_sent_on' => 'date',
            'day_review_on' => 'date', // Đợt 22
            'day_review' => 'boolean',
            'inbox_digest_sent_at' => 'datetime',
            'compact' => 'boolean', 'row_numbers' => 'boolean', 'browser_notify' => 'boolean', 'away_pause' => 'boolean', // Đợt 25
            'notify_paused_until' => 'datetime',
            'nav' => 'array', // Đợt 26
            'quiet_on' => 'boolean', 'quiet_days' => 'array', 'email_assigned' => 'boolean', 'email_comments' => 'boolean', // Đợt 26
            'email_completed' => 'boolean', 'weekly_overdue' => 'boolean', 'weekly_overdue_sent_on' => 'date',
        ];
    }

    /** Đợt 26: các mục chính của sidebar, theo thứ tự mặc định: khóa => [nhãn, icon, đường dẫn] */
    public const NAV = [
        'inbox' => ['Inbox', 'inbox', '/inbox'],
        'my-tasks' => ['My tasks', 'list-checks', '/my-tasks'],
        'planner' => ['Planner', 'calendar-range', '/planner'],
        'schedule' => ['Schedule', 'calendar-days', '/schedule'],
        'projects' => ['Projects', 'folder-kanban', '/projects'],
    ];

    /** Đợt 26: [khóa => hiện?] theo thứ tự đã lưu; bỏ khóa lạ, khóa còn thiếu thêm vào cuối (hiện). Chỗ duy nhất áp tùy chọn Navigation. */
    public function navItems(): array
    {
        $out = [];
        foreach ($this->nav ?? [] as $row) {
            if (isset(self::NAV[$row['key'] ?? '']) && ! isset($out[$row['key']])) {
                $out[$row['key']] = (bool) ($row['on'] ?? true);
            }
        }

        return $out + array_fill_keys(array_diff(array_keys(self::NAV), array_keys($out)), true);
    }

    /** Đợt 25, Out of office: các khoảng ngày nghỉ. */
    public function awayRanges()
    {
        return $this->hasMany(AwayRange::class)->orderBy('start_date');
    }

    /** Khoảng nghỉ chứa ngày $day (Y-m-d, mặc định hôm nay theo múi giờ của người đó), hoặc null. */
    public function awayOn(?string $day = null): ?AwayRange
    {
        $day ??= now($this->timezone)->toDateString();

        return $this->awayRanges->first(fn (AwayRange $r) => $r->start_date->toDateString() <= $day && $r->end_date->toDateString() >= $day);
    }

    /**
     * Đợt 25: có nên dừng email lúc này không: đang Pause notifications (Do not disturb), hoặc đang nghỉ và chọn
     * "Pause notifications while I'm away".
     */
    public function notificationsPaused(): bool
    {
        return ($this->notify_paused_until && $this->notify_paused_until->isFuture()) || (($this->away_pause ?? true) && $this->awayOn());
    }

    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }

    public function memberships()
    {
        return $this->hasMany(ProjectMember::class);
    }

    public function projects()
    {
        return $this->belongsToMany(Project::class, 'project_members')->withPivot('role', 'starred');
    }

    public function assignedTasks()
    {
        return $this->hasMany(Task::class, 'assignee_id');
    }

    public function timeBlocks()
    {
        return $this->hasMany(TimeBlock::class);
    }

    public function workingHours()
    {
        return $this->hasMany(WorkingHour::class);
    }

    public function fields()
    {
        return $this->hasMany(Field::class);
    }

    public function views()
    {
        return $this->hasMany(View::class);
    }

    public function pages()
    {
        return $this->hasMany(Page::class);
    }

    public function calendarSources()
    {
        return $this->hasMany(CalendarSource::class);
    }

    /** Mẫu dự án, mẫu thuộc tính do người này tự lưu (2026-11-05). */
    public function projectTemplates()
    {
        return $this->hasMany(ProjectTemplate::class);
    }

    public function fieldTemplates()
    {
        return $this->hasMany(FieldTemplate::class);
    }

    public function attachments()
    {
        return $this->morphMany(Attachment::class, 'attachable');
    }

    public function inboundEmails()
    {
        return $this->hasMany(InboundEmail::class);
    }
}
