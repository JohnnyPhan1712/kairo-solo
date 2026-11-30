<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/** Budget của một dự án (BR07.03), chỉ Chủ dự án thấy: không Auditable, không có quan hệ từ Project để không lọt ra ngoài. */
#[Fillable(['project_id', 'enabled', 'kind', 'amount', 'minutes', 'entries', 'currency', 'alert_percent', 'alerted'])]
class ProjectBudget extends Model
{
    const COST = 'cost';

    const TIME = 'time';

    const KINDS = [self::COST, self::TIME];

    const ENTRIES = ['all', 'billable', 'non_billable'];

    const CURRENCIES = ['VND', 'USD', 'EUR'];

    protected $primaryKey = 'project_id';

    public $incrementing = false;

    protected $attributes = ['enabled' => false, 'kind' => self::COST, 'amount' => null, 'minutes' => null, 'entries' => 'all', 'currency' => 'VND', 'alert_percent' => 80, 'alerted' => 0];

    public function isTime(): bool
    {
        return $this->kind === self::TIME;
    }

    /** Số budget của kiểu đang chọn: phút, hoặc tiền dạng chuỗi; null là chưa nhập. */
    public function total(): int|string|null
    {
        return $this->isTime() ? $this->minutes : $this->amount;
    }

    protected function casts(): array
    {
        return ['enabled' => 'boolean', 'amount' => 'decimal:2', 'minutes' => 'integer', 'alert_percent' => 'integer', 'alerted' => 'integer'];
    }
}
