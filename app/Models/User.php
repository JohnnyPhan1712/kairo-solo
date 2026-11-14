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

/** Tài khoản không bị xóa, chỉ bị khóa (BR43). role, is_locked, token chỉ gán tường minh. */
#[Fillable([
    'name', 'email', 'password', 'timezone',
    'remind_day_before', 'remind_hour_before', 'remind_at_due', 'remind_overdue', 'daily_digest', 'mention_digest', 'notify_unblocked',
])]
#[Hidden(['password', 'remember_token', 'inbox_token', 'calendar_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use Auditable, HasFactory, Notifiable;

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
            'is_locked' => 'boolean',
            'doc_categories' => 'array',
            'remind_day_before' => 'boolean',
            'remind_hour_before' => 'boolean',
            'remind_at_due' => 'boolean',
            'notify_unblocked' => 'boolean',
            'remind_overdue' => 'boolean',
            'daily_digest' => 'boolean',
            'mention_digest' => 'boolean',
            'daily_digest_sent_on' => 'date',
            'day_review_on' => 'date', // Đợt 22
            'inbox_digest_sent_at' => 'datetime',
        ];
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
