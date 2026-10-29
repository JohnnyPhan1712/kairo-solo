<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Attributes\Unguarded;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

/** NFR05: link .ics chứa mã xác thực nên mã hóa khi lưu và không lộ ra JSON. */
#[Unguarded]
#[Hidden(['url'])]
class CalendarSource extends Model
{
    use Auditable, SoftDeletes;

    // Không ghi url (NFR05)
    protected array $audit = [
        'events' => ['created', 'deleted'],
        'fields' => ['name', 'color'],
    ];

    // BR25: "Gửi vào Inbox" mặc định bật (có sẵn trên model vừa tạo, không chỉ trong CSDL)
    protected $attributes = ['send_to_inbox' => true];

    protected function casts(): array
    {
        return ['url' => 'encrypted', 'send_to_inbox' => 'boolean', 'last_synced_at' => 'datetime'];
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function events()
    {
        return $this->hasMany(CalendarEvent::class, 'source_id');
    }
}
