<?php

namespace App\Http\Controllers;

use App\Models\PomodoroSession;
use App\Models\Task;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class PomodoroController extends Controller
{
    public function index(): View
    {
        $tasks = Task::orderBy('is_completed')
            ->orderByRaw("CASE priority WHEN 'high' THEN 1 WHEN 'medium' THEN 2 ELSE 3 END")
            ->latest()
            ->get();

        return view('tools.pomodoro', [
            'tasks' => $tasks,
            'stats' => $this->buildStats(),
        ]);
    }

    public function storeTask(Request $request): JsonResponse
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:180'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'priority' => ['nullable', 'in:low,medium,high'],
            'estimated_pomodoros' => ['nullable', 'integer', 'min:1', 'max:20'],
        ]);

        $task = Task::create([
            'title' => trim($data['title']),
            'notes' => isset($data['notes']) && trim($data['notes']) !== '' ? trim($data['notes']) : null,
            'priority' => $data['priority'] ?? 'medium',
            'estimated_pomodoros' => $data['estimated_pomodoros'] ?? 1,
            'completed_pomodoros' => 0,
            'is_completed' => false,
        ]);

        return response()->json(['task' => $task], 201);
    }

    public function updateTask(Request $request, Task $task): JsonResponse
    {
        $data = $request->validate([
            'title' => ['sometimes', 'required', 'string', 'max:180'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'priority' => ['sometimes', 'in:low,medium,high'],
            'estimated_pomodoros' => ['sometimes', 'integer', 'min:1', 'max:20'],
        ]);

        if (isset($data['title'])) {
            $data['title'] = trim($data['title']);
        }
        if (array_key_exists('notes', $data)) {
            $data['notes'] = $data['notes'] !== null && trim($data['notes']) !== '' ? trim($data['notes']) : null;
        }

        $task->update($data);

        return response()->json(['task' => $task->fresh()]);
    }

    public function toggleTask(Task $task): JsonResponse
    {
        $isCompleted = ! $task->is_completed;

        $task->update([
            'is_completed' => $isCompleted,
            'completed_at' => $isCompleted ? now() : null,
        ]);

        return response()->json([
            'task' => $task->fresh(),
            'stats' => $this->buildStats(),
        ]);
    }

    public function destroyTask(Task $task): JsonResponse
    {
        $task->delete();

        return response()->json([
            'deleted' => true,
            'stats' => $this->buildStats(),
        ]);
    }

    public function storeSession(Request $request): JsonResponse
    {
        $data = $request->validate([
            'task_id' => ['nullable', 'integer', 'exists:tasks,id'],
            'mode' => ['required', 'in:work,short_break,long_break'],
            'duration_minutes' => ['required', 'integer', 'min:1', 'max:180'],
        ]);

        $session = DB::transaction(function () use ($data) {
            $session = PomodoroSession::create([
                'task_id' => $data['task_id'] ?? null,
                'mode' => $data['mode'],
                'duration_minutes' => $data['duration_minutes'],
                'completed_at' => now(),
            ]);

            if ($data['mode'] === 'work' && ! empty($data['task_id'])) {
                Task::where('id', $data['task_id'])->increment('completed_pomodoros');
            }

            return $session;
        });

        $updatedTask = isset($data['task_id']) ? Task::find($data['task_id']) : null;

        return response()->json([
            'session' => $session,
            'task' => $updatedTask,
            'stats' => $this->buildStats(),
        ], 201);
    }

    public function stats(): JsonResponse
    {
        return response()->json($this->buildStats());
    }

    /**
     * @return array<string, mixed>
     */
    private function buildStats(): array
    {
        $today = now()->startOfDay();

        $pomodorosToday = PomodoroSession::where('mode', 'work')
            ->where('completed_at', '>=', $today)
            ->count();

        $minutesToday = (int) PomodoroSession::where('mode', 'work')
            ->where('completed_at', '>=', $today)
            ->sum('duration_minutes');

        $completedTasksToday = Task::where('is_completed', true)
            ->where('completed_at', '>=', $today)
            ->count();

        $pendingTasks = Task::where('is_completed', false)->count();

        $weekly = [];
        for ($i = 6; $i >= 0; $i--) {
            $day = Carbon::now()->subDays($i);
            $start = $day->copy()->startOfDay();
            $end = $day->copy()->endOfDay();
            $count = PomodoroSession::where('mode', 'work')
                ->whereBetween('completed_at', [$start, $end])
                ->count();

            $weekly[] = [
                'label' => $day->locale('es')->shortDayName,
                'date' => $day->toDateString(),
                'count' => $count,
                'is_today' => $i === 0,
            ];
        }

        return [
            'pomodoros_today' => $pomodorosToday,
            'minutes_today' => $minutesToday,
            'completed_tasks_today' => $completedTasksToday,
            'pending_tasks' => $pendingTasks,
            'weekly' => $weekly,
        ];
    }
}
