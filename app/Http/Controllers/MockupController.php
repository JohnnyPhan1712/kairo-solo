<?php

namespace App\Http\Controllers;

use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;

/**
 * Serves the static UI mockup screens. Temporary: replaced by real controllers later.
 */
class MockupController extends Controller
{
    public const SCREENS = [
        'login', 'register', 'planner', 'schedule', 'reminders', 'inbox', 'my-tasks', 'task', 'projects', 'project',
        'sources', 'email', 'export', 'profile', 'admin-users', 'audit', 'invite',
        'errors', 'states', 'trash', 'evidence', 'onboarding',
    ];

    public function index(): View
    {
        return view('mockup.index');
    }

    public function show(string $screen): View|RedirectResponse
    {
        if ($screen === 'board') {
            return redirect()->to('/mockup/project?view=board');
        }
        if ($screen === 'today' || $screen === 'week') {
            return redirect()->to('/mockup/schedule?view='.($screen === 'today' ? 'day' : 'week'));
        }
        abort_unless(in_array($screen, self::SCREENS, true), 404);

        return view("mockup.$screen");
    }
}
