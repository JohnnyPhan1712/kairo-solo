<?php

namespace App\Policies;

use App\Models\Attachment;
use App\Models\Page;
use App\Models\User;
use App\Services\DocumentService;

/**
 * Module Tài liệu (UC05.02). Bảng 2.3, BR04.04, BR05.01.
 */
class PagePolicy
{
    public function view(User $user, Page $page): bool
    {
        if ($page->project_id ? $page->project?->roleOf($user) : $page->user_id === $user->id) {
            return true;
        }

        // Đợt 14, gắn là chia sẻ: ai xem được việc (hoặc dự án) có gắn Page thì đọc được Page đó (chỉ đọc, update không đổi).
        // An toàn vì chỉ DocumentService::attachPage tạo được liên kết này (addLink chỉ nhận http/https): nới addLink
        // cho đường dẫn trong site thì ai cũng tự cấp được quyền đọc.
        return Attachment::where('kind', 'link')->where('url', DocumentService::pageLink($page))->get()
            ->contains(fn (Attachment $a) => in_array($a->attachable_type, ['task', 'project'], true) && $a->attachable && $user->can('view', $a->attachable));
    }

    /** Biên tập trở lên ở dự án chưa lưu trữ; page cá nhân: chủ page. */
    public function update(User $user, Page $page): bool
    {
        return $page->project_id ? (bool) $page->project?->isEditableBy($user) : $page->user_id === $user->id;
    }
}
