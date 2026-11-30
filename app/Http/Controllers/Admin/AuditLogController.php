<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

/**
 * Module Quản trị (UC13.02). Phụ trách: Phát. Chỉ đọc và chỉ siêu dữ liệu (FR45, BR12.01): không bao giờ lấy
 * old_values, new_values, user_agent ra khỏi CSDL, nên tiêu đề, nội dung việc không có đường lộ ở trang này.
 */
class AuditLogController extends Controller
{
    const PER_PAGE = 25;

    public function index(Request $request)
    {
        $f = $request->validate([
            'user' => ['nullable', 'regex:/^(system|\d+)$/'],
            'action' => ['nullable', 'string', 'max:50'],
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:from'],
        ]);
        $tz = $request->user()->timezone; // ngày lọc tính theo múi giờ của quản trị viên, như giờ hiển thị
        $day = fn (string $date) => Carbon::createFromFormat('Y-m-d', $date, $tz);

        $logs = AuditLog::select('id', 'user_id', 'action', 'auditable_type', 'auditable_id', 'ip', 'created_at')->with('user:id,name')
            ->when($f['user'] ?? null, fn ($q, $who) => $who === 'system' ? $q->whereNull('user_id') : $q->where('user_id', $who))
            ->when($f['action'] ?? null, fn ($q, $action) => $q->where('action', $action))
            ->when($f['from'] ?? null, fn ($q, $from) => $q->where('created_at', '>=', $day($from)->startOfDay()->utc()))
            ->when($f['to'] ?? null, fn ($q, $to) => $q->where('created_at', '<=', $day($to)->endOfDay()->utc()))
            ->latest('id')
            ->paginate(self::PER_PAGE)->withQueryString();

        // Rà soát P6: không DISTINCT trên cả bảng; người lọc qua chỉ mục (user_id, created_at), hành động là danh sách cố định
        return view('admin.audit', [
            'logs' => $logs, 'filters' => $f, 'tz' => $tz,
            'people' => User::whereExists(fn ($q) => $q->from('audit_logs')->whereColumn('audit_logs.user_id', 'users.id'))->orderBy('name')->pluck('name', 'id'),
            'actions' => AuditLog::ACTIONS,
        ]);
    }
}
