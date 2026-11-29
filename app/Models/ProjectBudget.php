<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/** Budget của một dự án (BR106), chỉ Chủ dự án thấy: không Auditable, không có quan hệ từ Project để không lọt ra ngoài. */
#[Fillable(['project_id', 'enabled', 'amount', 'currency', 'alert_percent', 'alerted'])]
class ProjectBudget extends Model
{
    const CURRENCIES = ['VND', 'USD', 'EUR'];

    protected $primaryKey = 'project_id';

    public $incrementing = false;

    protected $attributes = ['enabled' => false, 'amount' => null, 'currency' => 'VND', 'alert_percent' => 80, 'alerted' => 0];

    protected function casts(): array
    {
        return ['enabled' => 'boolean', 'amount' => 'decimal:2', 'alert_percent' => 'integer', 'alerted' => 'integer'];
    }
}
