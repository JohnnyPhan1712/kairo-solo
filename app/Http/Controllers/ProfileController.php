<?php

namespace App\Http\Controllers;

use App\Http\Requests\ProfileUpdateRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/**
 * Module Tài khoản (UC03): hồ sơ, mật khẩu, múi giờ, giờ làm việc từng ngày.
 */
class ProfileController extends Controller
{
    public function edit(Request $request): View
    {
        return view('account.profile', [
            'user' => $request->user(),
            'hours' => $request->user()->workingHours->keyBy('weekday'),
        ]);
    }

    public function update(ProfileUpdateRequest $request): RedirectResponse
    {
        $user = $request->user();
        $data = $request->validated();
        $user->fill($request->safe()->only(['name', 'email', 'timezone']));
        $lunch = $request->boolean('lunch'); // Đợt 21
        $user->lunch_start = $lunch ? $data['lunch_start'] : null;
        $user->lunch_end = $lunch ? $data['lunch_end'] : null;
        if ($data['password'] ?? null) {
            $user->password = $data['password']; // cast hashed
        }
        if ($user->isDirty('email')) {
            $user->email_verified_at = null;
        }

        DB::transaction(function () use ($user, $data) {
            $user->save();
            $user->workingHours()->delete();
            $user->workingHours()->createMany(collect($data['hours'] ?? [])
                ->map(fn ($h, $weekday) => ['weekday' => $weekday, 'start_time' => $h['start'], 'end_time' => $h['end']])
                ->values()->all());
        });

        return redirect()->route('profile.edit')->with('status', 'Profile saved');
    }
}
