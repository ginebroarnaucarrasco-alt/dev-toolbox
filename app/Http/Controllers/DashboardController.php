<?php

namespace App\Http\Controllers;

use App\Models\PomodoroSession;
use App\Models\SlugHistory;
use App\Models\Task;
use App\Support\ToolRegistry;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        $today = now()->startOfDay();

        $pendingTasksCount = Task::where('is_completed', false)->count();
        $completedTasksToday = Task::where('is_completed', true)
            ->where('completed_at', '>=', $today)
            ->count();
        $pomodorosToday = PomodoroSession::where('mode', 'work')
            ->where('completed_at', '>=', $today)
            ->count();
        $focusMinutesToday = (int) PomodoroSession::where('mode', 'work')
            ->where('completed_at', '>=', $today)
            ->sum('duration_minutes');

        $pendingTasks = Task::where('is_completed', false)
            ->orderByRaw("CASE priority WHEN 'high' THEN 1 WHEN 'medium' THEN 2 ELSE 3 END")
            ->latest()
            ->limit(4)
            ->get();

        $recentSlugs = SlugHistory::latest()->limit(4)->get();

        return view('dashboard', [
            'tools' => ToolRegistry::all(),
            'categories' => array_keys(ToolRegistry::grouped()),
            'stats' => [
                'pending_tasks' => $pendingTasksCount,
                'completed_today' => $completedTasksToday,
                'pomodoros_today' => $pomodorosToday,
                'focus_minutes_today' => $focusMinutesToday,
                'total_slugs' => SlugHistory::count(),
            ],
            'pendingTasks' => $pendingTasks,
            'recentSlugs' => $recentSlugs,
        ]);
    }
}
