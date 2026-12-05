<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Laravel\Passport\Contracts\OAuthenticatable;
use Laravel\Passport\HasApiTokens;

/** Tài khoản không bị xóa, chỉ bị khóa (BR16.03). role, is_locked, token chỉ gán tường minh. */
#[Fillable([
    'name', 'email', 'password', 'timezone',
    'remind_week_before', 'remind_day_before', 'remind_hour_before', 'remind_at_due', 'daily_digest', 'mention_digest', 'notify_unblocked', 'timesheet_reminder', 'timesheet_reminded_on',
    'time_tracking', 'timesheet_remind_day', 'timesheet_remind_at', 'timesheet_prepopulate', // 2026-11-30
    'about', 'week_start', 'toast_seconds', 'compact', 'row_numbers', 'notify_paused_until', 'browser_notify', 'away_pause', // Đợt 25
    'nav', 'quiet_on', 'quiet_from', 'quiet_to', 'quiet_days', 'email_assigned', 'email_comments', 'email_completed', 'weekly_overdue', // Đợt 26
    'day_review', 'lunch_from', 'lunch_to', // BR01.08
    'must_change_password', // 2026-11-21: tài khoản do quản trị viên cấp, mật khẩu tự sinh
])]
#[Hidden(['password', 'remember_token', 'inbox_token', 'calendar_token'])]
class User extends Authenticatable implements OAuthenticatable
{
    /** @use HasFactory<UserFactory> */
    use Auditable, HasApiTokens, HasFactory, Notifiable; // HasApiTokens: OAuth cho MCP (2026-11-25)

    protected $attributes = ['timezone' => 'Asia/Ho_Chi_Minh'];

    // BR15.01: khóa, mở khóa tài khoản; đổi người duyệt timesheet (BR07.05)
    protected array $audit = ['events' => ['updated'], 'fields' => ['is_locked', 'timesheet_reviewer_id']];

    /**
     * Người duyệt timesheet do quản trị viên chỉ định (BR07.05); bị khóa thì coi như chưa chỉ định.
     *
     * @return BelongsTo<User, $this>
     */
    public function timesheetReviewer(): BelongsTo
    {
        return $this->belongsTo(self::class, 'timesheet_reviewer_id')->where('is_locked', false);
    }

    public function auditOwnerId(): ?int
    {
        return $this->id;
    }

    protected static function booted(): void
    {
        // NFR05, NFR12: token ngẫu nhiên, chữ thường để dùng được trong địa chỉ email
        static::creating(function (User $user) {
            $user->inbox_token ??= self::newToken();
        });

        // UC01.01: dữ liệu mặc định của tài khoản mới
        static::created(function (User $user) {
            $user->fields()->create(Field::section(Field::MY_SECTIONS));
            $user->views()->createMany(View::defaults(View::MY_TASKS));
            $user->workingHours()->createMany(array_map(
                fn ($weekday) => ['weekday' => $weekday, 'start_time' => '08:00', 'end_time' => '17:00'],
                range(1, 5),
            ));
        });
    }

    /** UC01.01, UC16.01: tạo tài khoản; dữ liệu mặc định (User::created) cùng thành hoặc cùng hỏng. Đăng ký và quản trị viên cùng dùng. */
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
            'calendar_token' => 'encrypted', // 2026-11-29: link iCal lịch kế hoạch (NFR05)
            'doc_categories' => 'array',
            'remind_day_before' => 'boolean',
            'remind_hour_before' => 'boolean',
            'remind_at_due' => 'boolean',
            'notify_unblocked' => 'boolean',
            'timesheet_reminder' => 'boolean',
            'time_tracking' => 'boolean',
            'timesheet_prepopulate' => 'boolean',
            'timesheet_remind_day' => 'integer',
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
        'timesheets' => ['Timesheets', 'clock', '/timesheets'],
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

