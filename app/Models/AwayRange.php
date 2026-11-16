<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/** Đợt 25, Set out of office như Asana: một khoảng ngày nghỉ (gồm cả hai đầu) của một người. */
#[Fillable(['start_date', 'end_date'])]
class AwayRange extends Model
{
    protected function casts(): array
    {
        return ['start_date' => 'date', 'end_date' => 'date'];
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