        return $out + array_fill_keys(array_keys(self::NAV), true);
    }

    /**
     * Đợt 25, Out of office: các khoảng ngày nghỉ.
     *
     * @return HasMany<AwayRange, $this>
     */
    public function awayRanges(): HasMany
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

    /** @return HasMany<ProjectMember, $this> */
    public function memberships(): HasMany
    {
        return $this->hasMany(ProjectMember::class);
    }

    /** @return BelongsToMany<Project, $this> */
    public function projects(): BelongsToMany
    {
        return $this->belongsToMany(Project::class, 'project_members')->withPivot('role', 'starred');
    }

    /** @return HasMany<Task, $this> */
    public function assignedTasks(): HasMany
    {
        return $this->hasMany(Task::class, 'assignee_id');
    }

    /** @return HasMany<TimeBlock, $this> */
    public function timeBlocks(): HasMany
    {
        return $this->hasMany(TimeBlock::class);
    }

    /** @return HasMany<WorkingHour, $this> */
    public function workingHours(): HasMany
    {
        return $this->hasMany(WorkingHour::class);
    }

    /**
     * BR01.08: giờ làm từng thứ, [giờ bắt đầu, giờ kết thúc, giờ nghỉ trưa nằm trong giờ làm hoặc null], dạng H:i.
     * $rows: các dòng working_hours đã nạp sẵn (eager load); không truyền thì đọc mới từ CSDL.
     *
     * @param  \Illuminate\Database\Eloquent\Collection<int, WorkingHour>|null  $rows
     * @return Collection<int, array{0: string, 1: string, 2: array{0: string, 1: string}|null}>
     */
    public function dayHours(?Collection $rows = null): Collection
    {
        return ($rows ?? $this->workingHours()->get())->mapWithKeys(function (WorkingHour $h) {
            [$start, $end] = [substr($h->start_time, 0, 5), substr($h->end_time, 0, 5)];

            return [$h->weekday => [$start, $end, $this->lunchWithin($start, $end)]];
        });
    }

    /**
     * Phần giờ nghỉ trưa nằm trong [$start, $end] (H:i), hoặc null khi tắt hay không chạm khung.
     *
     * @return array{0: string, 1: string}|null
     */
    public function lunchWithin(string $start, string $end): ?array
    {
        if (! $this->lunch_from || ! $this->lunch_to) {
            return null;
        }
        $lunch = [max($start, substr($this->lunch_from, 0, 5)), min($end, substr($this->lunch_to, 0, 5))];

        return $lunch[0] < $lunch[1] ? $lunch : null;
    }

    /** @return HasMany<Field, $this> */
    public function fields(): HasMany
    {
        return $this->hasMany(Field::class);
    }

    /** @return HasMany<View, $this> */
    public function views(): HasMany
    {
        return $this->hasMany(View::class);
    }

    /** @return HasMany<Page, $this> */
    public function pages(): HasMany
    {
        return $this->hasMany(Page::class);
    }

    /**
     * 2026-11-26, Meeting: tài khoản Google đã kết nối (bản chép lời Meet; 2026-11-27: lịch Google).
     *
     * @return HasOne<GoogleConnection, $this>
     */
    public function googleConnection(): HasOne
    {
        return $this->hasOne(GoogleConnection::class);
    }

    /** @return HasMany<CalendarSource, $this> */
    public function calendarSources(): HasMany
    {
        return $this->hasMany(CalendarSource::class);
    }

    /**
     * Mẫu dự án, mẫu thuộc tính do người này tự lưu (2026-11-05).
     *
     * @return HasMany<ProjectTemplate, $this>
     */
    public function projectTemplates(): HasMany
    {
        return $this->hasMany(ProjectTemplate::class);
    }

    /** @return HasMany<FieldTemplate, $this> */
    public function fieldTemplates(): HasMany
    {
        return $this->hasMany(FieldTemplate::class);
    }

    /** @return MorphMany<Attachment, $this> */
    public function attachments(): MorphMany
    {
        return $this->morphMany(Attachment::class, 'attachable');
    }

    /** @return HasMany<UserEmail, $this> email phụ (Email forwarding kiểu Asana) */
    public function emails(): HasMany
    {
        return $this->hasMany(UserEmail::class);
    }
}
